<?php

namespace Typefoundry\LetterpressLaravelDev\Tests\app\Mail;

use Typefoundry\Letterpress\Email\AsEmail;
use Typefoundry\Letterpress\Email\EmailPreviewInterface;

#[AsEmail(template: 'emails.welcome')]
final readonly class Welcome implements EmailPreviewInterface
{
    public function __construct(
        public string $name,
    ) {
    }

    public function getSubject(): string
    {
        return __('Hi, :name', ['name' => $this->name]);
    }

    public static function previewProps(): array
    {
        return ['name' => 'Bob'];
    }
}
