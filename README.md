# Laravel Debugbar collector package for Akaunting

![Downloads](https://img.shields.io/packagist/dt/akaunting/laravel-debugbar-collector)
[![StyleCI](https://github.styleci.io/repos/442390293/shield?style=flat&branch=master)](https://styleci.io/repos/442390293)
[![License](https://img.shields.io/github/license/akaunting/laravel-debugbar-collector)](LICENSE.md)

This package aims to provide additional information about the Akaunting installation, versions, and server details.

## Installation

You can install the package via composer:

```bash
composer require akaunting/laravel-debugbar-collector
```

It works with Laravel 10 to 13 and with both Laravel Debugbar 3 (`barryvdh/laravel-debugbar`) and 4 (`fruitcake/laravel-debugbar`).

## What it shows

The package adds two tabs to [Laravel Debugbar](https://github.com/barryvdh/laravel-debugbar):

-   **Akaunting:** Akaunting version, company and user counts, schedule time and the last cron run, the logged in user (ID, roles, language, landing page), the current company's defaults (account, currency, categories, language, payment method), invoice and bill reminders, and installed modules with their latest versions.
-   **Server:** PHP and MySQL versions, PHP limits, OS, SAPI and timezone, configured drivers (database, cache, queue, session, mail, filesystem), writable paths, server requirements and PHP extensions. Laravel version, environment and debug mode are left to Debugbar's own Laravel tab.

Nothing is sent anywhere: the data is only shown in the Debugbar of your own installation.

> The last cron run is recorded each time `php artisan schedule:run` starts, so it shows `Never` until the scheduler runs once after the package is installed.
>
> The server requirements check starts a separate `php artisan` process, so its result is cached for 10 minutes. Run `php artisan cache:clear` to see a change right away.

## Changelog

Please see [Releases](../../releases) for more information what has changed recently.

## Contributing

Pull requests are more than welcome. You must follow the PSR coding standards.

## Security

Please review [our security policy](https://github.com/akaunting/laravel-debugbar-collector/security/policy) on how to report security vulnerabilities.

## Credits

-   [Denis Duliçi](https://github.com/denisdulici)
-   [Cüneyt Şentürk](https://github.com/cuneytsenturk)
-   [Sevan Nerse](https://github.com/sevannerse)
-   [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
