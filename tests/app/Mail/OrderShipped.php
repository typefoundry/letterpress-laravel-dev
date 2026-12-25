<?php

namespace Typefoundry\LetterpressLaravelDev\Tests\app\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class OrderShipped extends Mailable
{
    public function __construct(
        public string $customer,
        public string $number = '1',
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Order '.$this->number.' of '.$this->customer);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.orders.shipped');
    }

    /**
     * @return array<string, mixed>
     */
    public static function previewProps(): array
    {
        return ['customer' => 'Ann'];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function previewScenarios(): array
    {
        return ['Long name' => ['customer' => 'Bartholomew']];
    }
}
