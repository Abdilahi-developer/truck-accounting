<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class InvoiceEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice) {}

    public function build(): self
    {
        $mail = $this->subject('Invoice ' . $this->invoice->number . ' from ' . config('app.name'))
            ->view('emails.invoice-sent', ['invoice' => $this->invoice]);

        // Attach the invoice PDF
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('emails.invoice-pdf', ['invoice' => $this->invoice, 'company' => \App\Models\CompanySetting::current()]);
        $mail->attachData($pdf->output(), $this->invoice->number . '.pdf', ['mime' => 'application/pdf']);

        // Attach rate con, BOL, POD if present
        foreach ($this->invoice->loadRecord?->files ?? collect() as $file) {
            $disk = Storage::disk(config('filesystems.private_disk', 'local'));
            if ($disk->exists($file->file_path)) {
                $mail->attachData($disk->get($file->file_path), $file->name, ['mime' => $file->mime_type]);
            }
        }

        return $mail;
    }
}
