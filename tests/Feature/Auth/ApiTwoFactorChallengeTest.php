<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;
use Laravel\Passport\PersonalAccessTokenFactory;
use Laravel\Passport\PersonalAccessTokenResult;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class ApiTwoFactorChallengeTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_two_factor_login_issues_a_token_only_after_challenge_verification(): void
    {
        $user = $this->twoFactorUser();
        $tokenFactory = $this->mockTokenFactory();
        $this->mockGoogle2fa(true);

        $challenge = $this->createChallenge($user);
        $tokenFactory->shouldNotHaveReceived('make');

        $this->postJson('/api/v1/two-factor/verify', [
            'challenge_id' => $challenge,
            'code' => '123456',
        ])
            ->assertOk()
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.token', 'issued-test-token');
    }

    public function test_api_two_factor_login_accepts_a_recovery_code(): void
    {
        $user = $this->twoFactorUser();
        $user->forceFill([
            'two_factor_recovery_codes' => [Hash::make('ABCD123456')],
        ])->save();
        $this->mockTokenFactory();
        $this->mockGoogle2fa(shouldVerify: null);
        $challenge = $this->createChallenge($user);

        $this->postJson('/api/v1/two-factor/verify', [
            'challenge_id' => $challenge,
            'code' => 'ABCD123456',
        ])
            ->assertOk()
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.token', 'issued-test-token');

        $this->assertSame([], $user->fresh()->two_factor_recovery_codes);
    }

    public function test_api_two_factor_recovery_code_cannot_be_reused(): void
    {
        $user = $this->twoFactorUser();
        $user->forceFill([
            'two_factor_recovery_codes' => [Hash::make('ABCD123456')],
        ])->save();
        $this->mockTokenFactory();
        $this->mockGoogle2fa(shouldVerify: null);
        $challenge = $this->createChallenge($user);
        $nextChallenge = $this->createChallenge($user);

        $this->postJson('/api/v1/two-factor/verify', [
            'challenge_id' => $challenge,
            'code' => 'ABCD123456',
        ])
            ->assertOk()
            ->assertJsonPath('data.token', 'issued-test-token');

        $this->postJson('/api/v1/two-factor/verify', [
            'challenge_id' => $nextChallenge,
            'code' => 'ABCD123456',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Invalid verification code.');

        $this->assertSame([], $user->fresh()->two_factor_recovery_codes);
    }

    public function test_public_api_two_factor_verification_is_throttled_after_six_requests_per_minute(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.123']);
        $payload = [
            'challenge_id' => str_repeat('a', 64),
            'code' => '123456',
        ];

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postJson('/api/v1/two-factor/verify', $payload)
                ->assertUnauthorized();
        }

        $this->postJson('/api/v1/two-factor/verify', $payload)
            ->assertTooManyRequests();
    }

    public function test_invalid_api_two_factor_challenge_is_rejected(): void
    {
        $this->mockTokenFactory(shouldIssue: false);
        $this->mockGoogle2fa(shouldVerify: null);

        $this->postJson('/api/v1/two-factor/verify', [
            'challenge_id' => str_repeat('a', 64),
            'code' => '123456',
        ])->assertUnauthorized();
    }

    public function test_expired_api_two_factor_challenge_is_rejected(): void
    {
        $user = $this->twoFactorUser();
        $this->mockTokenFactory(shouldIssue: false);
        $this->mockGoogle2fa(shouldVerify: null);
        $challenge = $this->createChallenge($user);

        $this->travel(6)->minutes();

        $this->postJson('/api/v1/two-factor/verify', [
            'challenge_id' => $challenge,
            'code' => '123456',
        ])->assertUnauthorized();
    }

    public function test_api_two_factor_challenge_cannot_be_reused(): void
    {
        $user = $this->twoFactorUser();
        $this->mockTokenFactory();
        $this->mockGoogle2fa(true);
        $challenge = $this->createChallenge($user);

        $payload = ['challenge_id' => $challenge, 'code' => '123456'];

        $this->postJson('/api/v1/two-factor/verify', $payload)
            ->assertOk()
            ->assertJsonPath('data.token', 'issued-test-token');

        $this->postJson('/api/v1/two-factor/verify', $payload)
            ->assertUnauthorized();
    }

    public function test_api_two_factor_verification_is_rejected_while_the_challenge_lock_is_held(): void
    {
        $user = $this->twoFactorUser();
        $this->mockTokenFactory(shouldIssue: false);
        $this->mockGoogle2fa(shouldVerify: null);
        $challenge = $this->createChallenge($user);
        $challengeKey = 'api:two-factor:challenge:'.hash('sha256', $challenge);
        $lock = Cache::lock("{$challengeKey}:lock", 300);
        $this->assertTrue($lock->get());

        try {
            $this->postJson('/api/v1/two-factor/verify', [
                'challenge_id' => $challenge,
                'code' => '123456',
            ])->assertTooManyRequests();
        } finally {
            $lock->release();
        }
    }

    public function test_incorrect_api_two_factor_code_is_rejected_without_issuing_a_token(): void
    {
        $user = $this->twoFactorUser();
        $this->mockTokenFactory(shouldIssue: false);
        $this->mockGoogle2fa(false, 1);
        $challenge = $this->createChallenge($user);

        $this->postJson('/api/v1/two-factor/verify', [
            'challenge_id' => $challenge,
            'code' => '123456',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Invalid verification code.');
    }

    public function test_api_two_factor_challenge_is_consumed_after_too_many_code_attempts(): void
    {
        $user = $this->twoFactorUser();
        $this->mockTokenFactory(shouldIssue: false);
        $this->mockGoogle2fa(false, 5);
        $challenge = $this->createChallenge($user);

        for ($attempt = 1; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/two-factor/verify', [
                'challenge_id' => $challenge,
                'code' => '123456',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/two-factor/verify', [
            'challenge_id' => $challenge,
            'code' => '123456',
        ])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Too many verification attempts. Please try again.');

        $this->postJson('/api/v1/two-factor/verify', [
            'challenge_id' => $challenge,
            'code' => '123456',
        ])->assertUnauthorized();
    }

    public function test_inactive_account_cannot_complete_an_existing_api_two_factor_challenge(): void
    {
        $user = $this->twoFactorUser();
        $this->mockTokenFactory(shouldIssue: false);
        $this->mockGoogle2fa(shouldVerify: null);
        $challenge = $this->createChallenge($user);
        $user->forceFill(['is_active' => false])->save();

        $this->postJson('/api/v1/two-factor/verify', [
            'challenge_id' => $challenge,
            'code' => '123456',
        ])->assertUnauthorized();
    }

    public function test_api_login_without_two_factor_keeps_the_existing_auth_resource(): void
    {
        $this->assertFalse(Schema::hasTable('client_profiles'));
        $this->assertFalse(Schema::hasTable('organizations'));

        $user = User::factory()->create();
        $this->mockTokenFactory();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.token', 'issued-test-token')
            ->assertJsonMissingPath('challenge_id');
    }

    private function createChallenge(User $user): string
    {
        $this->assertFalse(Schema::hasTable('client_profiles'));
        $this->assertFalse(Schema::hasTable('organizations'));

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', false)
            ->assertJsonPath('two_factor', true)
            ->assertJsonPath('message', '2FA required')
            ->assertJsonMissingPath('token');

        $challengeId = $response->json('challenge_id');
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $challengeId);
        $this->assertTrue(Cache::has('api:two-factor:challenge:'.hash('sha256', $challengeId)));
        $this->assertFalse(Cache::has('api:two-factor:challenge:'.$challengeId));

        return $challengeId;
    }

    private function mockTokenFactory(bool $shouldIssue = true): MockInterface
    {
        $factory = Mockery::mock(PersonalAccessTokenFactory::class);

        if ($shouldIssue) {
            $factory->shouldReceive('make')
                ->once()
                ->andReturn(new PersonalAccessTokenResult(
                    'issued-test-token',
                    Passport::token()
                ));
        } else {
            $factory->shouldNotReceive('make');
        }

        $this->app->instance(PersonalAccessTokenFactory::class, $factory);

        return $factory;
    }

    private function mockGoogle2fa(?bool $shouldVerify, int $times = 1): void
    {
        $google2fa = Mockery::mock();

        if ($shouldVerify === null) {
            $google2fa->shouldNotReceive('verifyKey');
        } elseif ($shouldVerify) {
            $google2fa->shouldReceive('verifyKey')
                ->times($times)
                ->with('test-secret', '123456')
                ->andReturnTrue();
        } else {
            $google2fa->shouldReceive('verifyKey')
                ->times($times)
                ->with('test-secret', '123456')
                ->andReturnFalse();
        }

        $this->app->instance('pragmarx.google2fa', $google2fa);
    }

    private function twoFactorUser(): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_secret' => 'test-secret',
        ])->save();

        return $user;
    }
}
