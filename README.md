# GouveaTech Calendar

Accessible, server-rendered calendar views for PHP 8.1–8.5. This P1 provides month, week and one-day agenda views, server-applied GET filters, responsive CSS, and optional UI Live Frame enhancement. Its HTML navigation and filter form work as ordinary HTTP requests without JavaScript.

## Install

```sh
composer require gouveatech/calendar:^0.1
```

The stable runtime dependencies are `gouveatech/ui`, `gouveatech/ui-live` and `gouveatech/assets`. There is no database, JavaScript runtime, Node.js, React, Vue or Tailwind dependency. Applications load the published stylesheet through the Assets integration or their normal CSS delivery process.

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

Read the [integration contract](docs/INTEGRATION.md), [architecture](ARCHITECTURE.md), [accessibility notes](docs/ACCESSIBILITY.md) and [security boundary](SECURITY.md). Run `php examples/basic.php` for a complete synthetic-data example.

## Development

```sh
composer install
composer check
composer browser
```

The quality workflow covers PHP 8.1–8.5 on Ubuntu and Windows, and runs responsive, CSP and no-JavaScript smoke checks in Chrome or Edge.
