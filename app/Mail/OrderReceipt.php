<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\StoreSetting;
use App\Services\InvoiceTaxCalculator;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderReceipt extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        $supportEmail = StoreSetting::current()->support_email;

        if ($supportEmail) {
            $this->replyTo($supportEmail);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Order confirmation #'.$this->order->id,
        );
    }

    public function content(): Content
    {
        $settings = StoreSetting::current();

        return new Content(
            view: 'emails.order-receipt',
            with: [
                'brandName' => config('brand.name'),
                'brandPhone' => $settings->display_phone,
                'brandEmail' => $settings->support_email,
                'gstin' => $settings->business_gstin,
                'invoiceFooterNote' => $settings->invoice_footer_note,
                'gstBreakdown' => app(InvoiceTaxCalculator::class)->forOrder($this->order),
            ],
        );
    }
}
