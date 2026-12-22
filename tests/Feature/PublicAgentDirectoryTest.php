<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicAgentDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_directory_uses_its_luxury_footer(): void
    {
        $this->get(route('agents.index'))
            ->assertOk()
            ->assertSee('estate-network-footer', false)
            ->assertSee('ESTATE LUXE NETWORK • Premium Realty')
            ->assertSee('Authorized Member Network • Secure access')
            ->assertSee('PRIVACY POLICY')
            ->assertSee('TERMS OF SERVICE')
            ->assertSee('Back to Top')
            ->assertSee('aria-label="LinkedIn"', false)
            ->assertSee('aria-label="Instagram"', false)
            ->assertSee('aria-label="Contact ESTATE LUXE"', false)
            ->assertDontSee('User management and role-based access control.');
    }

    public function test_agent_directory_displays_profile_image_and_falls_back_to_initials(): void
    {
        Storage::fake('private');

        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agentWithImage = User::factory()->create([
            'name' => 'Ava Agent',
            'is_active' => true,
        ]);
        $agentWithImage->assignRole($agentRole);

        $imagePath = 'uploads/agent-profile.jpg';
        $imageContents = 'agent profile image';
        Storage::disk('private')->put($imagePath, $imageContents);
        $image = $agentWithImage->media()->create([
            'disk' => 'private',
            'file_path' => $imagePath,
            'original_name' => 'agent-profile.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => strlen($imageContents),
        ]);
        $imageUrl = route('public.agents.images.show', [
            'agent' => $agentWithImage->id,
            'media' => $image->id,
        ]);

        $agentWithoutImage = User::factory()->create([
            'name' => 'No Photo Agent',
            'is_active' => true,
        ]);
        $agentWithoutImage->assignRole($agentRole);

        $this->get(route('agents.index'))
            ->assertOk()
            ->assertSee($imageUrl, false)
            ->assertSee('NP', false);

        $this->get(route('agents.show', ['agent' => $agentWithImage->id]))
            ->assertOk()
            ->assertSee($imageUrl, false)
            ->assertSee('estate-network-footer', false)
            ->assertSee('Authorized Member Network • Secure access');

        $this->get(route('public.agents.images.show', [
            'agent' => $agentWithImage->id,
            'media' => $image->id,
        ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertStreamedContent('agent profile image');
    }

    public function test_public_agent_image_endpoint_does_not_serve_a_non_agent_profile(): void
    {
        Storage::fake('private');

        $user = User::factory()->create(['is_active' => true]);
        $imagePath = 'uploads/user-profile.jpg';
        Storage::disk('private')->put($imagePath, 'private profile image');
        $image = $user->media()->create([
            'disk' => 'private',
            'file_path' => $imagePath,
            'original_name' => 'user-profile.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => strlen('private profile image'),
        ]);

        $this->get(route('public.agents.images.show', [
            'agent' => $user->id,
            'media' => $image->id,
        ]))->assertNotFound();
    }

    public function test_agent_email_and_masked_phone_are_only_shown_to_customers(): void
    {
        $agentRole = Role::create(['name' => 'Agent', 'guard_name' => 'web']);
        $agent = User::factory()->create([
            'email' => 'ava.agent@example.com',
            'phone' => '+95 9 1234 5678',
            'is_active' => true,
        ]);
        $agent->assignRole($agentRole);

        $customerRole = Role::create(['name' => 'Customer', 'guard_name' => 'web']);
        $customer = User::factory()->create(['is_active' => true]);
        $customer->assignRole($customerRole);

        $this->get(route('agents.index'))
            ->assertOk()
            ->assertDontSee($agent->email, false)
            ->assertDontSee('5678', false);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->id])
            ->get(route('agents.index'))
            ->assertOk()
            ->assertSee($agent->email, false)
            ->assertSee('+95 9 1234 ****', false)
            ->assertDontSee('5678', false);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->id])
            ->get(route('agents.show', ['agent' => $agent->id]))
            ->assertOk()
            ->assertSee('+95 9 1234 ****', false);
    }
}
