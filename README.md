# GouveaTech Calendar

Accessible, server-rendered calendar views for PHP 8.1–8.5. Version 0.1.0 provides month, week and one-day agenda views, server-applied GET filters, responsive CSS, and optional UI Live Frame enhancement. Its HTML navigation and filter form work as ordinary HTTP requests without JavaScript.

## Install

```sh
composer require gouveatech/calendar:^0.2
```

The stable runtime dependencies are `gouveatech/ui` and `gouveatech/assets`. `gouveatech/ui-live` is optional: when installed, it enhances the calendar region as a Frame; without it, Calendar emits the same accessible region and its links and GET form work as ordinary HTTP navigation. There is no database, JavaScript runtime, Node.js, React, Vue or Tailwind dependency. Applications load the published stylesheet through the Assets integration or their normal CSS delivery process.

## Render a calendar

```php
use GouveaTech\Calendar\CalendarEvent;
use GouveaTech\Calendar\CalendarFilter;
use GouveaTech\Calendar\CalendarMode;
use GouveaTech\Calendar\CalendarView;

$events = [
    new CalendarEvent(
        'appointment-42',
        'Design review',
        new DateTimeImmutable('2026-12-24 09:30:00', new DateTimeZone('America/Sao_Paulo')),
        href: '/appointments/42',
        facets: ['team' => 'design'],
    ),
];
$filters = [new CalendarFilter('team', 'Team', ['design' => 'Design', 'operations' => 'Operations'])];
$html = (new CalendarView())->render(
    $events,
    new DateTimeImmutable('2026-12-24', new DateTimeZone('America/Sao_Paulo')),
    CalendarMode::Month,
    '/calendar',
    'appointments-calendar',
    $filters,
);
echo $html;
```

Busy days list at most three events per month cell and ten per week day; the rest is an ordinary "+N" link to that day's agenda. All-day events keep their calendar dates in any timezone.

Read the [release notes](docs/RELEASE-NOTES-v0.1.0.md), the [integration contract](docs/INTEGRATION.md), [architecture](ARCHITECTURE.md), [accessibility notes](docs/ACCESSIBILITY.md) and [security boundary](SECURITY.md). Run `php examples/basic.php` for a complete synthetic-data example.

## Development

```sh
composer install
composer check
composer browser
```

The quality workflow covers PHP 8.1–8.5 on Ubuntu and Windows, and runs responsive, CSP and no-JavaScript smoke checks in Chrome or Edge.

To verify the minimal runtime by itself, install production dependencies only and run the no-UI-Live smoke:

```sh
composer install --no-dev
composer minimal-runtime
```

## License

Starting with `v0.2.0`, this package is source-available under the MIT License, Commons Clause 1.0 and
GouveaTech Commercial Integration and Attribution Addendum 1.0. It permits free use, modification and
integration into commercial software and SaaS, and restricts selling or hosting the package itself or a
substantially equivalent derivative. Earlier releases (`v0.1.0`) remain under their original MIT terms. This is not an
OSI-approved open source license. See [LICENSE](LICENSE).
