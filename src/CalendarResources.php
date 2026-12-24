<?php

declare(strict_types=1);

namespace GouveaTech\Calendar;

final class CalendarResources
{
    public const STYLESHEET = 'calendar.css';

    private function __construct()
    {
    }

    public static function root(): string
    {
        return dirname(__DIR__) . '/resources';
    }
}
