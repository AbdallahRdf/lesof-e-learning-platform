<?php

namespace App\Mail;

use App\Enums\PurchasableType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class PaymentFailedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $rejectionReason,
        public string $purchasableType,
        public string $purchasableTitle,
        public string $purchasableSlug,
        public string $amount,
        public string $currency,
    ) {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Action Required: Your payment for {$this->purchasableTitle} was unsuccessful",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $typeSegment = $this->purchasableType === PurchasableType::COURSE->value ? 'courses' : 'contests';

        $baseUrl = config('services.frontend.url');

        $targetUrl = "{$baseUrl}/{$typeSegment}/{$this->purchasableSlug}";

        return new Content(
            view: 'mail.payment-failed-mail',
            with: [
                'firstName' => $this->firstName,
                'lastName' => $this->lastName,
                'targetUrl' => $targetUrl,
                'readableType' => Str::ucfirst(Str::lower($this->purchasableType)),
                'amount' => $this->amount,
                'currency' => $this->currency,
                'rejectionReason' => $this->rejectionReason,
                'purchasableTitle' => $this->purchasableTitle,
                'purchasableSlug' => $this->purchasableSlug,
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
