# Letterpress for Laravel

HTML emails in Blade: the markup is components, the look is CSS. Letterpress turns them into the tables and inline
styles Outlook and Gmail need.

- **Guide** (this page): from the installation to sending.
- [Components](components.md): every tag, and the CSS it reads.

## Installation

```bash
composer require typefoundry/letterpress-laravel
composer require --dev typefoundry/letterpress-laravel-dev
```

| Package | Where | What |
|---|---|---|
| `letterpress-laravel` | everywhere | builds and sends the emails |
| `letterpress-laravel-dev` | dev | the preview, the commands |

You make the emails with both, and production has only the first: `composer install --no-dev`. The dev package is
optional, the emails are the same without it.

PHP 8.2+, Laravel 11, 12 or 13. The packages register themselves. No Laravel? See [Without Laravel](#without-laravel).

### The Dev Package

| | |
|---|---|
| `/_email` | the [preview](#preview), only with `APP_ENV=local` |
| `php artisan letterpress:export` | the emails as [HTML files](#utm-cache-export) |
| `php artisan letterpress:lint` | the [syntax of the views](#your-own-components), for the CI |

### With an AI Agent

A skill teaches Claude Code, Codex, Cursor and other coding agents the components and how to check an email. It is in the
dev package, and [Laravel Boost](https://laravel.com/docs/boost) installs it. Choose `typefoundry/letterpress-laravel-dev`
in its list of packages:

```bash
php artisan boost:install
```

Without Boost, take it from GitHub: `npx skills add typefoundry/letterpress-laravel-dev`. For a chat, there is this
documentation [in one file](https://typefoundry.github.io/letterpress-blade-docs/llms-full.txt).

## Your First Email

**1. The theme**: one CSS file, the look of all the emails.

```bash
php artisan vendor:publish --tag=letterpress-config
```

```php
// config/letterpress.php
'theme' => resource_path('css/email.css'),
```

```css
/* resources/css/email.css */
@theme {
    --color-primary: #4f46e5;
    --color-background: #f4f4f5;
    --color-surface: #ffffff;
}
.page { padding: 40px 16px; background-color: var(--color-background); }
.sheet { gap: 24px; padding: 32px; background-color: var(--color-surface); border-radius: 12px; }
@media (max-width: 600px) { .sheet { padding: 24px 16px !important; } }
```

**2. The view**: Blade with components. A view that starts with `<Html>`, or with a component of yours that does, is an
email of Letterpress. The other mails stay as they are.

```blade
{{-- resources/views/emails/welcome.blade.php --}}
<Html>
    <Body class="page">
        <Preview>Your account is ready</Preview>
        <Container class="sheet">
            <Heading>Hello, {{ $name }}!</Heading>
            <Text>Everything is set up.</Text>
            <Button :href="$url">Open the dashboard</Button>
        </Container>
    </Body>
</Html>
```

**3. The Mailable**, as any other one:

```php
// app/Mail/Welcome.php
namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class Welcome extends Mailable
{
    public function __construct(public string $name, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Welcome, '.$this->name.'!');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.welcome');
    }

    // The data of the preview
    public static function previewProps(): array
    {
        return ['name' => 'Ann', 'url' => 'https://example.com/dashboard'];
    }
}
```

**4. Send it.** The text version is added by itself:

```php
Mail::to($user)->send(new Welcome($user->name, route('dashboard')));
```

**5. See it** at `/_email`: the [preview](#preview) of the dev package.

## Writing a View

A tag that starts with a capital letter is a component, the rest is regular Blade and HTML. There is no `x-` prefix.

```blade
<Button href="https://example.com/{{ $id }}">   {{-- a string --}}
    Open
</Button>
<Button :href="route('dashboard')">             {{-- a colon: a PHP expression --}}
    Open
</Button>
<Text :$size>Hello</Text>                       {{-- :size="$size" --}}
<Img dark:src="https://example.com/w.png" />    {{-- the dark mode version --}}
<Button {{ ...$link }}>Open</Button>            {{-- the props of an array, the later ones win --}}
```

A flag is on by its name and off with `no` before it: `<Row reverse>`, `<Row nostack>`.

**The look is always a class**: `padding`, `gap`, `width`, colors. There is no `padding="…"` or `style="…"` on a
component. A look that depends on the data is a computed class name: `class="badge-{{ $tone }}"`.

| Where the CSS goes | For |
|---|---|
| the file of the theme | all the emails |
| `<Style href="emails/css/sale.css" />` or `<Style>…</Style>` in the `<Head>` | this email |

Four things differ from a web page:

- space between blocks is the `gap` of the box around them, not margins;
- columns are `<Row>` and `<Column>`, not `flex` or `grid`;
- phones are `@media (max-width: 600px)`, always with `!important`;
- a theme color, `var(--color-…)`, switches to its dark version by itself.

The details are in [CSS of the Boxes](components.md#css-of-the-boxes). Prefer utility classes? Turn on
[Tailwind](components.md#tailwind).

`@foreach`, `@if`, `@include`, `__()`, your own directives and `Blade::if()` work as in any view. A layout is a component,
`<Layout>…</Layout>`: `@extends` is an error.

## Theme

```css
/* resources/css/email.css */
@theme {
    --color-primary: #7c3aed;                                  /* var(--color-primary) */
    --color-on-primary: #ffffff;
    --font-sans: Inter, Helvetica, Arial, sans-serif;
    --font-heading: Georgia, serif;
    --text-base: 16px; --text-base--line-height: 24px;
    --text-h1: 32px; --text-h1--line-height: 40px; --text-h1--mobile: 26px;
    --text-eyebrow: 11px; --text-eyebrow--line-height: 16px;   /* your own: <Text size="eyebrow"> */
    --spacing-gutter: 20px;                                    /* gap: var(--spacing-gutter) */
}

@media (prefers-color-scheme: dark) {
    @theme { --color-primary: #818cf8; --color-surface: #18181b; }
}

@font-face { font-family: Inter; src: url(https://example.com/inter.woff2) format("woff2"); font-weight: 400; }

.Button { padding: 14px 28px; border-radius: 8px; }            /* every <Button> */
.muted { color: var(--color-muted); }                          /* class="muted" */
```

| Variable | |
|---|---|
| `--color-*` | in hex. Built in: `primary`, `on-primary`, `secondary`, `on-secondary`, `success`, `warning`, `danger`, `text`, `heading`, `muted`, `link`, `background`, `surface`, `border` |
| `--font-sans`, `--font-heading` | the fonts |
| `--text-base`, `--text-h1`…`--text-h6` | the sizes; add `--line-height`, `--font-weight`, `--mobile`, `--mobile-line-height` |
| `--text-<name>` | a `<Text size="<name>">`; also `--letter-spacing`, `--text-transform`. Built in: `xs`, `sm`, `lg`, `xl` |
| `--spacing-*` | built in: `xs` 4, `sm` 8, `md` 16, `lg` 24, `xl` 32, `2xl` 48, `3xl` 64 |
| `--radius-button`, `--padding-button` | a button without a class |
| `--container-email`, `--breakpoint-mobile` | the widths of the email and of a phone, 600px both |
| `--color-scheme` | `light only` keeps the Gmail apps from recoloring the email; `light dark` by default |

**Several themes.** Another theme imports the first one and gives what it changes:

```css
/* resources/css/email-promo.css */
@import "email.css";
@theme { --color-primary: #dc2626; }
```

```php
// config/letterpress.php
'themes' => ['promo' => resource_path('css/email-promo.css')],
```

The email picks it: `<Html theme="promo">`. In PHP, a color of the theme is `$letterpress->theme()->color('primary')`.

## Your Own Components

**A view** in `resources/views/emails/components/` is a component, the file name is the tag. `card.blade.php` and
`Card.blade.php` are both `<Card>`:

```blade
{{-- resources/views/emails/components/card.blade.php --}}
@props(['title', 'border' => true])
<Section {{ $attributes->merge(['class' => $border ? 'card card-border' : 'card']) }}>
    <Heading h3>{{ $title }}</Heading>
    {{ $slot }}
    @isset($footer)
        <Text class="muted">{{ $footer }}</Text>
    @endisset
</Section>
```

```blade
<Card title="Your order" noborder>
    <Text>Three items, 7 990 ₽.</Text>
    <Slot name="footer">Questions? Reply to this email.</Slot>
</Card>
```

- `@props`: `title` is required, `border` has a default. A true/false default makes a flag.
- `{{ $slot }}` is what is between the tags, `{{ $footer }}` a named slot.
- The other attributes are in `$attributes`; `merge()` adds the classes together.
- A component sees its own attributes only, not the variables of the view around.
- A subfolder is a colon: `order/line.blade.php` is `<Order:Line>`.
- A component named as a built-in one replaces it.

**A wrapper** passes its attributes on, so there is no list of props to keep:

```blade
{{-- resources/views/emails/components/primary-button.blade.php --}}
<Button {{ $attributes->merge(['class' => 'cta']) }} bulletproof>{{ $slot }}</Button>
```

```blade
<PrimaryButton href="https://example.com/pay" class="wide">Pay the order</PrimaryButton>
```

**A class** is for logic. Its public properties are the props; the container makes it, so inject what you need:

```php
// app/Mail/Components/OrderSummary.php
namespace App\Mail\Components;

use Typefoundry\Letterpress\Component\AsEmailComponent;

#[AsEmailComponent]
final class OrderSummary
{
    /** @var list<array{title: string, price: float}> */
    public array $items = [];

    public function getTotal(): float
    {
        return array_sum(array_column($this->items, 'price'));
    }
}
```

```blade
{{-- resources/views/emails/components/order-summary.blade.php --}}
@foreach ($items as $item)
    <Text>{{ $item['title'] }}</Text>
@endforeach
<Text class="total">Total: {{ $component->getTotal() }}</Text>
```

```php
// config/letterpress.php
'components' => [App\Mail\Components\OrderSummary::class],
```

`<OrderSummary :items="$items" />` renders it. A `mount()` method, if there is one, gets the props first.

**The syntax** of the views and of their components, in the CI, with the [dev package](#the-dev-package):

```bash
php artisan letterpress:lint
```

## Different Blocks for Each User

The class of the email picks the blocks: each one is an object of [your component](#your-own-components), with its data
in the constructor.

```php
// app/Mail/Components/Cart.php
#[AsEmailComponent]
final readonly class Cart
{
    public function __construct(
        public array $items,
    ) {
    }
}
```

```php
// app/Mail/WeeklyEmail.php
#[AsEmail(template: 'emails.weekly')]
final readonly class WeeklyEmail
{
    /** @var list<object|null> */
    public array $blocks;

    public function __construct(User $user)
    {
        $this->blocks = [
            new Hello($user->name),
            $user->cart ? new Cart($user->cart) : null,
            $user->isNew ? new FirstSteps() : null,
        ];
    }
}
```

```blade
{{-- resources/views/emails/weekly.blade.php --}}
<Layout>
    @foreach ($blocks as $block) {{ $block }} @endforeach
</Layout>
```

```php
// $emails is the service EmailRenderer
$email = $emails->renderHtmlAndText(new WeeklyEmail($user));

Mail::html($email->html, fn ($message) => $message
    ->to($user->email)->subject('Your week'));
```

- `{{ $block }}` prints a component as its tag does; `null` prints nothing.
- `Cart` still has its tag, `<Cart :items="$items" />`: the arguments of the constructor are its props.
- All the arguments of such a constructor are public properties. A component that needs services is a tag only.
- Its `mount()` is not called: the object is yours.

When the blocks are always the same, conditions in the template are enough:

```blade
<Hello :name="$user->name" />
@if ($user->cart) <Cart :items="$user->cart" /> @endif
```

## Sending

### Mailables and Notifications

A `Mailable`, `Mail::send()` and a notification are built by Letterpress when their view is its email:

```php
public function toMail(object $notifiable): MailMessage
{
    return (new MailMessage)->subject('Your order is paid')->view('emails.order-paid', ['order' => $this->order]);
}
```

- The text version is added when the mail has none. `text:` of the `Content` wins.
- The `<title>` is the subject; `<Head title="…">` wins. It is added when the mail is sent, `render()` has none.
- Queues, `locale()`, attachments and `$message->embed()` work as before.
- `(new Welcome('Ann', $url))->render()` gives the HTML. Return the Mailable from a route to see it in the browser.

### Without the Mailer

To give the HTML to the API of a mail service, take `Typefoundry\Letterpress\Blade\EmailRenderer` from the container:

```php
$rendered = $renderer->renderHtmlAndText('emails.welcome', ['name' => 'Ann', 'url' => $url]);
$rendered->html;
$rendered->text;
$rendered->warnings;
```

An email can also be a plain class. Its public properties are the variables of the view, `$email` is the object:

```php
#[AsEmail(template: 'emails.welcome')]
final readonly class WelcomeEmail
{
    public function __construct(public string $name, public string $url) {}
}

$html = $renderer->render(new WelcomeEmail('Ann', $url));
```

### Substitutions

To send one email to many recipients, render it once and let the mail service fill in the values. Name its template
engine in `syntax`:

```blade
<Html syntax="simple">
    <Body>
        <Container>
            <Heading>Hello, [[Name|customer]]!</Heading>
            <Button href="[[TrackingUrl]]">Track the parcel</Button>
            <Anchor :href="$letterpress->unsubscribeUrl()">Unsubscribe</Anchor>
        </Container>
    </Body>
</Html>
```

`{{ }}` is Blade, filled in now. `[[ ]]` and `[% %]` are for later: they become `{{ }}` and `{% %}` in the email.
`@{{ Name }}` works too.

| `syntax` | In the view |
|---|---|
| `simple` | `[[Name]]`, `[[Name\|customer]]` |
| `liquid` | `[[ name ]]`, `[% if vip %]…[% endif %]` |
| `velocity` | `$name`, `#if($vip)…#end` |
| `handlebars` | `[[name]]`, `[[#each items]]…[[/each]]` |
| `mustache` | `[[name]]`, `[[#lines]]…[[/lines]]` |
| `mailchimp` | `*\|FNAME\|*`, `*\|IF:VIP\|*…*\|END:IF\|*` |

- [`<Substitution name="Name" default="customer" />`](components/Substitution.md) is written the same for every engine.
- **Data never becomes a substitution**: a customer named `{{Name}}` stays text. Everything `{{ }}` prints is escaped; a
  substitution that comes from PHP needs `{!! !!}`.

## Preview

The preview is of the [dev package](#the-dev-package). Open `/_email`.

It shows every email on desktop and phone, in light and dark mode, as text and in the inbox, with its warnings and its
[Can I email](https://www.caniemail.com) compatibility, and sends a test one with your mailer. The page reloads when a
view changes.

It finds the emails by itself:

- the Mailables and the classes with `#[AsEmail]` in `app/Mail`;
- the views that start with `<Html>` and that no such class names.

Give an email sample data, and scenarios for the edge cases:

```php
final class CartReminder extends Mailable
{
    public function __construct(public string $name, public array $items) {}

    public static function previewProps(): array
    {
        return ['name' => 'Ann', 'items' => [['title' => 'Jacket', 'price' => 128]]];
    }

    public static function previewScenarios(): array
    {
        return ['Empty cart' => ['items' => []]];   // only what changes
    }
}
```

- `previewProps()` returns the arguments of the constructor, so a model can come from its factory: `Order::factory()->make()`.
- A view without a class takes its data from `<name>.preview.json` next to it.
- `previewSubstitutions()` gives the values of a recipient.

> The preview has no access control. It is on only in the `local` environment; `LETTERPRESS_PREVIEW=true` or `false`
> decides instead.

A new application has `MAIL_MAILER=log`: a test send says that nothing would be sent. Give it a real mailer, such as
Mailpit.

## Testing

```php
use Typefoundry\Letterpress\Blade\EmailRenderer;
use Typefoundry\Letterpress\Infrastructure\Testing\EmailAssertions;

final class WelcomeTest extends TestCase
{
    use EmailAssertions;

    public function test_welcome(): void
    {
        $email = $this->app->make(EmailRenderer::class)
            ->renderHtmlAndText('emails.welcome', ['name' => 'Ann', 'url' => 'https://example.com/dashboard']);

        self::assertEmailContainsText($email, 'Hello, Ann!');
        self::assertEmailHasLink($email, 'https://example.com/dashboard');
        self::assertEmailHasNoErrors($email);
    }
}
```

Also: `assertEmailHasNoWarnings`, `assertEmailHasSubstitution`, `assertEmailHasUnsubscribeLink`,
`assertEmailSizeBelow`, `assertEmailMatchesSnapshot`. The assertions of a Mailable, `assertSeeInHtml()`, work too.

Every rendered email is checked, in production too. The problems go to the log: errors (over 102 KB, where Gmail clips
the email; relative links), warnings (unsupported CSS, images without `alt`, unknown props) and hints.

## UTM, Cache, Export

**UTM parameters** are added to the links. One email changes them with
`<Html :utm="['utm_campaign' => 'sale']">`.

```php
// config/letterpress.php
'utm' => [
    'parameters' => ['utm_source' => 'newsletter', 'utm_campaign' => '{email}'],   // {email}: the name of the view
    'domains' => ['example.com'],                                                  // empty: every link
],
```

**The cache** keeps the built emails with substitutions and the CSS of Tailwind, in the cache of the application. It
needs `composer require symfony/cache`:

```php
// config/letterpress.php
'cache' => true,
```

**Export**, a command of the [dev package](#the-dev-package), writes the ready HTML files, for the editor of a mail
service or a test in Litmus. Without a directory they go to `storage/email-export`:

```bash
php artisan letterpress:export public/emails --only=Welcome --scenarios
```

## Configuration

All the options with their defaults:

```php
// config/letterpress.php
return [
    'theme' => null,                                  // resource_path('css/email.css')
    'themes' => [],                                   // ['promo' => resource_path('css/email-promo.css')]
    'css' => [],                                      // more CSS of all the emails: files or directories
    'defaults' => [],                                 // default props: ['Button' => ['bulletproof' => true]]
    'variants' => [],                                 // named props: ['Button' => ['wide' => ['width' => 'full']]]
    'component_directory' => 'emails/components',
    'components' => [],                               // the components with a class
    'tailwind' => false,                              // composer require tailwindphp/tailwindphp
    'minify' => true,
    'utm' => ['parameters' => [], 'domains' => []],
    'cache' => false,                                 // composer require symfony/cache
];
```

And of the dev package, `php artisan vendor:publish --tag=letterpress-dev-config`:

```php
// config/letterpress-dev.php
return [
    'enabled' => env('LETTERPRESS_PREVIEW'),          // null: in the local environment
    'path' => '_email',
    'directories' => [app_path('Mail')],              // where the Mailables are
    'emails' => [],                                   // more classes, from other places
    'locales' => [],                                  // the switch of the languages: ['en', 'de']
    'editor' => env('LETTERPRESS_EDITOR'),            // the files of an error open in it: phpstorm, vscode
    'inbox_clients' => ['gmail_web', 'yandex_web', 'mailru_web', 'outlook_web', 'apple_mail_mac', 'gmail_app', 'ios_mail', 'outlook_app'],
    'compatibility_clients' => ['apple-mail', 'gmail', 'outlook', 'yahoo', 'samsung-email', 'thunderbird', 'mail-ru'],
];
```

## Without Laravel

```bash
composer require typefoundry/letterpress-blade
```

```php
use Typefoundry\Letterpress\Blade\EmailRendererBuilder;
use Typefoundry\Letterpress\Theme\ThemeCss;

$renderer = EmailRendererBuilder::create()
    ->addTemplatePath(__DIR__.'/views')
    ->setTheme(ThemeCss::theme(__DIR__.'/themes/app.css'))
    ->setCacheDirectory(__DIR__.'/var/cache/email')
    ->build();

$html = $renderer->render('emails.order', ['order' => $order]);
```

Views, themes and components work the same; components without a class are in `views/components/`.

| Method of the builder | |
|---|---|
| `addComponent(Price::class)` | a component with a class |
| `setComponentFactory($factory)` | makes the components with dependencies |
| `addCssFile($path)` | more CSS for all the emails |
| `enableTailwind()` | Tailwind classes |
| `addDirective($name, $handler)` | your directives |
| `share($name, $value)` | a variable of every view |
| `setLogger($logger)` | the warnings to a PSR logger |
| `setCache($pool)` | a PSR-6 cache |
| `setUtm($parameters, $domains)` | UTM parameters |

A runnable example: [letterpress-blade](https://github.com/typefoundry/letterpress-blade/tree/main/examples).
