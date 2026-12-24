<?php

declare(strict_types=1);

use GouveaTech\Calendar\CalendarEvent;
use GouveaTech\Calendar\CalendarView;
use GouveaTech\UiLive\Frame\Frames;

require dirname(__DIR__) . '/vendor/autoload.php';

if (class_exists(Frames::class)) {
    fwrite(STDERR, "UI Live was installed in the minimal runtime consumer.\n");
    exit(1);
}

$html = (new CalendarView())->render(
    [new CalendarEvent('minimal-event', 'Minimal runtime event', new DateTimeImmutable('2026-12-24 09:00:00'))],
    new DateTimeImmutable('2026-12-24'),
    action: '/calendar',
    frameId: 'minimal-calendar',
    today: new DateTimeImmutable('2026-12-24'),
);
$markup = $html->toString();
foreach (['data-gt-frame="minimal-calendar"', 'aria-label="Calendário"', 'href="/calendar?', 'Minimal runtime event'] as $required) {
    if (!str_contains($markup, $required)) {
        fwrite(STDERR, 'Minimal runtime output is missing ' . $required . ".\n");
        exit(1);
    }
}

fwrite(STDOUT, "Minimal runtime works without UI Live; native frame links and event rendering passed.\n");
