<?php

declare(strict_types=1);

use GouveaTech\Calendar\CalendarEvent;
use GouveaTech\Calendar\CalendarFilter;
use GouveaTech\Calendar\CalendarMode;
use GouveaTech\Calendar\CalendarView;

require dirname(__DIR__) . '/vendor/autoload.php';

$mode = CalendarMode::tryFrom((string) ($_GET['view'] ?? 'month')) ?? CalendarMode::Month;
$date = new DateTimeImmutable('2026-12-24', new DateTimeZone('America/Sao_Paulo'));
$events = [
    new CalendarEvent('fixture-1', 'Synthetic review', new DateTimeImmutable('2026-12-24 09:30:00 America/Sao_Paulo'), href: '/event/fixture-1', facets: ['team' => 'design']),
    new CalendarEvent('fixture-2', 'Synthetic planning', new DateTimeImmutable('2026-12-26 14:00:00 America/Sao_Paulo'), facets: ['team' => 'operations']),
];
$team = isset($_GET['team']) && in_array($_GET['team'], ['design', 'operations'], true) ? $_GET['team'] : null;
$filters = [new CalendarFilter('team', 'Team', ['design' => 'Design', 'operations' => 'Operations'], $team)];
$fragment = (new CalendarView())->render($events, $date, $mode, '/calendar', 'calendar', $filters, $date);
$scriptPolicy = isset($_GET['nojs']) ? "script-src 'none'" : "script-src 'self'";

header("Content-Security-Policy: default-src 'self'; " . $scriptPolicy . "; style-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="en-US">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="/resources/calendar.css">
  <title>Calendar browser smoke</title>
</head>
<body>
<?= $fragment ?>
<script src="/scripts/browser-probe.js" defer></script>
</body>
</html>
