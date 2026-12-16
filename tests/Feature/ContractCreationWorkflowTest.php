<?php

namespace Tests\Feature;

use App\Models\Address;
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
use App\Services\PropertyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContractCreationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_an_initial_contract_with_server_generated_values(): void
    {
        $this->actingAsAdminWithContractPermission();
        $deal = $this->createDeal('pending', 'sale');

        $this->post(route('role.contracts.store', ['roleSlug' => 'admin']), [
            'deal_id' => $deal->id,
            'contract_number' => 'CLIENT-CHOSEN',
            'contract_type' => 'rent',
            'document_path' => 'client/file.pdf',
            'status' => 'signed',
            'version_number' => 7,
            'signed_at' => now()->toDateTimeString(),
            'signed_date' => now()->toDateString(),
            'amends_contract_id' => 3,
            'cancellation_reason' => 'Client supplied',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'notes' => 'Client supplied',
        ])->assertSessionHasErrors([
            'contract_number',
            'contract_type',
            'document_path',
            'status',
            'version_number',
            'signed_at',
            'signed_date',
            'amends_contract_id',
            'cancellation_reason',
            'start_date',
            'end_date',
            'notes',
        ]);

        $this->assertDatabaseCount('contracts', 0);

        $this->post(route('role.contracts.store', ['roleSlug' => 'admin']), [
            'deal_id' => $deal->id,
        ])->assertRedirect(route('role.contracts.index', ['roleSlug' => 'admin']))
            ->assertSessionHas('success');

        $contract = Contract::query()->sole();

        $this->assertSame($deal->id, $contract->deal_id);
        $this->assertSame('sale', $contract->contract_type);
        $this->assertSame('draft', $contract->status);
        $this->assertSame(1, $contract->version_number);
        $this->assertSame(
            sprintf('CTR-%s-%06d', now()->format('Y'), $contract->id),
            $contract->contract_number
        );
        $this->assertNull($contract->document_path);
        $this->assertNull($contract->signed_at);
        $this->assertNull($contract->amends_contract_id);

        $this->get(route('role.contracts.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee($contract->contract_number);

        $this->get(route('role.contracts.show', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]))
            ->assertOk()
            ->assertSee('Not signed')
            ->assertSee('No notes provided.')
            ->assertSee('Not provided');
    }

    public function test_completed_deal_creates_a_rent_contract_and_ineligible_deals_are_excluded(): void
    {
        $this->actingAsAdminWithContractPermission();
        $pendingDeal = $this->createDeal('pending', 'sale');
        $completedDeal = $this->createDeal('completed', 'rent');
        $cancelledDeal = $this->createDeal('cancelled', 'sale');
        $existingContract = $this->createInitialContract($pendingDeal);

        $this->get(route('role.contracts.create', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertViewHas('deals', function ($deals) use ($pendingDeal, $completedDeal, $cancelledDeal): bool {
                return $deals->modelKeys() === [$completedDeal->id]
                    && ! $deals->contains('id', $pendingDeal->id)
                    && ! $deals->contains('id', $cancelledDeal->id);
            });

        $this->post(route('role.contracts.store', ['roleSlug' => 'admin']), [
            'deal_id' => $completedDeal->id,
        ])->assertRedirect(route('role.contracts.index', ['roleSlug' => 'admin']));

        $rentContract = Contract::query()->where('deal_id', $completedDeal->id)->sole();
        $this->assertSame('rent', $rentContract->contract_type);
        $this->assertSame('draft', $rentContract->status);
        $this->assertSame(1, $rentContract->version_number);

        $this->post(route('role.contracts.store', ['roleSlug' => 'admin']), [
            'deal_id' => $cancelledDeal->id,
        ])->assertSessionHasErrors('deal_id');

        $this->post(route('role.contracts.store', ['roleSlug' => 'admin']), [
            'deal_id' => $pendingDeal->id,
        ])->assertSessionHasErrors('deal_id');

        $this->assertDatabaseHas('contracts', ['id' => $existingContract->id]);
        $this->assertDatabaseCount('contracts', 2);
    }

    public function test_admin_can_view_complete_contract_details(): void
    {
        $this->actingAsAdminWithContractPermission();
        $deal = $this->createDeal('completed', 'sale');
        $deal->agent()->update(['phone' => '555-0101']);
        $deal->inquiry->customer()->update(['phone' => '555-0102']);
        $deal->inquiry->propertyListing()->update([
            'price' => '325000.00',
            'currency' => 'USD',
        ]);
        $contract = Contract::create([
            'deal_id' => $deal->id,
            'contract_number' => 'CTR-'.now()->format('Y').'-DETAIL-'.$deal->id,
            'contract_type' => 'sale',
            'status' => 'draft',
            'version_number' => 2,
            'start_date' => '2026-01-15',
            'end_date' => '2026-12-31',
            'signed_at' => '2026-01-16 10:30:00',
            'notes' => 'Contract review notes.',
        ]);

        $this->get(route('role.contracts.show', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]))
            ->assertOk()
            ->assertSee('Not uploaded')
            ->assertSee('Upload Document')
            ->assertSee('Contract information')
            ->assertSee($contract->contract_number)
            ->assertSee('Contract type')
            ->assertSee('Draft')
            ->assertSee('Version number')
            ->assertSee('Jan 15, 2026')
            ->assertSee('Dec 31, 2026')
            ->assertSee('Jan 16, 2026')
            ->assertSee('Contract review notes.')
            ->assertSee('Deal information')
            ->assertSee('#'.$deal->id)
            ->assertSee('Completed')
            ->assertSee('250,000.00 MMK')
            ->assertSee('Customer information')
            ->assertSee($deal->inquiry->customer->name)
            ->assertSee($deal->inquiry->customer->email)
            ->assertSee('555-0102')
            ->assertSee('Agent information')
            ->assertSee($deal->agent->name)
            ->assertSee($deal->agent->email)
            ->assertSee('555-0101')
            ->assertSee('Property information')
            ->assertSee('Contract Residence')
            ->assertSee('Contract Avenue')
            ->assertSee('Sale')
            ->assertSee('Listing price')
            ->assertSee('325,000.00 USD')
            ->assertSee('Listing currency')
            ->assertSee('Back to Contracts');

        $this->get(route('role.contracts.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee(route('role.contracts.show', [
                'roleSlug' => 'admin',
                'contract' => $contract->id,
            ]));
    }

    public function test_admin_uploads_a_private_pdf_that_can_be_viewed_and_downloaded_once(): void
    {
        Storage::fake('private');
        Storage::fake('public');
        $this->actingAsAdminWithContractPermission();
        $contract = $this->createInitialContract($this->createDeal('pending', 'sale'));

        $this->post(route('role.contracts.documents.store', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]), [
            'document' => UploadedFile::fake()->createWithContent(
                'original-client-name.pdf',
                "%PDF-1.4\nContract document test data\n"
            ),
        ])
            ->assertRedirect(route('role.contracts.show', [
                'roleSlug' => 'admin',
                'contract' => $contract->id,
            ]))
            ->assertSessionHas('success');

        $contract->refresh();
        $documentPath = $contract->document_path;

        $this->assertNotEmpty($documentPath);
        $this->assertMatchesRegularExpression(
            '#^contracts/'.$contract->id.'/[0-9a-f-]{36}\.pdf$#',
            $documentPath
        );
        $this->assertStringNotContainsString('original-client-name', $documentPath);
        $this->assertSame('draft', $contract->status);
        Storage::disk('private')->assertExists($documentPath);
        Storage::disk('public')->assertMissing($documentPath);
        $this->assertSame('private', config('filesystems.disks.private.visibility'));
        $this->assertNotSame(
            Storage::disk('private')->path($documentPath),
            Storage::disk('public')->path($documentPath)
        );

        $this->get(route('role.contracts.show', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]))
            ->assertOk()
            ->assertSee('Uploaded')
            ->assertSee('View PDF')
            ->assertSee('Download PDF');

        $viewResponse = $this->get(route('role.contracts.documents.view', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('no-store', $viewResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $viewResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('inline', $viewResponse->headers->get('Content-Disposition'));
        $viewResponse->assertStreamedContent("%PDF-1.4\nContract document test data\n");

        $downloadResponse = $this->get(route('role.contracts.documents.download', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment', $downloadResponse->headers->get('Content-Disposition'));
        $this->assertStringContainsString(
            'contract-'.$contract->id.'.pdf',
            $downloadResponse->headers->get('Content-Disposition')
        );
        $downloadResponse->assertStreamedContent("%PDF-1.4\nContract document test data\n");

        $this->post(route('role.contracts.documents.store', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]), [
            'document' => UploadedFile::fake()->create('second.pdf', 1, 'application/pdf'),
        ])->assertSessionHasErrors('document');

        $this->assertSame($documentPath, $contract->fresh()->document_path);
        $this->assertSame('draft', $contract->fresh()->status);
        $this->assertCount(1, Storage::disk('private')->allFiles('contracts/'.$contract->id));
    }

    public function test_contract_document_upload_rejects_non_pdf_and_files_over_ten_megabytes(): void
    {
        Storage::fake('private');
        $this->actingAsAdminWithContractPermission();
        $contract = $this->createInitialContract($this->createDeal('pending', 'sale'));
        $uploadUrl = route('role.contracts.documents.store', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]);

        $this->post($uploadUrl, [
            'document' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
        ])->assertSessionHasErrors('document');

        $this->post($uploadUrl, [
            'document' => UploadedFile::fake()->create('oversized.pdf', 10241, 'application/pdf'),
        ])->assertSessionHasErrors('document');

        $this->post($uploadUrl, [
            'document' => UploadedFile::fake()->create('client-path.pdf', 1, 'application/pdf'),
            'document_path' => 'contracts/another-contract/private.pdf',
        ])->assertSessionHasErrors('document_path');

        $this->assertNull($contract->fresh()->document_path);
        $this->assertSame('draft', $contract->fresh()->status);
        $this->assertSame([], Storage::disk('private')->allFiles('contracts/'.$contract->id));
    }

    public function test_contract_document_routes_require_admin_contract_access(): void
    {
        Storage::fake('private');
        $contract = $this->createInitialContract($this->createDeal('pending', 'sale'));
        $documentPath = 'contracts/'.$contract->id.'/existing-document.pdf';
        Storage::disk('private')->put($documentPath, '%PDF-1.4');
        $contract->update(['document_path' => $documentPath]);
        $uploadUrl = route('role.contracts.documents.store', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]);
        $viewUrl = route('role.contracts.documents.view', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]);
        $downloadUrl = route('role.contracts.documents.download', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]);

        $admin = $this->createUserWithRole('Admin');
        $this->actingAs($admin)->withSession(['active_role_id' => $admin->roles()->first()->id]);
        $this->post($uploadUrl, [
            'document' => UploadedFile::fake()->create('document.pdf', 1, 'application/pdf'),
        ])->assertForbidden();
        $this->get($viewUrl)->assertForbidden();
        $this->get($downloadUrl)->assertForbidden();

        $agent = $this->createUserWithRole('Agent');
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage contracts',
            'guard_name' => 'web',
        ]);
        $agent->roles()->first()->givePermissionTo($permission);
        $this->actingAs($agent)->withSession(['active_role_id' => $agent->roles()->first()->id]);
        $this->post($uploadUrl, [
            'document' => UploadedFile::fake()->create('document.pdf', 1, 'application/pdf'),
        ])->assertForbidden();
        $this->get($viewUrl)->assertForbidden();
        $this->get($downloadUrl)->assertForbidden();
    }

    public function test_missing_contract_documents_return_not_found(): void
    {
        Storage::fake('private');
        $this->actingAsAdminWithContractPermission();
        $contract = $this->createInitialContract($this->createDeal('pending', 'sale'));
        $contract->update(['document_path' => 'contracts/'.$contract->id.'/missing.pdf']);

        $this->get(route('role.contracts.documents.view', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]))->assertNotFound();
        $this->get(route('role.contracts.documents.download', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]))->assertNotFound();
        $this->get(route('role.contracts.documents.view', [
            'roleSlug' => 'admin',
            'contract' => $contract->id + 1000,
        ]))->assertNotFound();
    }

    public function test_contract_routes_require_admin_role_and_contract_permission(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $this->actingAs($admin)->withSession(['active_role_id' => $admin->roles()->first()->id]);
        $deal = $this->createDeal('pending', 'sale');
        $contract = $this->createInitialContract($deal);

        $this->get(route('role.contracts.index', ['roleSlug' => 'admin']))
            ->assertForbidden();
        $this->get(route('role.contracts.show', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]))->assertForbidden();

        $agent = $this->createUserWithRole('Agent');
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage contracts',
            'guard_name' => 'web',
        ]);
        $agent->roles()->first()->givePermissionTo($permission);

        $this->actingAs($agent)->withSession(['active_role_id' => $agent->roles()->first()->id]);
        $this->get(route('role.contracts.index', ['roleSlug' => 'admin']))
            ->assertForbidden();
        $this->get(route('role.contracts.show', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]))->assertForbidden();

        $legacyRole = Role::query()->firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $legacyRole->givePermissionTo($permission);
        $legacySuperAdmin = User::factory()->create();
        $legacySuperAdmin->assignRole($legacyRole);

        $this->actingAs($legacySuperAdmin)
            ->withSession(['active_role_id' => $legacyRole->id]);
        $this->get(route('role.contracts.index', ['roleSlug' => 'admin']))
            ->assertForbidden();
        $this->get(route('role.contracts.show', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]))->assertForbidden();

        $customer = $this->createUserWithRole('Customer');
        $this->actingAsRole($customer, 'Customer');
        $this->get(route('role.contracts.index', ['roleSlug' => 'admin']))
            ->assertForbidden();
    }

    public function test_customer_owner_can_acknowledge_once_without_spoofable_signer_fields(): void
    {
        Storage::fake('private');
        $deal = $this->createDeal('pending', 'sale');
        $contract = $this->createInitialContract($deal);
        $this->storeTestPdf($contract);
        $customer = $deal->inquiry->customer;
        $this->actingAsRole($customer, 'Customer');
        $url = route('role.contract-signing.sign', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]);

        $this->post($url, [
            'acknowledgment' => '1',
            'signer_id' => $deal->agent_id,
            'signer_role' => 'Agent',
        ])->assertSessionHasErrors(['signer_id', 'signer_role']);

        $this->assertDatabaseCount('contract_signatures', 0);

        $this->post($url, ['acknowledgment' => '1'])
            ->assertRedirect(route('role.contract-signing.show', [
                'roleSlug' => 'customer',
                'contract' => $contract->id,
            ]));

        $this->assertDatabaseHas('contract_signatures', [
            'contract_id' => $contract->id,
            'signer_id' => $customer->id,
            'signer_role' => 'Customer',
        ]);
        $this->assertSame('draft', $contract->fresh()->status);
        $this->assertNull($contract->fresh()->signed_at);

        $this->post($url, ['acknowledgment' => '1'])
            ->assertSessionHasErrors('acknowledgment');
        $this->assertDatabaseCount('contract_signatures', 1);
    }

    public function test_signing_requires_a_pdf_and_rejects_non_owners_and_admins(): void
    {
        Storage::fake('private');
        $deal = $this->createDeal('pending', 'sale');
        $contract = $this->createInitialContract($deal);
        $url = route('role.contract-signing.sign', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]);
        $customer = $deal->inquiry->customer;

        $this->actingAsRole($customer, 'Customer');
        $this->post($url, ['acknowledgment' => '1'])
            ->assertSessionHasErrors('document');
        $contract->update(['document_path' => 'contracts/'.$contract->id.'/missing.pdf']);
        $this->post($url, ['acknowledgment' => '1'])
            ->assertSessionHasErrors('document');

        $otherCustomer = $this->createUserWithRole('Customer');
        $this->actingAsRole($otherCustomer, 'Customer');
        $this->post($url, ['acknowledgment' => '1'])->assertForbidden();

        $this->actingAsAdminWithContractPermission();
        $this->post($url, ['acknowledgment' => '1'])->assertForbidden();

        $this->assertDatabaseCount('contract_signatures', 0);
        $this->assertSame('draft', $contract->fresh()->status);
    }

    public function test_current_agent_and_customer_must_sign_and_reassignment_preserves_history(): void
    {
        Storage::fake('private');
        $deal = $this->createDeal('pending', 'sale');
        $contract = $this->createInitialContract($deal);
        $documentPath = $this->storeTestPdf($contract);
        $inquiry = $deal->inquiry;
        $previousAgent = $inquiry->currentAssignment->agent;
        $agentSignUrl = route('role.contract-signing.sign', [
            'roleSlug' => 'agent',
            'contract' => $contract->id,
        ]);

        $this->actingAsRole($previousAgent, 'Agent');
        $this->post($agentSignUrl, ['acknowledgment' => '1'])
            ->assertRedirect(route('role.contract-signing.show', [
                'roleSlug' => 'agent',
                'contract' => $contract->id,
            ]));

        $this->assertSame('draft', $contract->fresh()->status);
        $this->assertNull($contract->fresh()->signed_at);
        $this->assertDatabaseHas('contract_signatures', [
            'contract_id' => $contract->id,
            'signer_id' => $previousAgent->id,
            'signer_role' => 'Agent',
        ]);

        $this->actingAsAdminWithContractPermission();
        $this->post(route('role.contracts.documents.store', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]), [
            'document' => UploadedFile::fake()->create('replacement.pdf', 1, 'application/pdf'),
        ])->assertSessionHasErrors('document');
        $this->assertSame($documentPath, $contract->fresh()->document_path);

        $currentAgent = $this->createUserWithRole('Agent');
        app(PropertyService::class)->assignAgent(
            (int) $inquiry->propertyListing->property_id,
            (int) $currentAgent->getKey()
        );

        $this->actingAsRole($previousAgent, 'Agent');
        $this->post($agentSignUrl, ['acknowledgment' => '1'])->assertForbidden();

        $customer = $inquiry->customer;
        $this->actingAsRole($customer, 'Customer');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]), ['acknowledgment' => '1']);
        $this->assertSame('draft', $contract->fresh()->status);
        $this->assertNull($contract->fresh()->signed_at);

        $this->actingAsRole($currentAgent, 'Agent');
        $this->post($agentSignUrl, ['acknowledgment' => '1']);

        $contract->refresh();
        $this->assertSame('signed', $contract->status);
        $this->assertNotNull($contract->signed_at);
        $this->assertSame('completed', $deal->fresh()->status);
        $this->assertNotNull($deal->fresh()->getRawOriginal('completed_at'));
        $this->assertDatabaseHas('contract_signatures', [
            'contract_id' => $contract->id,
            'signer_id' => $previousAgent->id,
            'signer_role' => 'Agent',
        ]);
        $this->assertDatabaseHas('contract_signatures', [
            'contract_id' => $contract->id,
            'signer_id' => $currentAgent->id,
            'signer_role' => 'Agent',
        ]);
        $this->assertDatabaseHas('contract_signatures', [
            'contract_id' => $contract->id,
            'signer_id' => $customer->id,
            'signer_role' => 'Customer',
        ]);

        $this->post($agentSignUrl, ['acknowledgment' => '1'])
            ->assertSessionHasErrors('acknowledgment');

        $this->actingAsAdminWithContractPermission();
        $this->get(route('role.contracts.show', [
            'roleSlug' => 'admin',
            'contract' => $contract->id,
        ]))->assertOk()
            ->assertSee($previousAgent->name)
            ->assertSee($currentAgent->name)
            ->assertSee('Electronic acknowledgement history');
    }

    public function test_signers_can_access_only_their_contract_pdf_routes(): void
    {
        Storage::fake('private');
        $deal = $this->createDeal('pending', 'sale');
        $contract = $this->createInitialContract($deal);
        $this->storeTestPdf($contract);
        $customer = $deal->inquiry->customer;
        $agent = $deal->inquiry->currentAssignment->agent;
        $customerIndex = route('role.contract-signing.index', ['roleSlug' => 'customer']);
        $customerShow = route('role.contract-signing.show', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]);
        $customerView = route('role.contract-signing.documents.view', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]);
        $customerDownload = route('role.contract-signing.documents.download', [
            'roleSlug' => 'customer',
            'contract' => $contract->id,
        ]);

        $this->actingAsRole($customer, 'Customer');
        $this->get($customerIndex)->assertOk()->assertSee($contract->contract_number);
        $this->get($customerShow)->assertOk()->assertSee('Customer acknowledgement');
        $this->get($customerView)->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=contract-'.$contract->id.'.pdf');
        $this->get($customerDownload)->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=contract-'.$contract->id.'.pdf');

        $otherCustomer = $this->createUserWithRole('Customer');
        $this->actingAsRole($otherCustomer, 'Customer');
        $this->get($customerShow)->assertNotFound();
        $this->get($customerView)->assertNotFound();
        $this->get($customerDownload)->assertNotFound();

        $this->actingAsRole($agent, 'Agent');
        $agentIndex = route('role.contract-signing.index', ['roleSlug' => 'agent']);
        $agentView = route('role.contract-signing.documents.view', [
            'roleSlug' => 'agent',
            'contract' => $contract->id,
        ]);
        $this->get($agentIndex)->assertOk()->assertSee($contract->contract_number);
        $this->get($agentView)->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_admin_creates_independent_amendment_versions_and_preserves_signed_contract_history(): void
    {
        Storage::fake('private');
        $deal = $this->createDeal('pending', 'sale');
        $original = $this->createInitialContract($deal);
        $originalPath = $this->storeTestPdf($original);
        $originalSignedAt = now()->subDay()->startOfSecond();
        $original->update([
            'status' => 'signed',
            'signed_at' => $originalSignedAt,
        ]);
        $customer = $deal->inquiry->customer;
        $agent = $deal->inquiry->currentAssignment->agent;
        $customerSignedAt = $originalSignedAt->copy()->addMinutes(1);
        $agentSignedAt = $originalSignedAt->copy()->addMinutes(2);
        ContractSignature::create([
            'contract_id' => $original->id,
            'signer_id' => $customer->id,
            'signer_role' => 'Customer',
            'signed_at' => $customerSignedAt,
        ]);
        ContractSignature::create([
            'contract_id' => $original->id,
            'signer_id' => $agent->id,
            'signer_role' => 'Agent',
            'signed_at' => $agentSignedAt,
        ]);
        $originalSignatureIds = $original->signatures()->pluck('id')->all();

        $this->actingAsAdminWithContractPermission();
        $createAmendmentUrl = route('role.contracts.amendments.store', [
            'roleSlug' => 'admin',
            'contract' => $original->id,
        ]);
        $this->post($createAmendmentUrl)
            ->assertRedirect();

        $amendment = Contract::query()
            ->where('deal_id', $deal->id)
            ->where('version_number', 2)
            ->firstOrFail();

        $this->assertSame($original->id, $amendment->amends_contract_id);
        $this->assertSame($deal->id, $amendment->deal_id);
        $this->assertSame('sale', $amendment->contract_type);
        $this->assertSame('draft', $amendment->status);
        $this->assertNull($amendment->document_path);
        $this->assertNull($amendment->signed_at);
        $this->assertCount(0, $amendment->signatures);
        $this->assertNotSame($original->contract_number, $amendment->contract_number);
        $this->assertSame(
            1,
            Contract::query()->where('contract_number', $amendment->contract_number)->count()
        );
        $this->assertDatabaseHas('contracts', [
            'id' => $amendment->id,
            'deal_id' => $deal->id,
            'version_number' => 2,
            'amends_contract_id' => $original->id,
            'status' => 'draft',
            'document_path' => null,
            'signed_at' => null,
        ]);

        $original->refresh();
        $this->assertSame('signed', $original->status);
        $this->assertSame($originalPath, $original->document_path);
        $this->assertSame(
            $originalSignedAt->toDateTimeString(),
            $original->signed_at->toDateTimeString()
        );
        $this->assertSame($originalSignatureIds, $original->signatures()->pluck('id')->all());
        $this->assertSame(2, $original->signatures()->count());
        Storage::disk('private')->assertExists($originalPath);

        $this->get(route('role.contracts.show', [
            'roleSlug' => 'admin',
            'contract' => $original->id,
        ]))->assertOk()
            ->assertSee($amendment->contract_number)
            ->assertSee('Create Amendment')
            ->assertSee('Contract version history');
        $this->get(route('role.contracts.show', [
            'roleSlug' => 'admin',
            'contract' => $amendment->id,
        ]))->assertOk()
            ->assertSee($original->contract_number);

        $this->post(route('role.contracts.documents.store', [
            'roleSlug' => 'admin',
            'contract' => $amendment->id,
        ]), [
            'document' => UploadedFile::fake()->create('amendment.pdf', 1, 'application/pdf'),
        ])->assertRedirect(route('role.contracts.show', [
            'roleSlug' => 'admin',
            'contract' => $amendment->id,
        ]));

        $amendment->refresh();
        $this->assertNotSame($original->document_path, $amendment->document_path);
        Storage::disk('private')->assertExists($amendment->document_path);

        $this->actingAsRole($customer, 'Customer');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'customer',
            'contract' => $amendment->id,
        ]), ['acknowledgment' => '1']);
        $this->assertSame('draft', $amendment->fresh()->status);
        $this->assertSame(1, $amendment->signatures()->count());
        $this->assertDatabaseHas('contract_signatures', [
            'contract_id' => $amendment->id,
            'signer_id' => $customer->id,
            'signer_role' => 'Customer',
        ]);

        $this->actingAsRole($agent, 'Agent');
        $this->post(route('role.contract-signing.sign', [
            'roleSlug' => 'agent',
            'contract' => $amendment->id,
        ]), ['acknowledgment' => '1']);
        $this->assertSame('signed', $amendment->fresh()->status);
        $this->assertSame(2, $amendment->signatures()->count());

        $this->actingAsAdminWithContractPermission();
        $this->post(route('role.contracts.amendments.store', [
            'roleSlug' => 'admin',
            'contract' => $amendment->id,
        ]))->assertRedirect();
        $thirdVersion = Contract::query()
            ->where('deal_id', $deal->id)
            ->where('version_number', 3)
            ->firstOrFail();
        $this->assertSame($amendment->id, $thirdVersion->amends_contract_id);
        $this->assertSame('draft', $thirdVersion->status);
        $this->assertNull($thirdVersion->document_path);
        $this->assertNull($thirdVersion->signed_at);
        $this->assertCount(0, $thirdVersion->signatures);

        $original->refresh();
        $this->assertSame('signed', $original->status);
        $this->assertSame($originalPath, $original->document_path);
        $this->assertSame(
            $originalSignedAt->toDateTimeString(),
            $original->signed_at->toDateTimeString()
        );
        $this->assertSame($originalSignatureIds, $original->signatures()->pluck('id')->all());
    }

    public function test_amendment_creation_requires_admin_permission_and_rejects_client_relationship_fields(): void
    {
        $firstDeal = $this->createDeal('pending', 'sale');
        $firstContract = $this->createInitialContract($firstDeal);
        $otherDeal = $this->createDeal('pending', 'sale');
        $otherContract = $this->createInitialContract($otherDeal);
        $url = route('role.contracts.amendments.store', [
            'roleSlug' => 'admin',
            'contract' => $firstContract->id,
        ]);

        $agent = $this->createUserWithRole('Agent');
        $this->actingAsRole($agent, 'Agent');
        $this->post($url)->assertForbidden();

        $adminWithoutPermission = $this->createUserWithRole('Admin');
        $this->actingAsRole($adminWithoutPermission, 'Admin');
        $this->post($url)->assertForbidden();

        $this->actingAsAdminWithContractPermission();
        $this->post($url, [
            'deal_id' => $otherDeal->id,
            'contract_number' => 'CLIENT-CHOSEN',
            'status' => 'signed',
            'version_number' => 99,
            'amends_contract_id' => $otherContract->id,
        ])->assertSessionHasErrors([
            'deal_id',
            'contract_number',
            'status',
            'version_number',
            'amends_contract_id',
        ]);

        $this->assertDatabaseCount('contracts', 2);
        $this->assertDatabaseMissing('contracts', [
            'deal_id' => $firstDeal->id,
            'version_number' => 2,
        ]);
    }

    private function actingAsRole(User $user, string $roleName): void
    {
        $role = $user->roles()
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->firstOrFail();

        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);
    }

    private function actingAsAdminWithContractPermission(): User
    {
        $admin = $this->createUserWithRole('Admin');
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage contracts',
            'guard_name' => 'web',
        ]);
        $admin->roles()->first()->givePermissionTo($permission);

        $this->actingAs($admin)->withSession(['active_role_id' => $admin->roles()->first()->id]);

        return $admin;
    }

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createDeal(string $status, string $purpose): Deal
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole('Customer');
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Contract Residence '.$suffix,
            'slug' => 'contract-residence-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Contract Owner '.$suffix]);
        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $customer->id,
            'property_code' => 'CTR-'.Str::upper($suffix),
            'title' => 'Contract Residence '.$suffix,
            'slug' => 'contract-residence-'.$suffix,
            'description' => 'A property for Contract creation tests.',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'garage_spaces' => 1,
            'address_id' => $this->createAddress($suffix)->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);
        $listing = PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => $purpose,
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        $inquiry = Inquiry::create([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Contract inquiry '.$suffix,
            'status' => 'new',
            'source' => 'contract-test',
        ]);

        $deal = Deal::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'agreed_amount' => '250000.00',
            'currency' => 'MMK',
            'status' => $status,
        ]);
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        return $deal;
    }

    private function storeTestPdf(Contract $contract): string
    {
        $path = 'contracts/'.$contract->id.'/uploaded-document.pdf';
        Storage::disk('private')->put($path, '%PDF-1.4 test content');
        $contract->update(['document_path' => $path]);

        return $path;
    }

    private function createInitialContract(Deal $deal): Contract
    {
        return Contract::create([
            'deal_id' => $deal->id,
            'contract_number' => 'CTR-'.now()->format('Y').'-EXISTING-'.$deal->id,
            'contract_type' => 'sale',
            'status' => 'draft',
            'version_number' => 1,
        ]);
    }

    private function createAddress(string $suffix): Address
    {
        $country = Country::create(['name' => 'Contract Country '.$suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'Contract State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'Contract District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Contract Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Contract Ward '.$suffix,
        ]);

        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'Contract Avenue '.$suffix,
        ]);
    }
}
