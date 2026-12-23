<?php

namespace Tests\Feature;

use App\Models\AgencySetting;
use App\Models\ConsultationRequest;
use App\Services\AgencySettingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ConsultationRequestSubmissionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'array']);
    }

    public function test_consultation_request_is_saved_and_emailed_to_the_configured_agency(): void
    {
        $this->mock(AgencySettingService::class, function ($mock): void {
            $mock->shouldReceive('applyConfiguredTimezone')->zeroOrMoreTimes();
            $mock->shouldReceive('get')
                ->zeroOrMoreTimes()
                ->andReturn(new AgencySetting(['email' => 'agency@example.test']));
        });

        $response = $this->postJson(route('consultation-requests.store'), [
            'name' => 'A Customer',
            'contact' => 'customer@example.test',
            'interest_type' => ConsultationRequest::INTEREST_BUY,
            'message' => 'Looking for a home.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Thank you. Your inquiry has been sent to the agency.');

        $consultationRequest = ConsultationRequest::query()->firstOrFail();
        $this->assertSame('A Customer', $consultationRequest->name);

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);

        $sentMessage = $messages->get(0)->getOriginalMessage();
        $this->assertSame('agency@example.test', $sentMessage->getTo()[0]->getAddress());
        $this->assertSame('customer@example.test', $sentMessage->getReplyTo()[0]->getAddress());
        $this->assertStringContainsString('A Customer', $sentMessage->getTextBody());
        $this->assertStringContainsString('Buying a property', $sentMessage->getTextBody());
        $this->assertStringContainsString('Looking for a home.', $sentMessage->getTextBody());
    }

    public function test_consultation_request_without_interest_is_saved_as_a_general_inquiry(): void
    {
        $this->mock(AgencySettingService::class, function ($mock): void {
            $mock->shouldReceive('applyConfiguredTimezone')->zeroOrMoreTimes();
            $mock->shouldReceive('resolveAgencyName')->zeroOrMoreTimes()->andReturn('ESTATE LUXE');
            $mock->shouldReceive('get')
                ->zeroOrMoreTimes()
                ->andReturn(new AgencySetting(['email' => 'agency@example.test']));
        });

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('I am interested in')
            ->assertDontSee('contactInterest', false);

        $this->postJson(route('consultation-requests.store'), [
            'name' => 'A Customer',
            'contact' => 'customer@example.test',
            'message' => 'I have a general question.',
        ])->assertCreated();

        $consultationRequest = ConsultationRequest::query()->firstOrFail();
        $this->assertSame(ConsultationRequest::INTEREST_GENERAL, $consultationRequest->interest_type);

        $sentMessage = Mail::mailer('array')->getSymfonyTransport()->messages()->get(0)->getOriginalMessage();
        $this->assertStringContainsString('General inquiry', $sentMessage->getTextBody());
        $this->assertStringContainsString('I have a general question.', $sentMessage->getTextBody());
    }

    public function test_consultation_request_is_not_reported_as_sent_without_an_agency_email(): void
    {
        $this->mock(AgencySettingService::class, function ($mock): void {
            $mock->shouldReceive('applyConfiguredTimezone')->zeroOrMoreTimes();
            $mock->shouldReceive('get')
                ->zeroOrMoreTimes()
                ->andReturn(new AgencySetting(['email' => null]));
        });

        $this->postJson(route('consultation-requests.store'), [
            'name' => 'A Customer',
            'contact' => '+1 555 123 4567',
            'interest_type' => ConsultationRequest::INTEREST_RENT,
            'message' => 'Looking to rent.',
        ])->assertServiceUnavailable();

        $this->assertDatabaseCount('consultation_requests', 0);
        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
    }
}
