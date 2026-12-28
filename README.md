# Letterpress for Laravel: the Dev Package

The tools to make the emails of [letterpress-laravel](https://github.com/typefoundry/letterpress-laravel), for the development. Production does not
need it: the emails are the same without it.

> [!WARNING]
> **An independent open source package. Not affiliated with or endorsed by Laravel.**

```bash
composer require --dev typefoundry/letterpress-laravel-dev
```

- `/_email`: every email on desktop and phone, in light and dark mode, as text and in the inbox, with its warnings, its
  Can I email compatibility and a test send.
- `php artisan letterpress:export`, `php artisan letterpress:lint`.
- A skill for the coding agents (Claude Code, Codex, Cursor…): [Laravel Boost](https://github.com/laravel/boost) installs
  it with `php artisan boost:install`. Without Boost: `npx skills add typefoundry/letterpress-laravel-dev`.

`/_email` has no access control and sends test emails: it is on in the `local` environment only.

The documentation: [letterpress-blade-docs](https://typefoundry.github.io/letterpress-blade-docs/#preview). [Changelog](CHANGELOG.md).
