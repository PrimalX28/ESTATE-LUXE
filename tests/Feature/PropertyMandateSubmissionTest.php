<?php

namespace Tests\Feature;

use App\Models\AgencySetting;
use App\Services\AgencySettingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PropertyMandateSubmissionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'array']);
    }

    public function test_property_mandate_submission_is_emailed_to_the_configured_agency(): void
    {
        $this->mock(AgencySettingService::class, function ($mock): void {
            $mock->shouldReceive('applyConfiguredTimezone')->zeroOrMoreTimes();
            $mock->shouldReceive('get')
                ->zeroOrMoreTimes()
                ->andReturn(new AgencySetting(['email' => 'agency@example.test']));
        });

        $this->postJson(route('property-mandate-submissions.store'), [
            'location' => 'Yangon, Myanmar',
            'tenure' => 'sale',
            'architect' => 'Yangon-based architecture firm',
            'contact_email' => 'owner@example.test',
            'notes' => 'Stone exterior, 240 sqm, completed in 2024.',
        ])->assertCreated()
            ->assertJsonPath('message', 'Your property submission has been sent to the agency.');

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);

        $sentMessage = $messages->get(0)->getOriginalMessage();
        $this->assertSame('agency@example.test', $sentMessage->getTo()[0]->getAddress());
        $this->assertSame('owner@example.test', $sentMessage->getReplyTo()[0]->getAddress());
        $this->assertStringContainsString('Yangon, Myanmar', $sentMessage->getTextBody());
        $this->assertStringContainsString('Yangon-based architecture firm', $sentMessage->getTextBody());
        $this->assertStringContainsString('Stone exterior, 240 sqm, completed in 2024.', $sentMessage->getTextBody());
    }

    public function test_submission_rejects_invalid_fields(): void
    {
        $this->mock(AgencySettingService::class, function ($mock): void {
            $mock->shouldReceive('applyConfiguredTimezone')->zeroOrMoreTimes();
            $mock->shouldReceive('get')
                ->zeroOrMoreTimes()
                ->andReturn(new AgencySetting(['email' => 'agency@example.test']));
        });

        $this->postJson(route('property-mandate-submissions.store'), [
            'location' => '',
            'tenure' => 'unknown',
            'contact_email' => 'not-an-email',
            'notes' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['location', 'tenure', 'contact_email', 'notes']);

        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_submission_fails_when_the_agency_email_is_not_configured(): void
    {
        $this->mock(AgencySettingService::class, function ($mock): void {
            $mock->shouldReceive('applyConfiguredTimezone')->zeroOrMoreTimes();
            $mock->shouldReceive('get')
                ->zeroOrMoreTimes()
                ->andReturn(new AgencySetting(['email' => null]));
        });

        $this->postJson(route('property-mandate-submissions.store'), [
            'location' => 'Yangon, Myanmar',
            'tenure' => 'sale',
            'contact_email' => 'owner@example.test',
            'notes' => 'A residence for sale.',
        ])->assertServiceUnavailable();

        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_form_displays_submission_endpoint_and_existing_fields(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="listPropertyForm"', false)
            ->assertSee('action="'.route('property-mandate-submissions.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="location"', false)
            ->assertSee('placeholder="Yangon, Myanmar"', false)
            ->assertSee('name="tenure"', false)
            ->assertSee('name="contact_email"', false)
            ->assertSee('name="notes"', false);
    }
}
