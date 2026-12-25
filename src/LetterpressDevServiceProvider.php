<?php

namespace Typefoundry\LetterpressLaravelDev;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\ErrorHandler\ErrorRenderer\FileLinkFormatter;
use Typefoundry\Letterpress\Blade\BladeTemplates;
use Typefoundry\Letterpress\Blade\EmailRenderer;
use Typefoundry\Letterpress\Component\UnknownComponentException;
use Typefoundry\Letterpress\Infrastructure\Compatibility\CanIEmail;
use Typefoundry\Letterpress\Inspection\Compatibility\CompatibilityChecker;
use Typefoundry\Letterpress\Preview\EmailPreviewController;
use Typefoundry\Letterpress\Preview\ExportCommand;
use Typefoundry\Letterpress\Preview\PreviewEngine;
use Typefoundry\LetterpressLaravel\BuiltEmails;
use Typefoundry\LetterpressLaravelDev\Bridge\ApplicationLocale;
use Typefoundry\LetterpressLaravelDev\Bridge\ApplicationMailer;
use Typefoundry\LetterpressLaravelDev\Bridge\ApplicationUrls;

/**
 * The tools to make the e-mails of letterpress-laravel: the preview (/_email) in the local environment, the commands
 * letterpress:export and letterpress:lint.
 *
 * For the development: composer require --dev.
 */
final class LetterpressDevServiceProvider extends ServiceProvider
{
    private const CONFIG = __DIR__.'/../config/letterpress-dev.php';

    public function register(): void
    {
        $this->mergeConfigFrom(self::CONFIG, 'letterpress-dev');

        $this->app->scoped(EmailFinder::class, static fn (Application $app): EmailFinder => new EmailFinder(
            $app->make(BladeTemplates::class),
            $app->make('view')->getFinder()->getPaths(),
            trim((string) $app->make('config')->get('letterpress.component_directory'), '/'),
            self::option($app, 'directories'),
            self::option($app, 'emails'),
        ));
        $this->app->scoped(PreviewEngine::class, static fn (Application $app): PreviewEngine => new BladePreviewEngine(
            $app,
            $app->make(EmailRenderer::class),
            $app->make(BuiltEmails::class),
            $app->make(EmailFinder::class),
            $app->make('view')->getFinder(),
        ));
        $this->app->bind(EmailPreviewController::class, static function (Application $app): EmailPreviewController {
            $editor = $app->make('config')->get('letterpress-dev.editor');

            return new EmailPreviewController(
                $app->make(PreviewEngine::class),
                new ApplicationUrls($app->make('url')),
                mailer: new ApplicationMailer($app->make(MailFactory::class)),
                compatibility: new CompatibilityChecker(new CanIEmail(), self::option($app, 'compatibility_clients')),
                projectDirectory: $app->basePath(),
                fileLinkFormatter: \is_string($editor) && '' !== $editor ? new FileLinkFormatter($editor) : null,
                translator: new ApplicationLocale($app),
                locales: self::option($app, 'locales'),
                inboxClients: self::inboxClients(self::option($app, 'inbox_clients')),
                mailerDsns: ApplicationMailer::nowhere($app->make('config')),
            );
        });
        $this->app->bind(ExportCommand::class, static fn (Application $app): ExportCommand => new ExportCommand($app->make(PreviewEngine::class), $app->basePath(), 'storage/email-export'));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([self::CONFIG => $this->app->configPath('letterpress-dev.php')], 'letterpress-dev-config');
            $this->commands([ExportCommand::class, LintCommand::class]);
        }
        if ($this->app->make('config')->get('letterpress-dev.enabled') ?? $this->app->environment('local')) {
            $this->loadRoutesFrom(__DIR__.'/../routes/preview.php');
        }
    }

    /**
     * @return list<string>
     */
    private static function option(Application $app, string $name): array
    {
        return array_values((array) $app->make('config')->get('letterpress-dev.'.$name));
    }

    /**
     * @param list<string> $clients
     *
     * @return list<string>
     */
    private static function inboxClients(array $clients): array
    {
        foreach ($clients as $client) {
            if (!\in_array($client, EmailPreviewController::INBOX_CLIENTS, true)) {
                $suggestions = UnknownComponentException::suggest($client, EmailPreviewController::INBOX_CLIENTS);

                throw new \InvalidArgumentException(\sprintf('letterpress-dev.inbox_clients: no mail client "%s"%s; the clients: %s.', $client, [] !== $suggestions ? ' (did you mean "'.$suggestions[0].'"?)' : '', implode(', ', EmailPreviewController::INBOX_CLIENTS)));
            }
        }

        return array_values(array_unique($clients));
    }
}
