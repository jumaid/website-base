<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A transactional email rendered from an editable template (see `EmailTemplateService::render()`).
 * Rendered before queueing, so the copy and language are fixed at the moment the event happened.
 */
class TemplatedEmail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $templateKey,
        public string $renderedSubject,
        public string $renderedHtml,
        string $renderedLocale,
    ) {
        $this->locale($renderedLocale);
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->renderedSubject, tags: [$this->templateKey]);
    }

    public function content(): Content
    {
        return new Content(htmlString: $this->renderedHtml);
    }
}
