<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class GoogleOAuthRedirectTest extends TestCase
{
    public function test_google_oauth_uses_the_configured_callback_url(): void
    {
        $redirectUrl = 'https://estate.example.com/auth/google/callback';

        config([
            'services.google.client_id' => 'test-google-client-id',
            'services.google.client_secret' => 'test-google-client-secret',
            'services.google.redirect' => $redirectUrl,
        ]);

        $response = $this->get(route('google'));

        $response->assertRedirect();

        $authorizationParameters = $this->authorizationParameters($response->headers->get('Location'));

        $this->assertSame($redirectUrl, $authorizationParameters['redirect_uri'] ?? null);
    }

    public function test_google_oauth_falls_back_to_the_named_callback_url(): void
    {
        config([
            'services.google.client_id' => 'test-google-client-id',
            'services.google.client_secret' => 'test-google-client-secret',
            'services.google.redirect' => null,
        ]);

        $response = $this->get(route('google'));

        $response->assertRedirect();

        $authorizationParameters = $this->authorizationParameters($response->headers->get('Location'));

        $this->assertSame(route('google.callback'), $authorizationParameters['redirect_uri'] ?? null);
    }

    private function authorizationParameters(?string $location): array
    {
        $parameters = [];
        parse_str((string) parse_url($location, PHP_URL_QUERY), $parameters);

        return $parameters;
    }
}
