<?php

namespace Tests\Feature;

use App\Mail\VerificationCodeMail;
use App\Models\Address;
use App\Models\AgencySetting;
use App\Models\Country;
use App\Models\District;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class AgencyMailSenderTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mail.default' => 'array',
            'mail.from.address' => 'configured-sender@example.test',
            'mail.from.name' => 'Configured Mail Name',
        ]);
    }

    public function test_registration_otp_mailable_uses_agency_name_and_keeps_configured_sender_address(): void
    {
        $this->saveAgencySetting('Riverside Realty');

        Mail::to('recipient@example.test')->send(new VerificationCodeMail('123456'));

        $this->assertSender(0, 'Riverside Realty');
    }

    public function test_framework_verification_notification_uses_agency_name_and_keeps_configured_sender_address(): void
    {
        $this->saveAgencySetting('Riverside Realty');
        $user = User::factory()->create();

        $user->notify(new VerifyEmail());

        $this->assertSender(0, 'Riverside Realty');
    }

    public function test_missing_or_empty_agency_name_uses_configured_mail_from_name(): void
    {
        AgencySetting::query()->whereKey(1)->delete();
        Mail::to('missing@example.test')->send(new VerificationCodeMail('123456'));

        $this->saveAgencySetting('');
        Mail::to('empty@example.test')->send(new VerificationCodeMail('654321'));

        $this->assertSender(0, 'Configured Mail Name');
        $this->assertSender(1, 'Configured Mail Name');
    }

    private function assertSender(int $messageIndex, string $expectedName): void
    {
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $sentMessage = $messages->get($messageIndex);

        $this->assertNotNull($sentMessage);
        $fromAddresses = $sentMessage->getOriginalMessage()->getFrom();

        $this->assertCount(1, $fromAddresses);
        $this->assertSame('configured-sender@example.test', $fromAddresses[0]->getAddress());
        $this->assertSame($expectedName, $fromAddresses[0]->getName());
    }

    private function saveAgencySetting(string $agencyName): void
    {
        $address = $this->createAddress();

        AgencySetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'agency_name' => $agencyName,
                'email' => 'contact@example.test',
                'phone' => null,
                'address_id' => $address->id,
                'currency' => 'MMK',
                'timezone' => 'Asia/Yangon',
            ]
        );
    }

    private function createAddress(): Address
    {
        $suffix = Str::lower(Str::random(8));
        $country = Country::create(['name' => 'Country '.$suffix, 'iso_code' => null]);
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
            'address_line' => 'No. 12, Golden Avenue, '.$suffix,
        ]);
    }
}
