<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PropertyMandateSubmissionMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{location: string, tenure: string, architect?: string|null, contact_email: string, notes: string}  $submission
     */
    public function __construct(
        public array $submission,
        public string $tenureLabel
    ) {}

    public function build(): self
    {
        return $this->subject('New property mandate submission')
            ->replyTo($this->submission['contact_email'])
            ->view('emails.property-mandate-submission', [
                'submission' => $this->submission,
                'tenureLabel' => $this->tenureLabel,
            ])
            ->text('emails.property-mandate-submission-text', [
                'submission' => $this->submission,
                'tenureLabel' => $this->tenureLabel,
            ]);
    }
}
