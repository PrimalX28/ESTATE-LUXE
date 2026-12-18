<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InquiryCustomerReplyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $replySubject,
        public string $replyMessage
    ) {}

    public function build(): self
    {
        return $this->subject($this->replySubject)
            ->view('emails.inquiry-customer-reply-html', [
                'replyMessage' => $this->replyMessage,
            ])
            ->text('emails.inquiry-customer-reply', [
                'replyMessage' => $this->replyMessage,
            ]);
    }
}
