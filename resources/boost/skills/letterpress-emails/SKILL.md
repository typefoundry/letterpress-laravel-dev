---
name: letterpress-emails
description: Build, restyle, preview and test HTML emails in Laravel with Letterpress, Blade components such as <Html>, <Container>, <Row> and <Button>. Use when creating or changing a Mailable, a mail notification, an email view in resources/views/emails or the email theme, or when an email looks broken in Outlook, Gmail or dark mode.
license: MIT
---

# Emails with Letterpress

The markup is components, the look is CSS. Letterpress turns them into the tables and inline styles mail clients need:
never write those by hand.

## Workflow

1. Look at what the project has: `config/letterpress.php`, the theme it names, `resources/views/emails` and
   `resources/views/emails/components`. Reuse its classes and components.
2. Write the view, and the Mailable with `previewProps()`.
3. Run `php artisan letterpress:lint`: it finds unknown tags and tags left open.
4. Render the email in a test with `assertEmailHasNoWarnings`: it finds CSS and props that do not work in emails.
5. Tell the user to look at it at `/_email`, on in the `local` environment only.

Do not send a real email to check your work.

## A Complete Email

The theme, the look of all the emails. `config/letterpress.php` names it: `'theme' => resource_path('css/email.css')`. No
such file? `php artisan vendor:publish --tag=letterpress-config`.

```css
/* resources/css/email.css */
@theme {
    --color-primary: #4f46e5;
    --color-background: #f4f4f5;
    --color-surface: #ffffff;
}
@media (prefers-color-scheme: dark) {
    @theme { --color-primary: #818cf8; --color-background: #09090b; --color-surface: #18181b; }
}
.page { padding: 40px 16px; background-color: var(--color-background); }
.sheet { gap: 24px; padding: 32px; background-color: var(--color-surface); border-radius: 12px; }
.lines { gap: 8px; }
.price { width: 120px; text-align: right; }
.muted { color: var(--color-muted); }
@media (max-width: 600px) { .sheet { padding: 24px 16px !important; } }
```

A component of the project, for what the emails share:

```blade
{{-- resources/views/emails/components/layout.blade.php --}}
@props(['preview'])
<Html>
    <Body class="page">
        <Preview>{{ $preview }}</Preview>
        <Container class="sheet">
            {{ $slot }}
            <Text size="sm" class="muted">Questions? Reply to this email.</Text>
        </Container>
    </Body>
</Html>
```

The view:

```blade
{{-- resources/views/emails/order-paid.blade.php --}}
<Layout preview="We are packing your order">
    <Heading>Thank you, {{ $name }}!</Heading>
    <Section class="lines">
        @foreach ($items as $item)
            <Row nostack>
                <Column><Text>{{ $item['title'] }}</Text></Column>
                <Column class="price"><Text>{{ $item['price'] }}</Text></Column>
            </Row>
        @endforeach
    </Section>
    <Button :href="$url">View the order</Button>
</Layout>
```

The Mailable is a usual one. `previewProps()` returns the arguments of the constructor, for the preview:

```php
// app/Mail/OrderPaid.php
namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class OrderPaid extends Mailable
{
    /** @param list<array{title: string, price: string}> $items */
    public function __construct(public string $name, public array $items, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your order is paid');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-paid');
    }

    public static function previewProps(): array
    {
        return [
            'name' => 'Ann',
            'items' => [['title' => 'Linen shirt', 'price' => '$49'], ['title' => 'Wool scarf', 'price' => '$29']],
            'url' => 'https://example.com/orders/1',
        ];
    }
}
```

Send it as any Mailable. A notification does `(new MailMessage)->view('emails.order-paid', [...])`. The text version is
added by itself.

The test:

```php
// tests/Feature/OrderPaidTest.php
namespace Tests\Feature;

use App\Mail\OrderPaid;
use Tests\TestCase;
use Typefoundry\Letterpress\Blade\EmailRenderer;
use Typefoundry\Letterpress\Infrastructure\Testing\EmailAssertions;

final class OrderPaidTest extends TestCase
{
    use EmailAssertions;

    public function test_the_email(): void
    {
        $email = $this->app->make(EmailRenderer::class)->renderHtmlAndText('emails.order-paid', OrderPaid::previewProps());

        self::assertEmailContainsText($email, 'Thank you, Ann!');
        self::assertEmailHasLink($email, 'https://example.com/orders/1');
        self::assertEmailHasNoWarnings($email);
    }
}
```

## Rules

- **Components have no `x-` prefix**: `<Button>`, not `<x-button>`. Use only the tags of
  [components.md](references/components.md) and of the project. A list is plain `<ul>` and `<li>`.
- **No `<table>` for the layout.** Columns are `<Row>` with `<Column>`, not `flex` or `grid`. `<Table>` is for data.
- **The look is a class**, never `style="…"` or `padding="…"` on a component. Its CSS goes to the theme, or to a `<Style>`
  in the `<Head>` when one email needs it.
- **Space between blocks is the `gap`** of the box around them, not margins.
- **Phones are `@media (max-width: 600px)`**, always with `!important`.
- **Colors are `var(--color-…)`** of the theme: they have their dark version. A hex color needs one of its own.
- **A colon is a PHP expression**: `:href="$url"`, but `href="https://example.com/{{ $id }}"`.
- **A layout is a component**, `<Layout>…</Layout>`: `@extends` is an error.
- **A component sees its own attributes only**: pass what it needs, `<Card :order="$order">`.
- **Links and images are absolute URLs**: `route()`, `asset()`. An image has an `alt`; PNG or JPG, not SVG.
- `[[Name]]` is for a mail service that fills it in later, with `<Html syntax="…">`. In a Mailable write `{{ $name }}`.

## References

Read the one you need, not all of them:

- [references/components.md](references/components.md): every tag, the CSS of the boxes, dark mode, Tailwind, common mistakes
- `references/components/<Name>.md`: the props and the examples of one tag, such as
  [Button](references/components/Button.md), [Row](references/components/Row.md) or [Img](references/components/Img.md)
- [references/index.md](references/index.md): the theme, your own components, sending, substitutions, the preview, the
  tests, the configuration
