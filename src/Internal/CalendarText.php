<?php

declare(strict_types=1);

namespace GouveaTech\Calendar\Internal;

use DateTimeImmutable;
use GouveaTech\Calendar\CalendarLocale;
use InvalidArgumentException;

final class CalendarText
{
    /** @var array<string, list<string>> */
    private const MONTHS = [
        'pt-BR' => ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'],
        'en-US' => ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    ];

    /** @var array<string, list<string>> */
    private const WEEKDAYS_SHORT = [
        'pt-BR' => ['dom.', 'seg.', 'ter.', 'qua.', 'qui.', 'sex.', 'sáb.'],
        'en-US' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
    ];

    /** @var array<string, list<string>> */
    private const WEEKDAYS_LONG = [
        'pt-BR' => ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'],
        'en-US' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
    ];

    private function __construct()
    {
    }

    public static function isFilterName(string $name): bool
    {
        return preg_match('/\A[a-z][a-z0-9_-]{0,39}\z/D', $name) === 1;
    }

    public static function assertVisible(string $value, int $maxBytes, string $field, bool $allowEmpty): void
    {
        if (strlen($value) > $maxBytes || preg_match('//u', $value) !== 1
            || preg_match('/\p{Cc}/u', $value) === 1
        ) {
            throw new InvalidArgumentException($field . ' must be valid UTF-8 text within its byte limit.');
        }
        if (!$allowEmpty && preg_match('/[^\p{Z}\p{Cf}\p{M}\s]/u', $value) !== 1) {
            throw new InvalidArgumentException($field . ' must contain a visible character.');
        }
    }

    public static function monthLabel(DateTimeImmutable $date, CalendarLocale $locale): string
    {
        $months = self::MONTHS[$locale->value];
        $month = $months[(int) $date->format('n')];

        return $locale === CalendarLocale::PortugueseBrazil
            ? ucfirst($month) . ' de ' . $date->format('Y')
            : $month . ' ' . $date->format('Y');
    }

    public static function dateLabel(DateTimeImmutable $date, CalendarLocale $locale): string
    {
        $months = self::MONTHS[$locale->value];
        $weekday = self::WEEKDAYS_LONG[$locale->value][(int) $date->format('w')];
        $month = $months[(int) $date->format('n')];

        return $locale === CalendarLocale::PortugueseBrazil
            ? $weekday . ', ' . $date->format('j') . ' de ' . $month . ' de ' . $date->format('Y')
            : $weekday . ', ' . $month . ' ' . $date->format('j') . ', ' . $date->format('Y');
    }

    public static function shortDateLabel(DateTimeImmutable $date, CalendarLocale $locale): string
    {
        $months = self::MONTHS[$locale->value];

        return $date->format('j') . ' ' . $months[(int) $date->format('n')];
    }

    public static function weekdayShort(DateTimeImmutable $date, CalendarLocale $locale): string
    {
        return self::WEEKDAYS_SHORT[$locale->value][(int) $date->format('w')];
    }

    public static function weekdayLong(DateTimeImmutable $date, CalendarLocale $locale): string
    {
        return self::WEEKDAYS_LONG[$locale->value][(int) $date->format('w')];
    }

    public static function timeLabel(DateTimeImmutable $time, CalendarLocale $locale): string
    {
        return $locale === CalendarLocale::EnglishUnitedStates ? $time->format('g:i A') : $time->format('H:i');
    }

    public static function text(CalendarLocale $locale, string $key): string
    {
        $texts = [
            'pt-BR' => [
                'calendar' => 'Calendário', 'previous' => 'Período anterior', 'next' => 'Próximo período',
                'today' => 'Hoje', 'views' => 'Visualizações do calendário', 'filters' => 'Filtros do calendário',
                'all' => 'Todos', 'apply' => 'Filtrar', 'clear' => 'Limpar filtros', 'empty' => 'Nenhum evento neste período.',
                'month' => 'Mês', 'week' => 'Semana', 'agenda' => 'Agenda', 'allDay' => 'Dia inteiro', 'continued' => 'Continua',
                'more' => '+%d mais',
            ],
            'en-US' => [
                'calendar' => 'Calendar', 'previous' => 'Previous period', 'next' => 'Next period',
                'today' => 'Today', 'views' => 'Calendar views', 'filters' => 'Calendar filters',
                'all' => 'All', 'apply' => 'Filter', 'clear' => 'Clear filters', 'empty' => 'No events in this period.',
                'month' => 'Month', 'week' => 'Week', 'agenda' => 'Agenda', 'allDay' => 'All day', 'continued' => 'Continues',
                'more' => '+%d more',
            ],
        ];

        return $texts[$locale->value][$key] ?? throw new InvalidArgumentException('Unknown calendar text key.');
    }
}
