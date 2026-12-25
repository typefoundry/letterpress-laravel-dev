<?php

namespace Typefoundry\LetterpressLaravelDev;

use Illuminate\View\ViewException;
use Typefoundry\Letterpress\Preview\ErrorView;

/**
 * ErrorView of an exception of a Blade template. The compiled PHP has the lines of its template and names it at the end.
 *
 * @internal
 */
final class BladeErrorView
{
    /**
     * @return array<string, mixed>
     */
    public static function create(\Throwable $exception, ?string $projectDirectory = null, ?object $fileLinkFormatter = null): array
    {
        // ViewException of Laravel is the message with the path of the view, for each view around: the cause says more
        $main = $exception;
        while ($main instanceof ViewException && null !== $main->getPrevious()) {
            $main = $main->getPrevious();
        }
        $message = (string) preg_replace('/ \(View: [^)]+\)/', '', $main->getMessage());

        $cause = $exception;
        while (null !== $cause->getPrevious()) {
            $cause = $cause->getPrevious();
        }
        $place = self::place($cause);

        return ErrorView::create($exception, $main, $message, 'blade', $place, self::hints($message), self::templateFrame(...), $projectDirectory, $fileLinkFormatter);
    }

    /**
     * The line of the template: said by the compiler, or the first place in a compiled template.
     *
     * @return array{name: string, path: string, code: string, line: int}|null
     */
    private static function place(\Throwable $cause): ?array
    {
        if (1 === preg_match('/, line (\d+) of (\S+\.blade\.php)/', $cause->getMessage(), $match) && is_file($match[2])) {
            return self::line($match[2], (int) $match[1]);
        }
        foreach ([['file' => $cause->getFile(), 'line' => $cause->getLine()], ...$cause->getTrace()] as $frame) {
            $template = isset($frame['file']) ? self::templateOf($frame['file']) : null;
            if (null !== $template) {
                return self::line($template, (int) ($frame['line'] ?? 1));
            }
        }

        return null;
    }

    /**
     * @return array{name: string, path: string, code: string, line: int}
     */
    private static function line(string $path, int $line): array
    {
        $code = (string) file_get_contents($path);

        return ['name' => basename($path), 'path' => $path, 'code' => $code, 'line' => max(1, min($line, substr_count($code, "\n") + 1))];
    }

    /**
     * @param array<string, mixed> $call
     *
     * @return array{template: string, function: string}|null
     */
    private static function templateFrame(array $call, ?string $file, ?int $line): ?array
    {
        $template = null !== $file ? self::templateOf($file) : null;

        return null !== $template ? ['template' => basename($template).':'.$line, 'function' => 'the template'] : null;
    }

    /**
     * The template of a compiled file: its "PATH … ENDPATH" comment.
     */
    private static function templateOf(string $file): ?string
    {
        if (!str_ends_with($file, '.php') || !is_file($file)) {
            return null;
        }

        return 1 === preg_match('~/\*\*PATH (.+?) ENDPATH\*\*/~', (string) file_get_contents($file), $match) && is_file($match[1]) ? $match[1] : null;
    }

    /**
     * @return list<string>
     */
    private static function hints(string $message): array
    {
        return match (true) {
            1 === preg_match('/^Undefined variable \$(\w+)/', $message, $match) => [\sprintf('Pass it to the view, or give it a default: {{ $%s ?? \'\' }}. A component sees its own attributes only: <Card :%1$s="$%1$s">.', $match[1])],
            str_contains($message, 'View [') && str_contains($message, 'not found') => ['Check the name of the view: emails.order is resources/views/emails/order.blade.php.'],
            default => [],
        };
    }
}
