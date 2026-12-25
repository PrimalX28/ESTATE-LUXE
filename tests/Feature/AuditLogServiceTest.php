<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\users;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class AuditLogServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_creation_logs_safe_creation_values(): void
    {
        $actor = User::factory()->create();
        $role = Role::create(['name' => 'Audit Customer', 'guard_name' => 'web']);
        $this->actingAs($actor);

        $user = app(users::class)->createForAdministration([
            'name' => 'Created Audit User',
            'email' => 'created-audit@example.test',
            'password' => 'plain-password',
            'roles_present' => '1',
            'roles' => [$role->id],
        ]);

        $audit = AuditLog::query()
            ->where('action', 'user.created')
            ->where('auditable_id', $user->id)
            ->firstOrFail();

        $this->assertSame('Created Audit User', $audit->new_values['name']);
        $this->assertSame('created-audit@example.test', $audit->new_values['email']);
        $this->assertSame('admin', $audit->new_values['account_source']);
        $this->assertSame(['Audit Customer'], $audit->new_values['roles']);
        $this->assertArrayNotHasKey('password', $audit->new_values);
        $this->assertStringNotContainsString('plain-password', json_encode($audit->new_values));
    }

    public function test_admin_user_update_and_no_op_behave_differently(): void
    {
        $actor = User::factory()->create();
        $role = Role::create(['name' => 'Audit Role', 'guard_name' => 'web']);
        $target = User::factory()->create([
            'name' => 'Before Audit Name',
            'email' => 'before-audit@example.test',
            'phone' => null,
        ]);
        $this->actingAs($actor);

        app(users::class)->updateForAdministration($target, [
            'name' => 'After Audit Name',
            'email' => 'after-audit@example.test',
            'phone' => '+95 912345678',
            'password' => null,
            'roles_present' => '1',
            'roles' => [$role->id],
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.updated',
            'auditable_type' => $target->getMorphClass(),
            'auditable_id' => $target->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.roles_changed',
            'auditable_type' => $target->getMorphClass(),
            'auditable_id' => $target->id,
        ]);

        $countBeforeNoOp = AuditLog::query()
            ->where('auditable_type', $target->getMorphClass())
            ->where('auditable_id', $target->id)
            ->count();

        app(users::class)->updateForAdministration($target->fresh(), [
            'name' => 'After Audit Name',
            'email' => 'after-audit@example.test',
            'phone' => '+95 912345678',
            'password' => null,
            'roles_present' => '1',
            'roles' => [$role->id],
        ]);

        $this->assertSame(
            $countBeforeNoOp,
            AuditLog::query()
                ->where('auditable_type', $target->getMorphClass())
                ->where('auditable_id', $target->id)
                ->count()
        );
    }

    public function test_status_change_is_logged_but_status_no_op_is_not(): void
    {
        $actor = User::factory()->create();
        $target = User::factory()->create(['is_active' => true]);

        app(users::class)->changeStatusForAdministration(
            $target,
            $actor,
            false,
            'Audit status test'
        );

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.status_changed',
            'auditable_type' => $target->getMorphClass(),
            'auditable_id' => $target->id,
            'user_id' => $actor->id,
        ]);

        $countBeforeNoOp = AuditLog::query()
            ->where('auditable_type', $target->getMorphClass())
            ->where('auditable_id', $target->id)
            ->count();

        app(users::class)->changeStatusForAdministration(
            $target->fresh(),
            $actor,
            false,
            'This should not create another audit'
        );

        $this->assertSame(
            $countBeforeNoOp,
            AuditLog::query()
                ->where('auditable_type', $target->getMorphClass())
                ->where('auditable_id', $target->id)
                ->count()
        );
    }

    public function test_profile_update_logs_changes_and_ignores_no_op(): void
    {
        $user = User::factory()->create([
            'name' => 'Profile Before',
            'email' => 'profile-before@example.test',
            'phone' => null,
        ]);
        $this->actingAs($user);

        $this->patch('/profile', [
            'name' => 'Profile After',
            'email' => 'profile-after@example.test',
            'phone' => '+95 911111111',
        ])->assertSessionHasNoErrors();

        $audit = AuditLog::query()
            ->where('action', 'user.profile_updated')
            ->where('auditable_id', $user->id)
            ->firstOrFail();

        $this->assertSame('Profile Before', $audit->old_values['name']);
        $this->assertSame('Profile After', $audit->new_values['name']);

        $countBeforeNoOp = AuditLog::query()
            ->where('action', 'user.profile_updated')
            ->where('auditable_id', $user->id)
            ->count();

        $this->patch('/profile', [
            'name' => 'Profile After',
            'email' => 'profile-after@example.test',
            'phone' => '+95 911111111',
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            $countBeforeNoOp,
            AuditLog::query()
                ->where('action', 'user.profile_updated')
                ->where('auditable_id', $user->id)
                ->count()
        );
    }

    public function test_it_records_audit_values_and_uses_the_authenticated_actor(): void
    {
        $actor = User::factory()->create();
        $auditable = User::factory()->create();
        $this->actingAs($actor);

        $auditLog = app(AuditLogService::class)->record(
            action: 'updated',
            auditable: $auditable,
            oldValues: ['name' => 'Before', 'email' => 'same@example.com'],
            newValues: ['name' => 'After', 'email' => 'same@example.com'],
            ipAddress: '203.0.113.10',
            userAgent: 'AuditLogServiceTest'
        );

        $this->assertSame($actor->getKey(), $auditLog->user_id);
        $this->assertSame('updated', $auditLog->action);
        $this->assertSame($auditable->getMorphClass(), $auditLog->auditable_type);
        $this->assertSame($auditable->getKey(), $auditLog->auditable_id);
        $this->assertSame(['name' => 'Before'], $auditLog->old_values);
        $this->assertSame(['name' => 'After'], $auditLog->new_values);
        $this->assertSame('203.0.113.10', $auditLog->ip_address);
        $this->assertSame('AuditLogServiceTest', $auditLog->user_agent);
        $this->assertTrue($auditLog->user->is($actor));
        $this->assertTrue($auditLog->auditable->is($auditable));
    }

    public function test_it_allows_audit_records_without_an_actor(): void
    {
        Auth::logout();
        $actor = User::factory()->create();
        $auditable = User::factory()->create();

        $auditLogWithActor = app(AuditLogService::class)->record(
            action: 'assigned',
            auditable: $auditable,
            actor: $actor
        );

        $auditLog = app(AuditLogService::class)->record(
            action: 'created',
            auditable: $auditable,
            newValues: ['name' => $auditable->name]
        );

        $this->assertSame($actor->getKey(), $auditLogWithActor->user_id);
        $this->assertNull($auditLog->user_id);
        $this->assertNull($auditLog->user);
        $this->assertNull($auditLog->old_values);
        $this->assertSame(['name' => $auditable->name], $auditLog->new_values);
    }

    public function test_it_recursively_redacts_sensitive_values(): void
    {
        $auditable = User::factory()->create();

        $auditLog = app(AuditLogService::class)->record(
            action: 'created',
            auditable: $auditable,
            newValues: [
                'password' => 'plain-password',
                'password_hash' => 'stored-hash',
                'api_key' => 'api-secret',
                'profile' => [
                    'access-token' => 'access-secret',
                    'nested' => [
                        'clientSecret' => 'client-secret',
                        'name' => 'Visible',
                    ],
                ],
            ]
        );

        $this->assertSame('[REDACTED]', $auditLog->new_values['password']);
        $this->assertSame('[REDACTED]', $auditLog->new_values['password_hash']);
        $this->assertSame('[REDACTED]', $auditLog->new_values['api_key']);
        $this->assertSame('[REDACTED]', $auditLog->new_values['profile']['access-token']);
        $this->assertSame('[REDACTED]', $auditLog->new_values['profile']['nested']['clientSecret']);
        $this->assertSame('Visible', $auditLog->new_values['profile']['nested']['name']);

        $serializedValues = json_encode($auditLog->new_values, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('plain-password', $serializedValues);
        $this->assertStringNotContainsString('stored-hash', $serializedValues);
        $this->assertStringNotContainsString('api-secret', $serializedValues);
        $this->assertStringNotContainsString('access-secret', $serializedValues);
        $this->assertStringNotContainsString('client-secret', $serializedValues);
    }

    public function test_audit_record_rolls_back_with_the_business_transaction(): void
    {
        $auditable = User::factory()->create();

        try {
            DB::transaction(function () use ($auditable): void {
                app(AuditLogService::class)->record(
                    action: 'updated',
                    auditable: $auditable,
                    oldValues: ['name' => 'Before'],
                    newValues: ['name' => 'After']
                );

                throw new RuntimeException('Rollback business transaction.');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Rollback business transaction.', $exception->getMessage());
        }

        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'updated',
            'auditable_type' => $auditable->getMorphClass(),
            'auditable_id' => $auditable->getKey(),
        ]);
    }

    public function test_it_persists_only_one_log_per_record_call(): void
    {
        $auditable = User::factory()->create();

        app(AuditLogService::class)->record(
            action: 'approved',
            auditable: $auditable,
            newValues: ['is_active' => true]
        );

        $this->assertSame(
            1,
            AuditLog::query()
                ->where('action', 'approved')
                ->where('auditable_type', $auditable->getMorphClass())
                ->where('auditable_id', $auditable->getKey())
                ->count()
        );
    }
}
