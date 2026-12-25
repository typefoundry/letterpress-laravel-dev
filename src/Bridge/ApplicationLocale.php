<?php

namespace Typefoundry\LetterpressLaravelDev\Bridge;

use Illuminate\Contracts\Foundation\Application;
use Symfony\Contracts\Translation\LocaleAwareInterface;

/**
 * The language of the application for the switch of the preview.
 *
 * @internal
 */
final readonly class ApplicationLocale implements LocaleAwareInterface
{
    public function __construct(
        private Application $app,
    ) {
    }

    public function setLocale(string $locale): void
    {
        $this->app->setLocale($locale);
    }

    public function getLocale(): string
    {
        return $this->app->getLocale();
    }
}
