# Letterpress for Laravel: the Dev Package

The tools to make the emails of [letterpress-laravel](../letterpress-laravel), for the development. Production does not
need it: the emails are the same without it.

> [!WARNING]
> **An independent open source package. Not affiliated with or endorsed by Laravel.** It is not published on Packagist:
> install it from a local path repository.

```bash
composer require --dev typefoundry/letterpress-laravel-dev
```

- `/_email`: every email on desktop and phone, in light and dark mode, as text and in the inbox, with its warnings, its
  Can I email compatibility and a test send.
- `php artisan letterpress:export`, `php artisan letterpress:lint`.

`/_email` has no access control and sends test emails: it is on in the `local` environment only.

The documentation: [letterpress-blade-docs](../letterpress-blade-docs/index.md#preview). [Changelog](CHANGELOG.md).
