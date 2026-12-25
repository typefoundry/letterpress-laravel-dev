<?php

namespace Typefoundry\LetterpressLaravelDev\Tests\app\Mail;

use Illuminate\Mail\Mailable;

/**
 * With build(), and a view that is not an e-mail of Letterpress.
 */
final class Old extends Mailable
{
    public function build(): self
    {
        return $this->subject('Old one')->view('plain');
    }

    /**
     * @return array<string, mixed>
     */
    public static function previewProps(): array
    {
        return [];
    }
}
