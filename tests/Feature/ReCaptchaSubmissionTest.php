<?php

namespace Tests\Feature;

use App\Support\ReCaptcha;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReCaptchaSubmissionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'services.recaptcha.site_key' => 'test-site-key',
            'services.recaptcha.secret_key' => 'test-secret-key',
        ]);
    }

    public function test_valid_submission_token_is_verified(): void
    {
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'customer_inquiry',
                'challenge_ts' => now()->subSeconds(10)->toIso8601String(),
            ]),
        ]);

        $this->assertTrue(ReCaptcha::verifySubmission('valid-token', 'customer_inquiry'));
    }

    public function test_missing_token_is_rejected(): void
    {
        Http::preventStrayRequests();

        $this->assertFalse(ReCaptcha::verifySubmission(null, 'customer_inquiry'));
    }

    public function test_invalid_token_is_rejected(): void
    {
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ]),
        ]);

        $this->assertFalse(ReCaptcha::verifySubmission('invalid-token', 'customer_inquiry'));
    }

    public function test_low_score_is_rejected(): void
    {
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.49,
                'action' => 'customer_inquiry',
                'challenge_ts' => now()->subSeconds(10)->toIso8601String(),
            ]),
        ]);

        $this->assertFalse(ReCaptcha::verifySubmission('low-score-token', 'customer_inquiry'));
    }

    public function test_wrong_action_is_rejected(): void
    {
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'login',
                'challenge_ts' => now()->subSeconds(10)->toIso8601String(),
            ]),
        ]);

        $this->assertFalse(ReCaptcha::verifySubmission('wrong-action-token', 'customer_inquiry'));
    }

    public function test_expired_token_is_rejected(): void
    {
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'customer_inquiry',
                'challenge_ts' => now()->subMinutes(3)->toIso8601String(),
            ]),
        ]);

        $this->assertFalse(ReCaptcha::verifySubmission('expired-token', 'customer_inquiry'));
    }

    public function test_replayed_token_is_rejected(): void
    {
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'customer_appointment',
                'challenge_ts' => now()->subSeconds(10)->toIso8601String(),
            ]),
        ]);

        $this->assertTrue(ReCaptcha::verifySubmission('replayed-token', 'customer_appointment'));
        $this->assertFalse(ReCaptcha::verifySubmission('replayed-token', 'customer_appointment'));
    }

    public function test_google_verification_network_failure_is_rejected(): void
    {
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([], 500),
        ]);

        $this->assertFalse(ReCaptcha::verifySubmission('network-failure-token', 'customer_inquiry'));
    }

    public function test_missing_captcha_configuration_fails_closed(): void
    {
        config([
            'services.recaptcha.site_key' => null,
            'services.recaptcha.secret_key' => null,
        ]);

        Http::preventStrayRequests();

        $this->assertFalse(ReCaptcha::verifySubmission('valid-shaped-token', 'customer_inquiry'));
    }

    public function test_existing_login_verification_behavior_is_preserved_when_config_is_disabled(): void
    {
        config([
            'services.recaptcha.site_key' => null,
            'services.recaptcha.secret_key' => null,
        ]);

        Http::preventStrayRequests();

        $this->assertTrue(ReCaptcha::verify(null, 'login'));
    }
}
