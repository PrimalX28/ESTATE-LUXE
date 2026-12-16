<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AppNotification;
use App\Models\Contract;
use App\Models\ContractSignature;
use App\Models\Country;
use App\Models\Deal;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Models\Permission;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyOwner;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Services\ContractService;
use App\Services\PropertyService;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ContractNotificationTriggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_contract_notifies_customer_and_current_agent_except_admin(): void
    {
        $setup = $this->createSetup();
        $this->actAsRole($setup['admin'], 'Admin');

        $contract = app(ContractService::class)->createInitialForDeal($setup['deal']->id);

        $this->assertNotificationRecipients('contract.created', [
            $setup['customer']->id,
            $setup['agent']->id,
        ]);
        $this->assertNotificationData('contract.created', [
            'contract_id' => $contract->id,
            'deal_id' => $setup['deal']->id,
            'inquiry_id' => $setup['inquiry']->id,
            'status' => 'draft',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'contract.created',
            'user_id' => $setup['admin']->id,
        ]);
    }

    public function test_initial_contract_skips_inactive_customer_and_agent(): void
    {
        $setup = $this->createSetup();
        $setup['customer']->forceFill(['is_active' => false])->save();
        $setup['agent']->forceFill(['is_active' => false])->save();
        $this->actAsRole($setup['admin'], 'Admin');

        app(ContractService::class)->createInitialForDeal($setup['deal']->id);

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_pdf_upload_notifies_both_and_notification_failure_rolls_back_attachment(): void
    {
        Storage::fake('private');
        $setup = $this->createSetup();
        $contract = $this->createDraftContract($setup['deal']);
        $this->actAsRole($setup['admin'], 'Admin');
        $url = route('role.contracts.documents.store', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]);

        $this->post($url, [
            'document' => UploadedFile::fake()->create('contract.pdf', 1, 'application/pdf'),
        ])->assertRedirect();

        $contract->refresh();
        $this->assertNotNull($contract->document_path);
        $this->assertNotificationRecipients('contract.document_uploaded', [
            $setup['customer']->id,
            $setup['agent']->id,
        ]);

        $second = $this->createDraftContract($setup['deal'], 2);
        $this->failNotificationWrites('Force Contract PDF notification rollback.');
        try {
            app(ContractService::class)->uploadDocumentForAdmin(
                $second->id,
                UploadedFile::fake()->create('failure.pdf', 1, 'application/pdf')
            );
            $this->fail('Notification failure should abort PDF attachment.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Force Contract PDF notification rollback.', $exception->getMessage());
        }

        $this->assertNull($second->fresh()->document_path);
        $this->assertSame([], Storage::disk('private')->allFiles('contracts/'.$second->id));
    }

    public function test_failed_pdf_attachment_sends_no_notification(): void
    {
        Storage::fake('private');
        $setup = $this->createSetup();
        $contract = $this->createDraftContract($setup['deal']);
        $contract->update(['document_path' => 'contracts/'.$contract->id.'/existing.pdf']);
        Storage::disk('private')->put($contract->document_path, '%PDF-existing');
        $this->actAsRole($setup['admin'], 'Admin');

        $this->post(route('role.contracts.documents.store', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]), [
            'document' => UploadedFile::fake()->create('replacement.pdf', 1, 'application/pdf'),
        ])->assertSessionHasErrors('document');

        $this->assertDatabaseCount('notifications', 0);
        Storage::disk('private')->assertExists($contract->document_path);
    }

    public function test_customer_first_notifies_agent_and_agent_first_notifies_customer(): void
    {
        Storage::fake('private');
        $setup = $this->createSetup();
        $contract = $this->createDraftContract($setup['deal']);
        $this->storePdf($contract);
        $customerUrl = route('role.contract-signing.sign', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]);

        $this->actAsRole($setup['customer'], 'Customer');
        $this->post($customerUrl, ['acknowledgment' => '1'])->assertRedirect();
        $this->assertNotificationRecipients('contract.customer_signed', [$setup['agent']->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'contract.customer_signed',
            'user_id' => $setup['customer']->id,
        ]);

        $agentContract = $this->createDraftContract($setup['deal'], 2);
        $this->storePdf($agentContract);
        $this->actAsRole($setup['agent'], 'Agent');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'agent',
            'contract' => $agentContract->id,
        ]), ['acknowledgment' => '1'])->assertRedirect();

        $this->assertNotificationRecipients('contract.agent_signed', [$setup['customer']->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'contract.agent_signed',
            'user_id' => $setup['agent']->id,
        ]);
        $this->assertSame('pending', $setup['deal']->fresh()->status);
        $this->assertNull($setup['deal']->fresh()->getRawOriginal('completed_at'));
    }

    public function test_second_signature_sends_only_completion_and_repeated_signing_is_duplicate_free(): void
    {
        Storage::fake('private');
        $setup = $this->createSetup();
        $contract = $this->createDraftContract($setup['deal']);
        $this->storePdf($contract);

        $customerUrl = route('role.contract-signing.sign', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]);
        $agentUrl = route('role.contract-signing.sign', [
            'roleSlug' => 'agent',
            'contract' => $contract->id,
        ]);

        $this->actAsRole($setup['customer'], 'Customer');
        $this->post($customerUrl, ['acknowledgment' => '1']);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame('pending', $setup['deal']->fresh()->status);
        $this->assertNull($setup['deal']->fresh()->getRawOriginal('completed_at'));

        $this->actAsRole($setup['agent'], 'Agent');
        $this->post($agentUrl, ['acknowledgment' => '1']);

        $this->assertDatabaseCount('notifications', 3);
        $this->assertDatabaseCount('contract_signatures', 2);
        $this->assertSame('completed', $setup['deal']->fresh()->status);
        $this->assertSame(
            ContractSignature::query()
                ->where('contract_id', $contract->id)
                ->where('signer_id', $setup['agent']->id)
                ->value('signed_at'),
            $setup['deal']->fresh()->getRawOriginal('completed_at')
        );
        $completedAt = $setup['deal']->fresh()->getRawOriginal('completed_at');
        $this->assertNotificationRecipients('deal.completed', [
            $setup['customer']->id,
        ]);
        $this->assertNotificationData('deal.completed', [
            'deal_id' => $setup['deal']->id,
            'inquiry_id' => $setup['inquiry']->id,
            'previous_status' => 'pending',
            'status' => 'completed',
        ]);
        $this->assertNotificationRecipients('contract.signed', [
            $setup['customer']->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'contract.agent_signed',
            'user_id' => $setup['customer']->id,
        ]);

        $this->post($agentUrl, ['acknowledgment' => '1'])
            ->assertSessionHasErrors('acknowledgment');
        $this->assertSame('signed', $contract->fresh()->status);
        $this->assertSame('completed', $setup['deal']->fresh()->status);
        $this->assertSame($completedAt, $setup['deal']->fresh()->getRawOriginal('completed_at'));
        $this->assertDatabaseCount('notifications', 3);
        $this->assertDatabaseCount('contract_signatures', 2);
    }

    public function test_agent_first_initial_signature_leaves_deal_pending_until_customer_signs(): void
    {
        Storage::fake('private');
        $setup = $this->createSetup();
        $contract = $this->createDraftContract($setup['deal']);
        $this->storePdf($contract);

        $this->actAsRole($setup['agent'], 'Agent');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'agent',
            'contract' => $contract->id,
        ]), ['acknowledgment' => '1'])->assertRedirect();

        $this->assertSame('pending', $setup['deal']->fresh()->status);
        $this->assertNull($setup['deal']->fresh()->getRawOriginal('completed_at'));

        $this->actAsRole($setup['customer'], 'Customer');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]), ['acknowledgment' => '1'])->assertRedirect();

        $this->assertSame('signed', $contract->fresh()->status);
        $this->assertSame('completed', $setup['deal']->fresh()->status);
        $this->assertSame(
            ContractSignature::query()
                ->where('contract_id', $contract->id)
                ->where('signer_id', $setup['customer']->id)
                ->value('signed_at'),
            $setup['deal']->fresh()->getRawOriginal('completed_at')
        );
        $this->assertDatabaseCount('notifications', 3);
        $this->assertDatabaseCount('contract_signatures', 2);
        $this->assertNotificationRecipients('deal.completed', [
            $setup['agent']->id,
        ]);
    }

    public function test_closed_inquiry_stale_assignment_does_not_block_current_property_agent_signing(): void
    {
        Storage::fake('private');
        $setup = $this->createSetup();
        $contract = $this->createDraftContract($setup['deal']);
        $this->storePdf($contract);
        $previousAgent = $setup['agent'];

        $this->actAsRole($previousAgent, 'Agent');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'agent',
            'contract' => $contract->id,
        ]), ['acknowledgment' => '1']);

        $setup['inquiry']->update(['status' => 'closed']);
        $newAgent = $this->makeUser('New Contract Agent', ['Agent']);
        $this->actAsRole($setup['admin'], 'Admin');
        app(PropertyService::class)->assignAgent(
            (int) $setup['inquiry']->propertyListing->property_id,
            (int) $newAgent->getKey()
        );
        $this->assertSame(
            (int) $previousAgent->getKey(),
            (int) InquiryAssignment::query()
                ->where('inquiry_id', $setup['inquiry']->getKey())
                ->whereNull('unassigned_at')
                ->value('agent_id')
        );

        $this->actAsRole($previousAgent, 'Agent');
        $this->get(route('role.contract-signing.show', [
            'roleSlug' => 'agent',
            'contract' => $contract->id,
        ]))->assertNotFound();

        $this->actAsRole($setup['customer'], 'Customer');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]), ['acknowledgment' => '1']);

        $this->assertSame('pending', $setup['deal']->fresh()->status);
        $this->assertNull($setup['deal']->fresh()->getRawOriginal('completed_at'));

        $this->actAsRole($newAgent, 'Agent');
        $this->get(route('role.contract-signing.show', [
            'roleSlug' => 'agent',
            'contract' => $contract->id,
        ]))->assertOk()->assertSee($newAgent->name);
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'agent',
            'contract' => $contract->id,
        ]), ['acknowledgment' => '1']);

        $this->assertSame('signed', $contract->fresh()->status);
        $this->assertSame('completed', $setup['deal']->fresh()->status);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'deal.completed',
            'user_id' => $previousAgent->id,
        ]);
        $this->assertDatabaseHas('contract_signatures', [
            'contract_id' => $contract->id,
            'signer_id' => $previousAgent->id,
            'signer_role' => 'Agent',
        ]);
        $this->assertDatabaseHas('contract_signatures', [
            'contract_id' => $contract->id,
            'signer_id' => $newAgent->id,
            'signer_role' => 'Agent',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'contract.signed',
            'user_id' => $previousAgent->id,
        ]);
        $this->assertNotificationRecipients('deal.completed', [
            $setup['customer']->id,
        ]);
    }

    public function test_signing_an_amendment_does_not_complete_its_parent_deal(): void
    {
        Storage::fake('private');
        $setup = $this->createSetup();
        $initial = $this->createDraftContract($setup['deal']);
        $initial->update([
            'status' => 'signed',
            'signed_at' => now(),
        ]);

        $this->actAsRole($setup['admin'], 'Admin');
        $amendment = app(ContractService::class)->createAmendmentForAdmin($initial->id);
        $this->assertSame((int) $initial->getKey(), (int) $amendment->amends_contract_id);
        $this->storePdf($amendment);

        $this->actAsRole($setup['customer'], 'Customer');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'customer',
            'contract' => $amendment->id,
        ]), ['acknowledgment' => '1'])->assertRedirect();

        $this->assertSame('pending', $setup['deal']->fresh()->status);

        $this->actAsRole($setup['agent'], 'Agent');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'agent',
            'contract' => $amendment->id,
        ]), ['acknowledgment' => '1'])->assertRedirect();

        $this->assertSame('signed', $amendment->fresh()->status);
        $this->assertSame('pending', $setup['deal']->fresh()->status);
        $this->assertNull($setup['deal']->fresh()->getRawOriginal('completed_at'));
        $this->assertDatabaseMissing('notifications', [
            'type' => 'deal.completed',
            'user_id' => $setup['customer']->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'deal.completed',
            'user_id' => $setup['agent']->id,
        ]);
    }

    public function test_failed_second_signature_notification_rolls_back_signature_contract_and_deal(): void
    {
        Storage::fake('private');
        $setup = $this->createSetup();
        $contract = $this->createDraftContract($setup['deal']);
        $this->storePdf($contract);
        $customerUrl = route('role.contract-signing.sign', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]);
        $agentUrl = route('role.contract-signing.sign', [
            'roleSlug' => 'agent',
            'contract' => $contract->id,
        ]);

        $this->actAsRole($setup['customer'], 'Customer');
        $this->post($customerUrl, ['acknowledgment' => '1'])->assertRedirect();
        $this->assertDatabaseCount('contract_signatures', 1);
        $this->assertSame('pending', $setup['deal']->fresh()->status);
        $this->assertDatabaseCount('notifications', 1);

        $this->actAsRole($setup['agent'], 'Agent');
        $this->failNotificationWrites('Force Deal completion notification rollback.');

        try {
            app(ContractService::class)->signContractForCurrentUser($contract->id);
            $this->fail('A failed Deal completion notification should roll back the second signature.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Force Deal completion notification rollback.', $exception->getMessage());
        }

        $this->assertDatabaseCount('contract_signatures', 1);
        $this->assertSame('draft', $contract->fresh()->status);
        $this->assertNull($contract->fresh()->signed_at);
        $this->assertSame('pending', $setup['deal']->fresh()->status);
        $this->assertNull($setup['deal']->fresh()->getRawOriginal('completed_at'));
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'deal.completed',
        ]);
    }

    public function test_amendment_notifies_active_parties_without_changing_original_history(): void
    {
        $setup = $this->createSetup();
        $original = $this->createDraftContract($setup['deal']);
        $original->update(['status' => 'signed', 'signed_at' => now()]);
        $this->actAsRole($setup['admin'], 'Admin');

        $amendment = app(ContractService::class)->createAmendmentForAdmin($original->id);

        $this->assertSame(2, $amendment->version_number);
        $this->assertSame('draft', $amendment->status);
        $this->assertNotificationRecipients('contract.amendment_created', [
            $setup['customer']->id,
            $setup['agent']->id,
        ]);
        $this->assertSame('signed', $original->fresh()->status);
        $this->assertDatabaseCount('contract_signatures', 0);
    }

    public function test_unauthorized_operations_create_no_notifications(): void
    {
        Storage::fake('private');
        $setup = $this->createSetup();
        $contract = $this->createDraftContract($setup['deal']);
        $this->storePdf($contract);

        $otherCustomer = $this->makeUser('Other Contract Customer', [CustomerRole::NAME]);
        $this->actAsRole($otherCustomer, 'Customer');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]), ['acknowledgment' => '1'])->assertForbidden();

        $this->actAsRole($setup['admin'], 'Admin');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]), ['acknowledgment' => '1'])->assertNotFound();

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('contract_signatures', 0);
    }

    public function test_notification_failure_rolls_back_signing_and_amendment(): void
    {
        Storage::fake('private');
        $setup = $this->createSetup();
        $contract = $this->createDraftContract($setup['deal']);
        $this->storePdf($contract);
        $this->actAsRole($setup['customer'], 'Customer');
        $this->failNotificationWrites('Force Contract signing notification rollback.');

        try {
            app(ContractService::class)->signContractForCurrentUser($contract->id);
            $this->fail('Notification failure should abort signing.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Force Contract signing notification rollback.', $exception->getMessage());
        }

        $this->assertDatabaseCount('contract_signatures', 0);
        $this->assertSame('draft', $contract->fresh()->status);

        $this->actAsRole($setup['admin'], 'Admin');
        try {
            app(ContractService::class)->createAmendmentForAdmin($contract->id);
            $this->fail('Notification failure should abort amendment creation.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Force Contract signing notification rollback.', $exception->getMessage());
        }
        $this->assertDatabaseCount('contracts', 1);
    }

    private function createSetup(): array
    {
        $admin = $this->makeUser('Contract Admin', ['Admin']);
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage contracts',
            'guard_name' => 'web',
        ]);
        $admin->roles()->first()->givePermissionTo($permission);
        $agent = $this->makeUser('Contract Agent', ['Agent']);
        $customer = $this->makeUser('Contract Customer', [CustomerRole::NAME]);
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Contract Category '.$suffix,
            'slug' => 'contract-category-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Contract Owner '.$suffix]);
        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $customer->id,
            'property_code' => 'CONTRACT-'.$suffix,
            'title' => 'Contract Property '.$suffix,
            'slug' => 'contract-property-'.$suffix,
            'description' => 'Contract notification test property.',
            'bedrooms' => 2,
            'bathrooms' => 1,
            'garage_spaces' => 0,
            'address_id' => $this->createAddress($suffix)->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);
        $listing = PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 100000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        $inquiry = Inquiry::create([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Contract notification inquiry',
            'status' => 'new',
            'source' => 'contract-notification-test',
        ]);
        $deal = Deal::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'agreed_amount' => '100000.00',
            'currency' => 'MMK',
            'status' => 'pending',
        ]);
        $propertyAssignment = PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $assignment = InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        return compact(
            'admin',
            'agent',
            'customer',
            'deal',
            'inquiry',
            'propertyAssignment',
            'assignment'
        )
            + ['currentAssignment' => $assignment];
    }

    private function createDraftContract(Deal $deal, int $version = 1): Contract
    {
        return Contract::create([
            'deal_id' => $deal->id,
            'contract_number' => 'CTR-TEST-'.$deal->id.'-'.$version,
            'contract_type' => 'sale',
            'status' => 'draft',
            'version_number' => $version,
            'amends_contract_id' => $version === 1
                ? null
                : $deal->contracts()->where('version_number', $version - 1)->value('id'),
        ]);
    }

    private function storePdf(Contract $contract): void
    {
        $path = 'contracts/'.$contract->id.'/test.pdf';
        Storage::disk('private')->put($path, '%PDF-test');
        $contract->update(['document_path' => $path]);
    }

    private function makeUser(string $name, array $roles): User
    {
        $user = User::factory()->create(['name' => $name]);
        foreach ($roles as $roleName) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $user->assignRole($role);
        }
        return $user;
    }

    private function actAsRole(User $user, string $roleName): void
    {
        $role = $user->roles()
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->firstOrFail();
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);
    }

    private function createAddress(string $suffix): Address
    {
        $country = Country::create(['name' => 'Contract Country '.$suffix]);
        $state = State::create(['country_id' => $country->id, 'name' => 'Contract State '.$suffix]);
        $district = District::create(['state_region_id' => $state->id, 'name' => 'Contract District '.$suffix]);
        $township = Township::create(['district_id' => $district->id, 'name' => 'Contract Township '.$suffix]);
        $ward = Ward::create(['township_id' => $township->id, 'name' => 'Contract Ward '.$suffix]);
        return Address::create(['ward_id' => $ward->id, 'address_line' => 'Contract Avenue '.$suffix]);
    }

    private function failNotificationWrites(string $message): void
    {
        Event::listen('eloquent.creating: '.AppNotification::class, static function () use ($message): void {
            throw new RuntimeException($message);
        });
    }

    private function assertNotificationRecipients(string $type, array $recipientIds): void
    {
        $actual = AppNotification::query()
            ->where('type', $type)
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();
        sort($recipientIds);
        $this->assertSame($recipientIds, $actual);
    }

    private function assertNotificationData(string $type, array $expected): void
    {
        $notification = AppNotification::query()->where('type', $type)->firstOrFail();
        foreach ($expected as $key => $value) {
            $this->assertSame($value, $notification->data[$key]);
        }
    }
}
