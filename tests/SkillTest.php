<?php

namespace Typefoundry\LetterpressLaravelDev\Tests;

use Illuminate\Mail\Mailable;
use Orchestra\Testbench\TestCase;
use Typefoundry\Letterpress\Blade\EmailRenderer;
use Typefoundry\Letterpress\Infrastructure\Testing\EmailAssertions;
use Typefoundry\LetterpressLaravel\LetterpressServiceProvider;
use Typefoundry\LetterpressLaravelDev\LetterpressDevServiceProvider;

/**
 * The skill for the coding agents, installed by Laravel Boost: the email it teaches is written to an application, as an
 * agent does, and works.
 */
final class SkillTest extends TestCase
{
    use EmailAssertions;

    private const SKILL = __DIR__.'/../resources/boost/skills/letterpress-emails';

    private string $application;

    protected function getPackageProviders($app): array
    {
        return [LetterpressServiceProvider::class, LetterpressDevServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $this->application = sys_get_temp_dir().'/letterpress-skill-'.bin2hex(random_bytes(4));
        // The first line of an example is the comment with its path
        preg_match_all('~^```\w+\n(?:/\*|//|\{\{--) ([\w./-]+)(?: \*/| --\}\})?\n(.*?)^```$~ms', self::read('SKILL.md'), $examples, \PREG_SET_ORDER);
        foreach ($examples as [, $path, $source]) {
            $file = $this->application.'/'.$path;
            if (!is_dir(\dirname($file))) {
                mkdir(\dirname($file), recursive: true);
            }
            file_put_contents($file, (str_ends_with($path, '.php') && !str_ends_with($path, '.blade.php') ? "<?php\n" : '').$source);
        }

        $app['config']->set('view.paths', [$this->application.'/resources/views']);
        $app['config']->set('letterpress.theme', $this->application.'/resources/css/email.css');
        $app['config']->set('letterpress-dev.directories', [$this->application.'/app/Mail']);
    }

    protected function tearDown(): void
    {
        $this->app?->make('files')->deleteDirectory($this->application);
        parent::tearDown();
    }

    public function testTheEmail(): void
    {
        require_once $this->application.'/app/Mail/OrderPaid.php';
        $class = 'App\Mail\OrderPaid';
        $previewProps = [$class, 'previewProps'];
        self::assertIsCallable($previewProps);
        $props = $previewProps();

        $email = $this->app?->make(EmailRenderer::class)->renderHtmlAndText('emails.order-paid', $props);
        self::assertNotNull($email);
        self::assertEmailContainsText($email, 'Thank you, Ann!');
        self::assertEmailContainsText($email, 'Wool scarf');
        self::assertEmailHasLink($email, 'https://example.com/orders/1');
        self::assertEmailHasNoWarnings($email);
        // The theme
        self::assertEmailHtmlContains($email, '#4f46e5');

        $mailable = self::email($class, $props);
        self::assertInstanceOf(Mailable::class, $mailable);
        self::assertStringContainsString('Thank you, Ann!', $mailable->render());
    }

    public function testTheTestOfTheEmailIsValid(): void
    {
        exec(escapeshellarg(\PHP_BINARY).' -l '.escapeshellarg($this->application.'/tests/Feature/OrderPaidTest.php').' 2>&1', $output, $code);
        self::assertSame(0, $code, implode("\n", $output));
    }

    public function testLint(): void
    {
        $this->artisan('letterpress:lint')->expectsOutputToContain('2 views are valid')->assertSuccessful();
    }

    public function testTheDescription(): void
    {
        self::assertSame(1, preg_match('/\A---\nname: (\S+)\ndescription: (.+)\n/', self::read('SKILL.md'), $match));
        self::assertSame(basename(self::SKILL), $match[1]);
        // The limit of agentskills.io
        self::assertLessThanOrEqual(1024, \strlen($match[2]));
        // YAML reads "a: b" as a map
        self::assertStringNotContainsString(': ', $match[2]);
    }

    public function testTheLinks(): void
    {
        $files = ['SKILL.md', ...array_map(static fn (string $file): string => substr($file, \strlen(self::SKILL) + 1), [...glob(self::SKILL.'/references/*.md') ?: [], ...glob(self::SKILL.'/references/components/*.md') ?: []])];
        self::assertGreaterThan(20, \count($files));
        foreach ($files as $file) {
            preg_match_all('~\]\((?!https?://|#)([^)#]+)~', self::read($file), $links);
            foreach ($links[1] as $link) {
                self::assertFileExists(self::SKILL.'/'.\dirname($file).'/'.$link, $file);
            }
            self::assertStringNotContainsString('```demo', self::read($file), $file);
        }
    }

    /**
     * @param array<string, mixed> $props
     */
    private static function email(string $class, array $props): object
    {
        return new $class(...$props);
    }

    private static function read(string $file): string
    {
        return (string) file_get_contents(self::SKILL.'/'.$file);
    }
}
