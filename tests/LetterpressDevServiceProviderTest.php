<?php

namespace Typefoundry\LetterpressLaravelDev\Tests;

use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Orchestra\Testbench\TestCase;
use Symfony\Component\Mime\Email;
use Typefoundry\Letterpress\Preview\EmailPreviewController;
use Typefoundry\LetterpressLaravel\LetterpressServiceProvider;
use Typefoundry\LetterpressLaravelDev\EmailFinder;
use Typefoundry\LetterpressLaravelDev\LetterpressDevServiceProvider;
use Typefoundry\LetterpressLaravelDev\Tests\app\Mail\Old;
use Typefoundry\LetterpressLaravelDev\Tests\app\Mail\OrderShipped;
use Typefoundry\LetterpressLaravelDev\Tests\app\Mail\Welcome;

final class LetterpressDevServiceProviderTest extends TestCase
{
    private const ADDRESSES = ['to' => 'ann@example.com', 'from' => 'shop@example.com'];

    protected function getPackageProviders($app): array
    {
        return [LetterpressServiceProvider::class, LetterpressDevServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('view.paths', [__DIR__.'/views']);
        $app['config']->set('letterpress-dev.directories', [__DIR__.'/app/Mail']);
        $app['config']->set('letterpress-dev.enabled', !str_contains($this->name(), 'NotLocal') ? true : null);
        $app['config']->set('letterpress-dev.locales', ['en', 'de']);
        $app['config']->set('mail.default', 'log');
    }

    public function testTheEmailsAreFound(): void
    {
        // The views of the classes are not counted again
        self::assertSame([Old::class, OrderShipped::class, Welcome::class, 'template:emails/broken', 'template:emails/sale'], $this->app?->make(EmailFinder::class)->ids());

        $this->get('/_email')->assertOk()->assertSee('OrderShipped')->assertSee('sale');
    }

    public function testAMailable(): void
    {
        $page = $this->get($this->url(OrderShipped::class))->assertOk();
        $page->assertSee('Order 1 of Ann')->assertSee('The Blade template (5)')->assertSee('emails.orders.shipped');

        // The image embedded by the Mailer is shown, as in the mail
        $this->get($this->url(OrderShipped::class, '/html'))->assertOk()->assertSee('Order 1 is on its way, Ann.')->assertSee('<title>Order 1 of Ann</title>', false)->assertSee('data:image/png;base64,'.base64_encode('logo'), false)->assertDontSee('cid:');
        $this->get($this->url(OrderShipped::class, '/text'))->assertOk()->assertSee('Order 1 is on its way, Ann.');
        $this->get($this->url(OrderShipped::class, '/html?scenario=Long%20name'))->assertOk()->assertSee('Bartholomew');
        $this->get($this->url(OrderShipped::class, '/status'))->assertOk()->assertJsonStructure(['hash']);
    }

    public function testAClassAndAViewAlone(): void
    {
        $this->get($this->url(Welcome::class))->assertOk()->assertSee('Hi, Bob');
        $this->get($this->url(Welcome::class, '/html'))->assertOk()->assertSee('Welcome, Bob');

        $this->get($this->url('template:emails/sale'))->assertOk()->assertSee('The sale');
        $this->get($this->url('template:emails/sale', '/html'))->assertOk()->assertSee('20% off, {{Name}}', false);
    }

    public function testAnErrorShowsTheLineOfTheTemplate(): void
    {
        $page = (string) $this->get($this->url('template:emails/broken'))->assertOk()->getContent();
        self::assertStringContainsString('Undefined variable $missing', $page);
        self::assertStringContainsString('broken.blade.php<b>:4</b>', $page);
        $this->get($this->url('template:emails/broken', '/html'))->assertStatus(500);

        $this->get($this->url(Old::class))->assertOk()->assertSee('is not an e-mail of Letterpress')->assertDontSee('ViewException');
    }

    public function testASend(): void
    {
        // "log", the default of a new application
        $this->postJson($this->url(OrderShipped::class, '/send'), self::ADDRESSES)->assertStatus(400)->assertJsonFragment(['error' => 'The mailer of the application sends nowhere (null://log): nothing would be sent. Give it a real transport (MAILER_DSN in Symfony, MAIL_MAILER in Laravel): smtp://localhost:1025 of Mailpit to see the e-mail, or the one of your mail service.']);
    }

    public function testASendWithATransport(): void
    {
        $transport = new ArrayTransport();
        Mail::extend('test', static fn (): ArrayTransport => $transport);
        $this->app?->make('config')->set(['mail.default' => 'test', 'mail.mailers.test' => ['transport' => 'test']]);
        $this->postJson($this->url(OrderShipped::class, '/send'), self::ADDRESSES)->assertOk()->assertExactJson(['sent' => 'ann@example.com']);
        $message = $transport->messages()->last()?->getOriginalMessage();
        self::assertInstanceOf(Email::class, $message);
        self::assertSame('Order 1 of Ann', $message->getSubject());
        self::assertStringContainsString('is on its way', (string) $message->getTextBody());
    }

    public function testAssets(): void
    {
        $this->get('/_email/assets/liquid.min.js')->assertOk()->assertHeader('Content-Type', 'text/javascript; charset=UTF-8');
        $this->get('/_email/no.such')->assertNotFound();
    }

    public function testNotLocalHasNoPreview(): void
    {
        $this->get('/_email')->assertNotFound();
    }

    public function testExport(): void
    {
        $directory = 'storage/letterpress-test-'.bin2hex(random_bytes(4));
        try {
            $this->artisan('letterpress:export', ['directory' => $directory, '--only' => ['OrderShipped', 'sale']])->assertSuccessful();
            self::assertStringContainsString('Order 1 is on its way', (string) file_get_contents(base_path($directory.'/emails/orders/OrderShipped.html')));
            self::assertFileExists(base_path($directory.'/emails/sale.txt'));
        } finally {
            $this->app?->make('files')->deleteDirectory(base_path($directory));
        }
    }

    public function testLint(): void
    {
        $this->artisan('letterpress:lint')->expectsOutputToContain('5 views are valid')->assertSuccessful();

        $directory = sys_get_temp_dir().'/letterpress-lint-'.bin2hex(random_bytes(4));
        mkdir($directory);
        file_put_contents($directory.'/open.blade.php', "<Html>\n<Text>a</Html>");
        file_put_contents($directory.'/typo.blade.php', '<Html><Buton href="#">a</Buton></Html>');
        file_put_contents($directory.'/php.blade.php', '<Html>{{ $a + }}</Html>');
        try {
            $this->app?->make('view')->getFinder()->setPaths([$directory]);
            $this->app?->forgetInstance(EmailFinder::class);
            $this->artisan('letterpress:lint')
                ->expectsOutputToContain('open: </Html> is found where </Text> is expected, line 2')
                ->expectsOutputToContain('typo: Unknown e-mail component <Buton>')
                ->expectsOutputToContain('3 of 3 views have mistakes')
                ->assertFailed();
        } finally {
            $this->app?->make('files')->deleteDirectory($directory);
        }
    }

    private function url(string $email, string $path = ''): string
    {
        return '/_email/'.EmailPreviewController::id($email).$path;
    }
}
