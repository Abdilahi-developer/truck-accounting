<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DocumentExpiring extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Document $document, public int $days) {}

    public function build(): self
    {
        $subject = $this->days === 0
            ? "EXPIRED: {$this->document->type->label()}"
            : "Expiring in {$this->days}d: {$this->document->type->label()}";

        return $this->subject($subject)->view('emails.document-expiring', [
            'doc' => $this->document,
            'days' => $this->days,
        ]);
    }
}
