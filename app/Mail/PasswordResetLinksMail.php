<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetLinksMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{company_id: int, company_name: string, login_code: string, reset_url: string, holder_name?: string}>  $accounts
     */
    public function __construct(
        public string $holderName,
        public array $accounts,
    ) {
        $this->locale(app()->getLocale());
    }

    public function envelope(): Envelope
    {
        $subject = count($this->accounts) > 1
            ? __('main.company_portal.reset_subject_many')
            : __('main.company_portal.reset_subject_one', [
                'company' => (string) ($this->accounts[0]['company_name'] ?? ''),
            ]);

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.account-recovery',
            with: [
                'mode' => 'password',
            ],
        );
    }
}
