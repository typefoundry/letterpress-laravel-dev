<?php

namespace Typefoundry\LetterpressLaravelDev;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Str;
use Illuminate\View\ViewFinderInterface;
use Typefoundry\Letterpress\Blade\EmailRenderer;
use Typefoundry\Letterpress\Email\EmailMetadata;
use Typefoundry\Letterpress\Email\EmailPreview;
use Typefoundry\Letterpress\Email\TemplateEmail;
use Typefoundry\Letterpress\Preview\TagTracingEngine;
use Typefoundry\Letterpress\RenderedEmail;
use Typefoundry\Letterpress\Theme\Themes;
use Typefoundry\LetterpressLaravel\BuiltEmails;

/**
 * The e-mails of a Laravel application for the preview. A Mailable is rendered by Laravel, as it is sent; a class with
 * #[AsEmail] and a view alone by the renderer of letterpress-laravel.
 */
final readonly class BladePreviewEngine implements TagTracingEngine
{
    public function __construct(
        private Application $app,
        private EmailRenderer $renderer,
        private BuiltEmails $built,
        private EmailFinder $finder,
        private ViewFinderInterface $views,
    ) {
    }

    public function language(): string
    {
        return 'blade';
    }

    public function help(): string
    {
        return 'Start a view with <code>&lt;Html&gt;</code>, or put a Mailable with such a view into <code>app/Mail</code>.';
    }

    public function emails(): array
    {
        return $this->finder->ids();
    }

    public function hasPreview(string $email): bool
    {
        return EmailPreview::has($email);
    }

    /**
     * The folder of the view: emails.orders.paid → emails/orders.
     */
    public function folder(string $email): ?string
    {
        if (!TemplateEmail::is($email) && !is_subclass_of($email, Mailable::class)) {
            $metadata = EmailMetadata::ofClass($email);
            if (null !== $metadata->directory) {
                return $metadata->folder();
            }
        }
        $view = TemplateEmail::is($email) ? TemplateEmail::templateOf($email) : ($this->finder->viewsOf($email)[0] ?? '');

        return str_contains($view, '/') ? \dirname($view) : null;
    }

    public function create(string $email, ?string $scenario = null): object
    {
        // The files of the views are known to TemplateEmail: <name>.preview.json next to them
        $this->finder->views();

        return EmailPreview::create($email, $scenario);
    }

    public function template(object $email): ?string
    {
        if (!$email instanceof Mailable) {
            return EmailMetadata::of($email)->template;
        }
        if (method_exists($email, 'content')) {
            $content = $email->content();

            return $content->view ?? $content->html;
        }

        return $this->built($email)->view;
    }

    public function subject(object $email): ?string
    {
        if (!$email instanceof Mailable) {
            return method_exists($email, 'getSubject') ? (string) $this->app->call([$email, 'getSubject']) : null;
        }
        $subject = method_exists($email, 'envelope') ? $email->envelope()->subject : $this->built($email)->subject;

        // As Laravel names a Mailable without a subject
        return (string) $subject ?: Str::title(Str::snake(class_basename($email), ' '));
    }

    public function render(object $email, ?string $theme = null): RenderedEmail
    {
        if (!$email instanceof Mailable) {
            return $this->renderer->renderHtmlAndText($email, theme: $theme);
        }
        $html = '';
        $built = $this->built->during(static function () use ($email, &$html): void {
            $html = $email->render();
        }, $theme, $this->subject($email)) ?? throw new \LogicException(\sprintf('The view of %s is not an e-mail of Letterpress: it starts with <Html>, or with a component of yours that does.', $email::class));

        // With the images the Mailer has embedded
        return new RenderedEmail($html, $built->text, $built->syntax, $built->warnings, $built->profile);
    }

    public function renderTraced(object $email, ?string $theme = null): RenderedEmail
    {
        return $this->renderer->getTagTrace()->during(fn (): RenderedEmail => $this->render($email, $theme));
    }

    public function themes(): Themes
    {
        return $this->renderer->getThemes();
    }

    public function source(string $template): array
    {
        $path = $this->views->find($template);

        return ['name' => $template, 'path' => $path, 'code' => (string) file_get_contents($path)];
    }

    public function errorView(\Throwable $exception, ?string $projectDirectory, ?object $fileLinkFormatter): array
    {
        return BladeErrorView::create($exception, $projectDirectory, $fileLinkFormatter);
    }

    /**
     * A Mailable with build(): what it sets, on a copy, the one rendered is built by Laravel.
     */
    private function built(Mailable $email): Mailable
    {
        $copy = clone $email;
        if (method_exists($copy, 'build')) {
            $this->app->call([$copy, 'build']);
        }

        return $copy;
    }
}
