<?php

declare(strict_types=1);

use GouveaTech\Calendar\CalendarEvent;
use GouveaTech\Calendar\CalendarFilter;
use GouveaTech\Calendar\CalendarMode;
use GouveaTech\Calendar\CalendarView;

require dirname(__DIR__) . '/vendor/autoload.php';

$events = [
    new CalendarEvent('demo-1', 'Revisão da interface', new DateTimeImmutable('2026-12-24 09:30:00 America/Sao_Paulo'), href: '/agenda/revisao', facets: ['team' => 'design']),
    new CalendarEvent('demo-2', 'Planejamento operacional', new DateTimeImmutable('2026-12-26 14:00:00 America/Sao_Paulo'), facets: ['team' => 'operations']),
];
$filters = [new CalendarFilter('team', 'Equipe', ['design' => 'Design', 'operations' => 'Operações'])];
$fragment = (new CalendarView())->render(
    $events,
    new DateTimeImmutable('2026-12-24', new DateTimeZone('America/Sao_Paulo')),
    CalendarMode::Month,
    '/agenda',
    'calendar-demo',
    $filters,
);

if (PHP_SAPI === 'cli') {
    echo 'Rendered accessible month view: ' . strlen($fragment->toString()) . " bytes\n";
} else {
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<link rel="stylesheet" href="/resources/calendar.css"><title>Calendar example</title></head><body>' . $fragment . '</body></html>';
}
