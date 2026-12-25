<?php

namespace Typefoundry\LetterpressLaravelDev;

use Illuminate\Console\Command;
use Typefoundry\Letterpress\Blade\EmailRenderer;

/**
 * php artisan letterpress:lint: the views of the e-mails and their components compiled, without data and without a send.
 */
final class LintCommand extends Command
{
    protected $signature = 'letterpress:lint';

    protected $description = 'Lints the views of the emails, their components too';

    public function handle(EmailFinder $finder, EmailRenderer $renderer): int
    {
        $files = [...$finder->views(), ...$finder->components()];
        $failed = 0;
        foreach ($files as $view => $file) {
            try {
                $renderer->check($file);
            } catch (\Throwable $exception) {
                ++$failed;
                $line = $exception instanceof \ParseError ? ', line '.$exception->getLine() : '';
                $this->components->error($view.': '.$exception->getMessage().$line);
            }
        }
        if ($failed > 0) {
            $this->components->error(\sprintf('%d of %d views have mistakes.', $failed, \count($files)));

            return self::FAILURE;
        }
        $this->components->info(\sprintf('%d views are valid.', \count($files)));

        return self::SUCCESS;
    }
}
