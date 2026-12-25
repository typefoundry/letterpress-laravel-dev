<?php

namespace Typefoundry\LetterpressLaravelDev\Bridge;

use Illuminate\Contracts\Routing\UrlGenerator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RequestContext;

/**
 * The routes of Laravel for the preview.
 *
 * @internal
 */
final class ApplicationUrls implements UrlGeneratorInterface
{
    private RequestContext $context;

    public function __construct(
        private readonly UrlGenerator $urls,
    ) {
        $this->context = new RequestContext();
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function generate(string $name, array $parameters = [], int $referenceType = self::ABSOLUTE_PATH): string
    {
        return $this->urls->route($name, $parameters, self::ABSOLUTE_URL === $referenceType);
    }

    public function setContext(RequestContext $context): void
    {
        $this->context = $context;
    }

    public function getContext(): RequestContext
    {
        return $this->context;
    }
}
