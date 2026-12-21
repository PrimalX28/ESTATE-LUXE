<?php

namespace App\Mail;

use App\Models\ConsultationRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ConsultationRequestReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ConsultationRequest $consultationRequest,
        public string $interestLabel
    ) {}

    public function build(): self
    {
        $this->subject('New website inquiry');

        if (filter_var($this->consultationRequest->contact, FILTER_VALIDATE_EMAIL)) {
            $this->replyTo(
                $this->consultationRequest->contact,
                $this->consultationRequest->name
            );
        }

        return $this->view('emails.consultation-request', [
            'consultationRequest' => $this->consultationRequest,
            'interestLabel' => $this->interestLabel,
        ])->text('emails.consultation-request-text', [
            'consultationRequest' => $this->consultationRequest,
            'interestLabel' => $this->interestLabel,
        ]);
    }
}
