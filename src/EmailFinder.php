<?php

namespace Typefoundry\LetterpressLaravelDev;

use Illuminate\Mail\Mailable;
use Symfony\Component\Finder\Finder;
use Typefoundry\Letterpress\Blade\BladeTemplates;
use Typefoundry\Letterpress\Email\AsEmail;
use Typefoundry\Letterpress\Email\TemplateEmail;

/**
 * The e-mails of the application: the Mailables and the classes with #[AsEmail] of the directories, then the views that
 * start with <Html> and that no class names. The files are read, no class is made.
 */
final class EmailFinder
{
    /** @var list<class-string>|null */
    private ?array $classes = null;

    /** @var array<string, string>|null the view → its file */
    private ?array $views = null;

    /**
     * @param list<string> $viewDirectories
     * @param list<string> $directories     of the classes
     * @param list<string> $configured      more classes
     */
    public function __construct(
        private readonly BladeTemplates $templates,
        private readonly array $viewDirectories,
        private readonly string $componentDirectory,
        private readonly array $directories,
        private readonly array $configured = [],
    ) {
    }

    /**
     * @return list<string> the classes, then the ids of the templates alone: TemplateEmail::id("emails/order")
     */
    public function ids(): array
    {
        $views = $this->views();
        foreach ($this->classes() as $class) {
            foreach ($this->viewsOf($class) as $view) {
                unset($views[$view]);
            }
        }

        return [...$this->classes(), ...array_map(TemplateEmail::id(...), array_keys($views))];
    }

    /**
     * @return list<class-string>
     */
    public function classes(): array
    {
        if (null !== $this->classes) {
            return $this->classes;
        }
        $classes = $this->configured;
        $directories = array_filter($this->directories, is_dir(...));
        if ([] !== $directories) {
            foreach (Finder::create()->files()->name('*.php')->in($directories) as $file) {
                $class = self::classOf($file->getContents());
                if (null !== $class) {
                    $classes[] = $class;
                }
            }
        }
        $classes = array_values(array_unique(array_filter($classes, self::isEmail(...))));
        sort($classes);

        return $this->classes = $classes;
    }

    /**
     * The views that are e-mails, "emails/orders/paid", with their files.
     *
     * @return array<string, string>
     */
    public function views(): array
    {
        if (null !== $this->views) {
            return $this->views;
        }
        $views = [];
        foreach ($this->files() as $view => $file) {
            if (!str_starts_with($view, $this->componentDirectory.'/') && $this->templates->isEmail($file)) {
                $views[$view] = $file;
                TemplateEmail::register($view, $file);
            }
        }

        return $this->views = $views;
    }

    /**
     * The components without a class, with their files.
     *
     * @return array<string, string>
     */
    public function components(): array
    {
        return array_filter($this->files(), fn (string $view): bool => str_starts_with($view, $this->componentDirectory.'/'), \ARRAY_FILTER_USE_KEY);
    }

    /**
     * The views of e-mails a class names: 'emails.orders.paid'.
     *
     * @param class-string $class
     *
     * @return list<string>
     */
    public function viewsOf(string $class): array
    {
        $file = (new \ReflectionClass($class))->getFileName();
        preg_match_all('/([\'"])([\w.\/-]+)\1/', false !== $file ? (string) file_get_contents($file) : '', $names);
        $views = $this->views();

        return array_values(array_filter(array_map(static fn (string $name): string => str_replace('.', '/', $name), $names[2]), static fn (string $view): bool => isset($views[$view])));
    }

    /**
     * The Blade templates of the directories of the views; the first directory wins, as in Laravel.
     *
     * @return array<string, string>
     */
    private function files(): array
    {
        $files = [];
        foreach (array_filter($this->viewDirectories, is_dir(...)) as $directory) {
            foreach (Finder::create()->files()->name('*'.BladeTemplates::SUFFIX)->exclude('vendor')->in($directory) as $file) {
                $files[substr(str_replace('\\', '/', $file->getRelativePathname()), 0, -\strlen(BladeTemplates::SUFFIX))] ??= $file->getPathname();
            }
        }
        ksort($files);

        return $files;
    }

    /**
     * @phpstan-assert-if-true class-string $class
     */
    private static function isEmail(string $class): bool
    {
        if (!class_exists($class)) {
            return false;
        }
        $reflection = new \ReflectionClass($class);

        return $reflection->isInstantiable() && ($reflection->isSubclassOf(Mailable::class) || [] !== $reflection->getAttributes(AsEmail::class));
    }

    private static function classOf(string $php): ?string
    {
        if (1 !== preg_match('/^\s*(?:(?:final|readonly|abstract)\s+)*class\s+(\w+)/m', $php, $class)) {
            return null;
        }

        return (1 === preg_match('/^\s*namespace\s+([\w\\\\]+)\s*;/m', $php, $namespace) ? $namespace[1].'\\' : '').$class[1];
    }
}
