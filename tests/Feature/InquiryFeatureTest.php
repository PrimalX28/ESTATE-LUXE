<?php

namespace Tests\Feature;

use App\Mail\InquiryCustomerReplyMail;
use App\Models\Address;
use App\Models\Country;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Models\InquiryMessage;
use App\Models\InquiryStatusHistory;
use App\Models\Permission;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyOwner;
use App\Models\PropertyType;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Repositories\InquiryRepository;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class InquiryFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_inquiry_policy_authorization_matrix(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $assignedAgent = $this->createUserWithRole('Agent');
        $unassignedAgent = $this->createUserWithRole('Agent');
        $owner = $this->createUserWithRole(CustomerRole::NAME);
        $otherCustomer = $this->createUserWithRole(CustomerRole::NAME);
        $unsupported = $this->createUserWithRole('Unsupported');

        $inquiry = $this->createInquiry($owner);
        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $assignedAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        $this->assertPolicyAllows($admin, 'viewAny', Inquiry::class);
        $this->assertPolicyAllows($assignedAgent, 'viewAny', Inquiry::class);
        $this->assertPolicyAllows($unassignedAgent, 'viewAny', Inquiry::class);
        $this->assertPolicyAllows($owner, 'viewAny', Inquiry::class);
        $this->assertPolicyAllows($otherCustomer, 'viewAny', Inquiry::class);
        $this->assertPolicyDenies($unsupported, 'viewAny', Inquiry::class);

        $this->assertPolicyAllows($admin, 'view', $inquiry);
        $this->assertPolicyAllows($assignedAgent, 'view', $inquiry);
        $this->assertPolicyDenies($unassignedAgent, 'view', $inquiry);
        $this->assertPolicyAllows($owner, 'view', $inquiry);
        $this->assertPolicyDenies($otherCustomer, 'view', $inquiry);

        foreach ([$assignedAgent, $unassignedAgent, $owner, $otherCustomer, $unsupported] as $user) {
            $this->assertPolicyDenies($user, 'assign', $inquiry);
        }
        $this->assertPolicyAllows($admin, 'assign', $inquiry);

        foreach ([$unassignedAgent, $owner, $otherCustomer, $unsupported] as $user) {
            $this->assertPolicyDenies($user, 'updateStatus', $inquiry);
        }
        $this->assertPolicyAllows($admin, 'updateStatus', $inquiry);

        $this->assertPolicyAllows($assignedAgent, 'updateStatus', $inquiry);
        $this->assertPolicyAllows($admin, 'sendMessage', $inquiry);
        $this->assertPolicyDenies($assignedAgent, 'sendMessage', $inquiry);
        $this->assertPolicyAllows($owner, 'sendMessage', $inquiry);
        $this->assertPolicyDenies($unassignedAgent, 'sendMessage', $inquiry);
        $this->assertPolicyDenies($otherCustomer, 'sendMessage', $inquiry);
        $this->assertPolicyDenies($unsupported, 'sendMessage', $inquiry);

        $this->assertPolicyAllows($assignedAgent, 'replyToCustomer', $inquiry);
        foreach ([$admin, $unassignedAgent, $owner, $otherCustomer, $unsupported] as $user) {
            $this->assertPolicyDenies($user, 'replyToCustomer', $inquiry);
        }
    }

    public function test_supported_role_inquiry_lists_are_allowed_and_unsupported_roles_are_denied(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $unsupported = $this->createUserWithRole('Unsupported');

        foreach ([
            [$admin, 'admin'],
            [$agent, 'agent'],
            [$customer, 'customer'],
        ] as [$user, $slug]) {
            $response = $this->actingAs($user)
                ->get(route('role.inquiries.index', ['roleSlug' => $slug]))
                ->assertOk();

            if ($slug === 'customer') {
                $response->assertSee(asset('images/inquiry-bg.jpg'), false);
            }
        }

        $this->actingAs($unsupported)
            ->get(route('role.inquiries.index', ['roleSlug' => 'unsupported']))
            ->assertForbidden();
    }

    public function test_admin_inquiry_page_hides_preview_reduces_spacing_and_omits_in_progress_kpi(): void
    {
        Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $admin = $this->createUserWithRole('Admin');

        $response = $this->actingAs($admin)
            ->get(route('role.inquiries.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertDontSee('Preview Empty State');

        $content = $response->getContent();
        $this->assertStringContainsString('-mt-2 sm:-mt-4 lg:-mt-6', $content);

        preg_match('/<section aria-label="Inquiry Summary"[^>]*>(.*?)<\/section>/s', $content, $adminSummary);
        $this->assertArrayHasKey(1, $adminSummary);
        $this->assertStringNotContainsString('In Progress', $adminSummary[1]);
        $this->assertSame(3, substr_count($adminSummary[1], 'data-kpi-tone='));
    }

    public function test_agent_inquiry_header_keeps_breadcrumb_but_hides_title_and_description(): void
    {
        $agent = $this->createUserWithRole('Agent');

        $response = $this->actingAs($agent)
            ->get(route('role.inquiries.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('Agent Workspace')
            ->assertDontSee('Follow up with customers who have inquiries about your assigned properties.');

        $this->assertStringNotContainsString('>My Inquiries</h1>', $response->getContent());
    }

    public function test_agent_inquiry_summary_shows_contacted_instead_of_in_progress_and_closed(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $contactedInquiry = $this->createInquiry($customer, ['status' => 'contacted']);
        InquiryAssignment::create([
            'inquiry_id' => $contactedInquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        $response = $this->actingAs($agent)
            ->get(route('role.inquiries.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertViewHas('statistics', fn (array $statistics): bool => $statistics['contacted_inquiries'] === 1);
        $content = $response->getContent();

        preg_match('/<section aria-label="My Inquiry Summary"[^>]*>(.*?)<\/section>/s', $content, $summary);

        $this->assertArrayHasKey(1, $summary);
        $this->assertStringContainsString('Assigned Inquiries', $summary[1]);
        $this->assertStringContainsString('Contacted', $summary[1]);
        $this->assertStringNotContainsString('In Progress', $summary[1]);
        $this->assertStringNotContainsString('Closed', $summary[1]);
        $this->assertSame(3, substr_count($summary[1], 'data-kpi-tone='));
        $this->assertStringNotContainsString('Waiting for Customer', $summary[1]);
        $this->assertStringNotContainsString('id="drawer-status-select"', $content);
        preg_match('/<select\b[^>]*\bid="filter-status"[^>]*>(.*?)<\/select>/s', $content, $filterOptions);
        $this->assertArrayHasKey(1, $filterOptions);
        $this->assertStringContainsString('>New</option>', $filterOptions[1]);
        $this->assertStringContainsString('>Contacted</option>', $filterOptions[1]);
        $this->assertStringNotContainsString('In Progress', $filterOptions[1]);
        $this->assertStringNotContainsString('Closed', $filterOptions[1]);
        $this->assertStringNotContainsString('Waiting for Customer', $filterOptions[1]);
    }

    public function test_agent_inquiry_drawer_keeps_appointment_and_reply_actions_without_conversation_history(): void
    {
        $agent = $this->createUserWithRole('Agent');
        $content = $this->actingAs($agent)
            ->get(route('role.inquiries.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('id="drawer-make-appointment-btn"', $content);
        $this->assertStringContainsString('Make Appointment', $content);
        $this->assertStringContainsString('id="drawer-appointment-notice"', $content);
        $this->assertStringContainsString('An active appointment already exists for this inquiry', $content);
        $this->assertStringContainsString('Appointments can be created for New, Assigned, or Contacted inquiries.', $content);
        $this->assertStringContainsString('makeAppointmentButton.href = agentAppointmentCreateUrl.replace(', $content);
        $this->assertStringContainsString('id="drawer-reply-to-customer-btn"', $content);
        $this->assertStringContainsString('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>', $content);
        $this->assertStringContainsString('>Reply</span>', $content);
        $this->assertStringContainsString('border-[#E8E2D8]', $content);
        $this->assertStringContainsString('bg-gradient-to-b from-[#FFFDF9] to-white', $content);
        $this->assertStringNotContainsString('id="drawer-message-history"', $content);
        $this->assertStringNotContainsString('>Conversation</h4>', $content);
        $this->assertStringNotContainsString('Conversation messages are view-only.', $content);
    }

    public function test_admin_inquiry_list_renders_related_property_location_and_image_or_missing_image_state(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        Storage::fake('private');

        $withImage = $this->createInquiry($customer);
        $property = $withImage->propertyListing->property;
        Storage::disk('private')->put('uploads/inquiry-property.webp', 'test image');
        $property->media()->create([
            'disk' => 'private',
            'file_path' => 'uploads/inquiry-property.webp',
            'mime_type' => 'image/webp',
            'file_size' => 1024,
            'is_primary' => true,
        ]);
        $this->createInquiry($customer);
        $unavailablePropertyInquiry = $this->createInquiry($customer);
        $unavailablePropertyInquiry->propertyListing->property->delete();

        $response = $this->actingAs($admin)
            ->get(route('role.inquiries.index', ['roleSlug' => 'admin']))
            ->assertOk();
        $content = str_replace('\\/', '/', $response->getContent());

        $this->assertStringContainsString($property->title, $content);
        $this->assertStringContainsString($property->address->address_line, $content);
        $this->assertStringContainsString(route('properties.image', $property->id), $content);
        $this->assertStringContainsString(
            '"propertyDetailsUrl":"'.route('properties.show', ['id' => $property->id]).'"',
            $content
        );
        $this->assertStringContainsString('title="Reassign"', $content);
        $this->assertStringContainsString('aria-label="Reassign"', $content);
        $this->assertStringContainsString('propertyDetailsLink.href = item.propertyDetailsUrl', $content);
        $this->assertStringContainsString('id="drawer-property-details-link"', $content);
        $this->assertStringContainsString('"propertyImage":null', $content);
        $this->assertStringContainsString('"propertyDetailsUrl":null', $content);
        $this->assertStringContainsString('"propertyTitle":"Property unavailable"', $content);
        $this->assertStringContainsString('"propertyLocation":"Location unavailable"', $content);
        $this->assertStringContainsString('No image available', $content);
        $this->assertStringNotContainsString('placehold.co', $content);
        $this->assertStringNotContainsString('2026-12-08 11:57', $content);
        $this->assertStringNotContainsString('Agent assignment updated by System Administrator.', $content);

        $this->actingAs($admin)
            ->get(route('properties.image', $property->id))
            ->assertOk();
    }

    public function test_agent_inquiry_list_formats_location_from_address_components_when_address_line_is_missing(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);
        $address = $inquiry->propertyListing->property->address;
        $address->update([
            'address_line' => null,
            'house_number' => '42',
            'street_name' => 'Harbor Road',
        ]);

        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        $content = str_replace('\\/', '/', $this->actingAs($agent)
            ->get(route('role.inquiries.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->getContent());

        $this->assertStringContainsString('"propertyLocation":"42 Harbor Road, Ward ', $content);
    }

    public function test_admin_inquiry_customer_profile_link_uses_the_authorized_user_route(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);
        $admin->roles()->where('roles.name', 'Admin')->firstOrFail()->givePermissionTo($permission);
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $this->createInquiry($customer);

        $response = $this->actingAs($admin)
            ->withSession(['active_role_id' => $admin->roles()->where('roles.name', 'Admin')->value('roles.id')])
            ->get(route('role.inquiries.index', ['roleSlug' => 'admin']))
            ->assertOk();

        $response->assertSee('id="drawer-customer-profile-link"', false)
            ->assertSee('"customerProfileUrl":"'.route('role.users.show', [
                'roleSlug' => 'admin',
                'user' => $customer,
            ]).'"', false);
    }

    public function test_admin_inquiry_customer_profile_link_is_hidden_without_user_management_permission(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $this->createInquiry($customer);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $admin->roles()->where('roles.name', 'Admin')->value('roles.id')])
            ->get(route('role.inquiries.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertDontSee('id="drawer-customer-profile-link"', false)
            ->assertSee('"customerProfileUrl":null', false);
    }

    public function test_agent_inquiry_list_shows_assigned_data_without_admin_controls(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $otherCustomer = $this->createUserWithRole(CustomerRole::NAME);
        $agent->update(['phone' => '555-0199']);
        $customer->update(['phone' => '555-0134']);
        Storage::fake('private');

        $assignedInquiry = $this->createInquiry($customer);
        $property = $assignedInquiry->propertyListing->property;
        $propertyType = PropertyType::create([
            'property_category_id' => $property->category_id,
            'name' => 'Condominium',
            'slug' => 'condominium-' . Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
        $property->update([
            'property_type_id' => $propertyType->id,
            'floor_area' => 1800,
            'floor_area_unit' => 'sqft',
        ]);
        $property->update(['created_by' => $agent->id]);
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);
        Storage::disk('private')->put('uploads/agent-inquiry.webp', 'test image');
        $property->media()->create([
            'disk' => 'private',
            'file_path' => 'uploads/agent-inquiry.webp',
            'mime_type' => 'image/webp',
            'file_size' => 1024,
            'is_primary' => true,
        ]);
        InquiryMessage::create([
            'inquiry_id' => $assignedInquiry->id,
            'sender_id' => $customer->id,
            'message' => 'I would like to schedule a property viewing.',
        ]);

        $unassignedInquiry = $this->createInquiry($otherCustomer);
        InquiryAssignment::create([
            'inquiry_id' => $assignedInquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        $response = $this->actingAs($agent)
            ->get(route('role.inquiries.index', ['roleSlug' => 'agent']))
            ->assertOk();
        $content = str_replace('\\/', '/', $response->getContent());

        $this->assertStringContainsString($customer->name, $content);
        $this->assertStringContainsString($property->title, $content);
        $this->assertStringContainsString($property->address->address_line, $content);
        $this->assertStringContainsString('"propertyType":"Condominium"', $content);
        $this->assertStringContainsString('"propertyPrice":"MMK 250,000.00"', $content);
        $this->assertStringContainsString('"propertyBedrooms":"3"', $content);
        $this->assertStringContainsString('"propertyBathrooms":"2.5"', $content);
        $this->assertStringContainsString('"propertyPurpose":"For Sale"', $content);
        $this->assertStringContainsString('"propertyArea":"1800.00 sqft"', $content);
        $this->assertStringContainsString('"agentName":"'.$agent->name.'"', $content);
        $this->assertStringContainsString('"agentEmail":"'.$agent->email.'"', $content);
        $this->assertStringContainsString('"agentPhone":"555-0199"', $content);
        $this->assertStringContainsString('**Property Details**', $content);
        $this->assertStringContainsString('**Your Property Agent\'s Contact Information**', $content);
        $this->assertStringContainsString('555-0134', $content);
        $this->assertStringContainsString('I would like to schedule a property viewing.', $content);
        $this->assertStringContainsString('id="inquiry-customer-reply-modal"', $content);
        $this->assertStringContainsString('id="drawer-reply-to-customer-btn"', $content);
        $this->assertStringNotContainsString('id="drawer-message-form"', $content);
        $this->assertStringNotContainsString('id="drawer-message-input"', $content);
        $this->assertStringContainsString(route('properties.show', ['id' => $property->id]), $content);
        $this->assertStringContainsString(route('properties.image', $property->id), $content);
        $this->assertStringNotContainsString($otherCustomer->name, $content);
        $this->assertStringNotContainsString($unassignedInquiry->propertyListing->property->title, $content);
        $this->assertStringNotContainsString('id="assign-modal-overlay"', $content);
        $this->assertStringNotContainsString('id="filter-agent"', $content);
        $this->assertStringNotContainsString('Unassigned Inquiries', $content);
        $this->assertStringNotContainsString('System Administrator', $content);
    }

    public function test_agent_reference_search_is_exact_and_keeps_agent_visibility_scope(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $otherCustomer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);
        $otherInquiry = $this->createInquiry($otherCustomer);

        foreach ([$inquiry, $otherInquiry] as $assignedInquiry) {
            InquiryAssignment::create([
                'inquiry_id' => $assignedInquiry->id,
                'agent_id' => $agent->id,
                'assigned_by' => $admin->id,
                'assigned_at' => now(),
                'unassigned_at' => null,
            ]);
        }

        $reference = 'INQ-'.$inquiry->created_at->format('Y').'-'.str_pad((string) $inquiry->id, 3, '0', STR_PAD_LEFT);
        $this->actingAs($agent)
            ->get(route('role.inquiries.index', [
                'roleSlug' => 'agent',
                'search' => $reference,
            ]))
            ->assertOk()
            ->assertSee($customer->name)
            ->assertDontSee($otherCustomer->name);

        $nonCanonicalReference = 'INQ-'.$inquiry->created_at->format('Y').'-0'.str_pad((string) $inquiry->id, 3, '0', STR_PAD_LEFT);
        $this->actingAs($agent)
            ->get(route('role.inquiries.index', [
                'roleSlug' => 'agent',
                'search' => $nonCanonicalReference,
            ]))
            ->assertOk()
            ->assertDontSee($customer->name);
    }

    public function test_admin_inquiry_detail_renders_persisted_status_history_after_status_update(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $admin->update(['name' => 'Inquiry History Admin']);
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);

        $this->actingAs($admin)
            ->patch(route('role.inquiries.status.update', [
                'roleSlug' => 'admin',
                'id' => $inquiry->id,
            ]), [
                'status' => 'in_progress',
            ])
            ->assertRedirect();

        $history = InquiryStatusHistory::query()
            ->where('inquiry_id', $inquiry->id)
            ->latest('created_at')
            ->firstOrFail();

        $response = $this->actingAs($admin)
            ->get(route('role.inquiries.show', [
                'roleSlug' => 'admin',
                'id' => $inquiry->id,
            ]))
            ->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('inquiry-status-history-data', $content);
        $this->assertStringContainsString('"previousStatus":"New"', $content);
        $this->assertStringContainsString('"newStatus":"In Progress"', $content);
        $this->assertStringContainsString('"actor":"Inquiry History Admin"', $content);
        $this->assertStringContainsString(
            '"timestamp":"' . $history->created_at->format('M j, Y g:i A') . '"',
            $content
        );
    }

    public function test_agent_inquiry_detail_renders_persisted_status_history(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $agent->update(['name' => 'Assigned History Agent']);
        $inquiry = $this->createInquiry($customer);

        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        $this->actingAs($agent)
            ->patch(route('role.inquiries.status.update', [
                'roleSlug' => 'agent',
                'id' => $inquiry->id,
            ]), [
                'status' => 'in_progress',
                'reason' => 'Reviewed the customer request.',
            ])
            ->assertRedirect();

        $history = InquiryStatusHistory::query()
            ->where('inquiry_id', $inquiry->id)
            ->latest('created_at')
            ->firstOrFail();

        $content = $this->actingAs($agent)
            ->get(route('role.inquiries.show', [
                'roleSlug' => 'agent',
                'id' => $inquiry->id,
            ]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('"previousStatus":"New"', $content);
        $this->assertStringContainsString('"newStatus":"In Progress"', $content);
        $this->assertStringContainsString('"actor":"Assigned History Agent"', $content);
        $this->assertStringContainsString('"reason":"Reviewed the customer request."', $content);
        $this->assertStringContainsString(
            '"timestamp":"' . $history->created_at->format('M j, Y g:i A') . '"',
            $content
        );
        $this->assertStringNotContainsString('2026-12-08 11:57', $content);
        $this->assertStringNotContainsString('System Administrator', $content);
    }

    public function test_individual_inquiry_view_respects_admin_agent_and_customer_scopes(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $assignedAgent = $this->createUserWithRole('Agent');
        $unassignedAgent = $this->createUserWithRole('Agent');
        $owner = $this->createUserWithRole(CustomerRole::NAME);
        $otherCustomer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($owner);

        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $assignedAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('role.inquiries.show', ['roleSlug' => 'admin', 'id' => $inquiry->id]))
            ->assertOk();

        $this->actingAs($assignedAgent)
            ->get(route('role.inquiries.show', ['roleSlug' => 'agent', 'id' => $inquiry->id]))
            ->assertOk();

        $this->actingAs($unassignedAgent)
            ->get(route('role.inquiries.show', ['roleSlug' => 'agent', 'id' => $inquiry->id]))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('role.inquiries.show', ['roleSlug' => 'customer', 'id' => $inquiry->id]))
            ->assertRedirect(route('role.inquiries.index', ['roleSlug' => 'customer']));

        $this->actingAs($otherCustomer)
            ->get(route('role.inquiries.show', ['roleSlug' => 'customer', 'id' => $inquiry->id]))
            ->assertNotFound();
    }

    public function test_admin_can_assign_reassign_and_unassign_agents_preserving_history(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $firstAgent = $this->createUserWithRole('Agent');
        $secondAgent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);

        $this->actingAs($admin)
            ->post(route('role.inquiries.assign', ['roleSlug' => 'admin', 'id' => $inquiry->id]), [
                'agent_id' => $firstAgent->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('inquiry_assignments', [
            'inquiry_id' => $inquiry->id,
            'agent_id' => $firstAgent->id,
            'assigned_by' => $admin->id,
            'unassigned_at' => null,
        ]);

        $this->actingAs($admin)
            ->post(route('role.inquiries.assign', ['roleSlug' => 'admin', 'id' => $inquiry->id]), [
                'agent_id' => $secondAgent->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('inquiry_assignments', 2);
        $this->assertDatabaseHas('inquiry_assignments', [
            'inquiry_id' => $inquiry->id,
            'agent_id' => $firstAgent->id,
            'assigned_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('inquiry_assignments', [
            'inquiry_id' => $inquiry->id,
            'agent_id' => $secondAgent->id,
            'assigned_by' => $admin->id,
            'unassigned_at' => null,
        ]);
        $this->assertSame('new', $inquiry->fresh()->status);

        $this->actingAs($admin)
            ->delete(route('role.inquiries.assign.destroy', ['roleSlug' => 'admin', 'id' => $inquiry->id]))
            ->assertRedirect();

        $this->assertFalse(
            InquiryAssignment::where('inquiry_id', $inquiry->id)
                ->whereNull('unassigned_at')
                ->exists()
        );
        $this->assertSame('new', $inquiry->fresh()->status);
    }

    public function test_only_users_with_agent_role_can_be_assigned(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);

        $this->actingAs($admin)
            ->post(route('role.inquiries.assign', ['roleSlug' => 'admin', 'id' => $inquiry->id]), [
                'agent_id' => $customer->id,
            ])
            ->assertSessionHasErrors('agent_id');

        $this->assertDatabaseMissing('inquiry_assignments', [
            'inquiry_id' => $inquiry->id,
        ]);
    }

    public function test_assignment_and_status_mutations_are_denied_to_non_admin_and_unassigned_agents(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);

        foreach ([
            ['post', route('role.inquiries.assign', ['roleSlug' => 'agent', 'id' => $inquiry->id]), ['agent_id' => $agent->id]],
            ['delete', route('role.inquiries.assign.destroy', ['roleSlug' => 'agent', 'id' => $inquiry->id]), []],
        ] as [$method, $url, $data]) {
            $response = $this->actingAs($agent)->{$method}($url, $data);
            $response->assertNotFound();
        }

        $this->actingAs($agent)
            ->patch(route('role.inquiries.status.update', ['roleSlug' => 'agent', 'id' => $inquiry->id]), [
                'status' => 'in_progress',
            ])
            ->assertNotFound();

        $this->actingAs($customer)
            ->patch(route('role.inquiries.status.update', ['roleSlug' => 'customer', 'id' => $inquiry->id]), [
                'status' => 'closed',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('inquiry_status_history', 0);
    }

    public function test_assigned_agent_and_admin_can_update_status_and_create_history(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);

        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        $this->actingAs($agent)
            ->patch(route('role.inquiries.status.update', ['roleSlug' => 'agent', 'id' => $inquiry->id]), [
                'status' => 'in_progress',
                'reason' => 'Started reviewing the inquiry.',
            ])
            ->assertRedirect();

        $this->assertSame('in_progress', $inquiry->fresh()->status);
        $this->assertDatabaseHas('inquiry_status_history', [
            'inquiry_id' => $inquiry->id,
            'changed_by' => $agent->id,
            'previous_status' => 'new',
            'new_status' => 'in_progress',
            'reason' => 'Started reviewing the inquiry.',
        ]);

        $this->actingAs($admin)
            ->withSession([
                'active_role_id' => $admin->roles()
                    ->where('roles.name', 'Admin')
                    ->value('roles.id'),
            ])
            ->patch(route('role.inquiries.status.update', ['roleSlug' => 'admin', 'id' => $inquiry->id]), [
                'status' => 'waiting_for_customer',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('inquiry_status_history', [
            'inquiry_id' => $inquiry->id,
            'changed_by' => $admin->id,
            'previous_status' => 'in_progress',
            'new_status' => 'waiting_for_customer',
        ]);
    }

    public function test_updating_to_existing_status_does_not_create_history(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);

        $this->actingAs($admin)
            ->patch(route('role.inquiries.status.update', ['roleSlug' => 'admin', 'id' => $inquiry->id]), [
                'status' => 'new',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('inquiry_status_history', 0);
    }

    public function test_admin_and_customer_can_send_messages_but_assigned_agents_cannot(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $owner = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($owner);

        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $admin->roles()->where('roles.name', 'Admin')->value('roles.id')])
            ->post(route('role.inquiries.messages.store', ['roleSlug' => 'admin', 'id' => $inquiry->id]), [
                'message' => 'Hello from the admin',
                'sender_id' => $agent->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('inquiry_messages', [
            'inquiry_id' => $inquiry->id,
            'sender_id' => $admin->id,
            'message' => 'Hello from the admin',
        ]);

        $this->actingAs($owner)
            ->withSession(['active_role_id' => $owner->roles()->where('roles.name', CustomerRole::NAME)->value('roles.id')])
            ->post(route('role.inquiries.messages.store', ['roleSlug' => 'customer', 'id' => $inquiry->id]), [
                'message' => 'Hello from the owner',
                'sender_id' => $admin->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('inquiry_messages', [
            'inquiry_id' => $inquiry->id,
            'sender_id' => $owner->id,
            'message' => 'Hello from the owner',
        ]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agent->roles()->where('roles.name', 'Agent')->value('roles.id')])
            ->post(route('role.inquiries.messages.store', ['roleSlug' => 'agent', 'id' => $inquiry->id]), [
                'message' => 'Hello from the agent',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('inquiry_messages', 2);
    }

    public function test_assigned_agent_emails_the_inquiry_customer_not_a_submitted_recipient(): void
    {
        Mail::fake();

        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $owner = $this->createUserWithRole(CustomerRole::NAME);
        $agentRole = $agent->roles()->where('roles.name', 'Agent')->firstOrFail();
        $inquiry = $this->createInquiry($owner);

        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        $subject = 'Re: Property availability';
        $message = "Dear {$owner->name},\n\n**Property Details**\n\nThank you for your interest in our property.\n\nBest regards,\n**Estate Luxe Team**";

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->post(route('role.inquiries.email-reply.store', [
                'roleSlug' => AdminDashboardAccess::slugFor($agentRole),
                'id' => $inquiry->id,
            ]), [
                'subject' => $subject,
                'message' => $message,
                'email' => 'attacker@example.com',
            ])
            ->assertRedirect()
            ->assertSessionHas('email_reply_sent', true);

        Mail::assertSent(InquiryCustomerReplyMail::class, function (InquiryCustomerReplyMail $mail) use ($owner, $subject, $message): bool {
            $html = $mail->render();

            return $mail->hasTo($owner->email)
                && $mail->replySubject === $subject
                && $mail->replyMessage === $message
                && str_contains($html, '<strong>Property Details</strong>')
                && str_contains($html, 'ESTATE')
                && str_contains($html, 'LUXE')
                && str_contains($html, e("Dear {$owner->name},"))
                && str_contains($html, e('Thank you for your interest in our property.'));
        });

        $this->assertDatabaseCount('inquiry_messages', 0);
        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'status' => 'contacted',
        ]);
        $this->assertDatabaseHas('inquiry_status_history', [
            'inquiry_id' => $inquiry->id,
            'previous_status' => 'new',
            'new_status' => 'contacted',
            'reason' => 'Agent emailed the customer.',
        ]);
    }

    public function test_unassigned_agent_cannot_email_an_inquiry_customer(): void
    {
        Mail::fake();

        $owner = $this->createUserWithRole(CustomerRole::NAME);
        $agent = $this->createUserWithRole('Agent');
        $inquiry = $this->createInquiry($owner);

        $this->actingAs($agent)
            ->post(route('role.inquiries.email-reply.store', [
                'roleSlug' => 'agent',
                'id' => $inquiry->id,
            ]), [
                'subject' => 'Re: Your inquiry',
                'message' => 'A reply',
            ])
            ->assertNotFound();

        Mail::assertNothingSent();
    }

    public function test_customer_cannot_send_message_through_admin_inquiry_route(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);

        $this->actingAs($customer)
            ->post(route('role.inquiries.messages.store', [
                'roleSlug' => 'admin',
                'id' => $inquiry->id,
            ]), [
                'message' => 'Message through the Admin route',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('inquiry_messages', 0);
    }

    public function test_unassigned_agents_and_other_customers_cannot_send_messages(): void
    {
        $owner = $this->createUserWithRole(CustomerRole::NAME);
        $other = $this->createUserWithRole(CustomerRole::NAME);
        $agent = $this->createUserWithRole('Agent');
        $inquiry = $this->createInquiry($owner);

        $this->actingAs($other)
            ->post(route('role.inquiries.messages.store', ['roleSlug' => 'customer', 'id' => $inquiry->id]), [
                'message' => 'Not authorized',
            ])
            ->assertNotFound();

        $this->actingAs($agent)
            ->post(route('role.inquiries.messages.store', ['roleSlug' => 'agent', 'id' => $inquiry->id]), [
                'message' => 'Not authorized',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('inquiry_messages', 0);
    }

    public function test_empty_messages_are_rejected(): void
    {
        $owner = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($owner);

        $this->actingAs($owner)
            ->post(route('role.inquiries.messages.store', ['roleSlug' => 'customer', 'id' => $inquiry->id]), [
                'message' => '   ',
            ])
            ->assertSessionHasErrors('message');

        $this->assertDatabaseCount('inquiry_messages', 0);
    }

    public function test_inquiry_queries_are_scoped_by_role(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $otherAgent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $otherCustomer = $this->createUserWithRole(CustomerRole::NAME);

        $customerInquiry = $this->createInquiry($customer, ['subject' => 'Customer inquiry']);
        $otherInquiry = $this->createInquiry($otherCustomer, ['subject' => 'Other customer inquiry']);

        InquiryAssignment::create([
            'inquiry_id' => $customerInquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        $repository = app(InquiryRepository::class);

        $this->actingAs($admin);
        $sessionRole = $admin->roles()->first();
        session(['active_role_id' => $sessionRole->id]);
        $this->assertCount(2, $repository->getPaginatedInquiriesByRole('Admin')->getCollection());

        $this->actingAs($agent);
        $sessionRole = $agent->roles()->first();
        session(['active_role_id' => $sessionRole->id]);
        $agentInquiries = $repository->getPaginatedInquiriesByRole('Agent')->getCollection();
        $this->assertCount(1, $agentInquiries);
        $this->assertSame($customerInquiry->id, $agentInquiries->first()->id);

        $this->actingAs($customer);
        $sessionRole = $customer->roles()->first();
        session(['active_role_id' => $sessionRole->id]);
        $customerInquiries = $repository->getPaginatedInquiriesByRole('Customer')->getCollection();
        $this->assertCount(1, $customerInquiries);
        $this->assertSame($customerInquiry->id, $customerInquiries->first()->id);

        $this->actingAs($otherAgent);
        $sessionRole = $otherAgent->roles()->first();
        session(['active_role_id' => $sessionRole->id]);
        $this->assertCount(0, $repository->getPaginatedInquiriesByRole('Agent')->getCollection());
    }

    private function assertPolicyAllows(User $user, string $ability, Inquiry|string $subject): void
    {
        $this->assertTrue(Gate::forUser($user)->allows($ability, $subject));
    }

    private function assertPolicyDenies(User $user, string $ability, Inquiry|string $subject): void
    {
        $this->assertFalse(Gate::forUser($user)->allows($ability, $subject));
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

    private function createInquiry(User $customer, array $overrides = []): Inquiry
    {
        $suffix = Str::lower(Str::random(8));

        $category = PropertyCategory::create([
            'name' => 'Residence '.$suffix,
            'slug' => 'residence-'.$suffix,
            'is_active' => true,
        ]);

        $owner = PropertyOwner::create([
            'name' => 'Owner '.$suffix,
        ]);

        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => User::factory()->create()->id,
            'property_code' => 'INQ-'.Str::upper($suffix),
            'title' => 'Inquiry Residence '.$suffix,
            'slug' => 'inquiry-residence-'.$suffix,
            'description' => 'An inquiry test residence.',
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'garage_spaces' => 1,
            'address_id' => $this->createAddress()->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);

        $listing = PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        return Inquiry::create(array_merge([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Inquiry '.$suffix,
            'status' => 'new',
            'source' => 'test',
        ], $overrides));
    }

    private function createAddress(): Address
    {
        $suffix = Str::lower(Str::random(8));

        $country = Country::create(['name' => 'Country '.$suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Ward '.$suffix,
        ]);

        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'No. 12, Inquiry Avenue, '.Str::headline($suffix),
        ]);
    }
}
