<?php

namespace App\Mail;

use App\Models\PurchaseOrder;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** PO ke supplier dengan lampiran PDF (dirender controller lewat view purchase-orders.pdf). */
class PurchaseOrderMail extends Mailable
{
    public function __construct(public PurchaseOrder $po, private string $pdf) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Purchase Order {$this->po->number}");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.purchase-order');
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->pdf, str_replace('/', '-', $this->po->number).'.pdf')->withMime('application/pdf')];
    }
}
