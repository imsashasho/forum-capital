<?php

namespace App\Modules\Leads\Mail;

use App\Modules\Leads\Models\LeadSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeadSubmittedMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public LeadSubmission $submission
    ) {
    }

    public function envelope(): Envelope
    {
        $formLabel = $this->submission->form_name ?: 'site-form';

        return new Envelope(
            subject: "New lead #{$this->submission->id} ({$formLabel})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.lead',
        );
    }
}
