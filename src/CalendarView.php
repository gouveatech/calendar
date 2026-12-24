<?php

declare(strict_types=1);

namespace GouveaTech\Calendar;

use DateTimeImmutable;
use GouveaTech\Calendar\Internal\CalendarText;
use GouveaTech\Ui\Html\Attributes;
use GouveaTech\Ui\Html\Element;
use GouveaTech\Ui\Html\Escaper;
use GouveaTech\Ui\Html\TrustedHtml;
use GouveaTech\Ui\Html\UrlPolicy;
use GouveaTech\UiLive\Frame\Frames;
use GouveaTech\UiLive\Render\LiveMessages;
use InvalidArgumentException;

/** Stateless server renderer for month, week and day-agenda views. */
final class CalendarView
{
    public const MAX_EVENTS = 1000;
    public const MAX_FILTERS = 8;

    /**
     * @param array<array-key, mixed> $events
     * @param array<array-key, mixed> $filters
     */
    public function render(
        array $events,
        DateTimeImmutable $date,
        CalendarMode $mode = CalendarMode::Month,
        string $action = '/calendar',
        string $frameId = 'calendar',
        array $filters = [],
        ?DateTimeImmutable $today = null,
        CalendarLocale $locale = CalendarLocale::PortugueseBrazil,
    ): TrustedHtml {
        self::assertLocalAction($action);
        self::assertFrameId($frameId);
        if (!array_is_list($events) || count($events) > self::MAX_EVENTS) {
            throw new InvalidArgumentException('Calendar events must be a list of at most 1000 items.');
        }
        if (!array_is_list($filters) || count($filters) > self::MAX_FILTERS) {
            throw new InvalidArgumentException('Calendar filters must be a list of at most eight items.');
        }

        $validEvents = [];
        foreach ($events as $event) {
            if (!$event instanceof CalendarEvent) {
                throw new InvalidArgumentException('Calendar views accept only CalendarEvent values.');
            }
            $validEvents[] = $event;
        }
        $validFilters = [];
        $filterNames = [];
        foreach ($filters as $filter) {
            if (!$filter instanceof CalendarFilter || isset($filterNames[$filter->name])) {
                throw new InvalidArgumentException('Calendar filters must be unique CalendarFilter values.');
            }
            $filterNames[$filter->name] = true;
            $validFilters[] = $filter;
        }

        $date = $date->setTime(0, 0, 0);
        $today = ($today ?? new DateTimeImmutable('today', $date->getTimezone()))
            ->setTimezone($date->getTimezone())
            ->setTime(0, 0, 0);
        $validEvents = array_values(array_filter(
            $validEvents,
            static function (CalendarEvent $event) use ($validFilters): bool {
                foreach ($validFilters as $filter) {
                    if (!$filter->accepts($event)) {
                        return false;
                    }
                }

                return true;
            },
        ));
        usort($validEvents, static function (CalendarEvent $left, CalendarEvent $right): int {
            $ordered = $left->startsAt <=> $right->startsAt;

            return $ordered !== 0 ? $ordered : strcmp($left->id, $right->id);
        });

        $days = self::visibleDays($date, $mode);
        $eventGroups = [];
        foreach ($days as $day) {
            $eventGroups[$day->format('Y-m-d')] = self::eventsOnDay($validEvents, $day);
        }
        $title = self::title($date, $mode, $locale);
        $html = '<div class="gt-calendar__content" data-gt-calendar data-gt-view="' . Escaper::attribute($mode->value) . '">';
        $html .= self::navigation($date, $today, $mode, $action, $validFilters, $locale);
        $html .= self::filters($date, $mode, $action, $validFilters, $locale);
        $html .= '<h2 class="gt-calendar__title" aria-live="polite">' . Escaper::text($title) . '</h2>';
        $html .= match ($mode) {
            CalendarMode::Month => self::monthView($days, $date, $today, $eventGroups, $locale),
            CalendarMode::Week => self::weekView($days, $eventGroups, $locale),
            CalendarMode::Agenda => self::agendaView($days[0], $eventGroups[$days[0]->format('Y-m-d')] ?? [], $locale),
        };
        $html .= '</div>';

        $content = TrustedHtml::fromTrustedSource($html);
        if (class_exists(Frames::class)) {
            return Frames::region($frameId, $content, [
                'history' => 'advance',
                'label' => CalendarText::text($locale, 'calendar'),
                'messages' => LiveMessages::forLocale($locale->value),
                'tag' => 'section',
            ]);
        }

        return Element::render('section', Attributes::of([
            'id' => $frameId,
            'class' => 'gt-frame',
            'data-gt-frame' => $frameId,
            'data-gt-history' => 'advance',
            'aria-label' => CalendarText::text($locale, 'calendar'),
            'tabindex' => '-1',
        ]), $content);
    }

    private static function assertFrameId(string $frameId): void
    {
        if (class_exists(Frames::class)) {
            Frames::assertId($frameId);

            return;
        }
        if (preg_match('/\A[A-Za-z][A-Za-z0-9_-]{0,63}\z/D', $frameId) !== 1) {
            throw new InvalidArgumentException('Calendar frame ids must match [A-Za-z][A-Za-z0-9_-]{0,63}.');
        }
    }

    private static function assertLocalAction(string $action): void
    {
        UrlPolicy::assertAllowed($action);
        if (!str_starts_with($action, '/') || str_starts_with($action, '//')
            || str_contains($action, '?') || str_contains($action, '#')
        ) {
            throw new InvalidArgumentException('Calendar action must be a same-origin path without a query or fragment.');
        }
    }

    /** @return list<DateTimeImmutable> */
    private static function visibleDays(DateTimeImmutable $date, CalendarMode $mode): array
    {
        if ($mode === CalendarMode::Agenda) {
            return [$date];
        }
        if ($mode === CalendarMode::Week) {
            $start = $date->modify('-' . (int) $date->format('w') . ' days');

            return self::daysFrom($start, 7);
        }

        $first = $date->modify('first day of this month');
        $offset = (int) $first->format('w');
        $daysInMonth = (int) $first->format('t');
        $rows = max(5, (int) ceil(($offset + $daysInMonth) / 7));

        return self::daysFrom($first->modify('-' . $offset . ' days'), $rows * 7);
    }

    /** @return list<DateTimeImmutable> */
    private static function daysFrom(DateTimeImmutable $start, int $count): array
    {
        $days = [];
        for ($index = 0; $index < $count; $index++) {
            $days[] = $start->modify('+' . $index . ' days');
        }

        return $days;
    }

    /** @param list<CalendarEvent> $events
     *  @return list<CalendarEvent>
     */
    private static function eventsOnDay(array $events, DateTimeImmutable $day): array
    {
        $startOfDay = $day->setTime(0, 0, 0);
        $endOfDay = $startOfDay->modify('+1 day');
        $dayKey = $startOfDay->format('Y-m-d');
        $matching = [];
        foreach ($events as $event) {
            $start = $event->startsAt->setTimezone($day->getTimezone());
            if ($event->endsAt === null) {
                if ($start->format('Y-m-d') === $dayKey) {
                    $matching[] = $event;
                }
                continue;
            }
            $end = $event->endsAt->setTimezone($day->getTimezone());
            if ($start < $endOfDay && $end > $startOfDay) {
                $matching[] = $event;
            }
        }

        return $matching;
    }

    /** @param list<CalendarFilter> $filters */
    private static function navigation(
        DateTimeImmutable $date,
        DateTimeImmutable $today,
        CalendarMode $mode,
        string $action,
        array $filters,
        CalendarLocale $locale,
    ): string {
        $monthStart = $date->modify('first day of this month');
        $previous = match ($mode) {
            CalendarMode::Month => $monthStart->modify('-1 month'),
            CalendarMode::Week => $date->modify('-7 days'),
            CalendarMode::Agenda => $date->modify('-1 day'),
        };
        $next = match ($mode) {
            CalendarMode::Month => $monthStart->modify('+1 month'),
            CalendarMode::Week => $date->modify('+7 days'),
            CalendarMode::Agenda => $date->modify('+1 day'),
        };
        $html = '<div class="gt-calendar__toolbar">';
        $html .= '<nav class="gt-calendar__period" aria-label="' . Escaper::attribute(CalendarText::text($locale, 'calendar')) . '">';
        $html .= '<a class="gt-calendar__control" href="' . Escaper::attribute(self::url($action, $previous, $mode, $filters)) . '" aria-label="' . Escaper::attribute(CalendarText::text($locale, 'previous')) . '"><span aria-hidden="true">‹</span></a>';
        $html .= '<a class="gt-calendar__control" href="' . Escaper::attribute(self::url($action, $next, $mode, $filters)) . '" aria-label="' . Escaper::attribute(CalendarText::text($locale, 'next')) . '"><span aria-hidden="true">›</span></a>';
        $html .= '<a class="gt-calendar__control gt-calendar__control--today" href="' . Escaper::attribute(self::url($action, $today, $mode, $filters)) . '">' . Escaper::text(CalendarText::text($locale, 'today')) . '</a>';
        $html .= '</nav><nav class="gt-calendar__views" aria-label="' . Escaper::attribute(CalendarText::text($locale, 'views')) . '">';
        foreach (CalendarMode::cases() as $view) {
            $current = $view === $mode ? ' aria-current="page"' : '';
            $html .= '<a class="gt-calendar__view' . ($view === $mode ? ' is-current' : '') . '" href="'
                . Escaper::attribute(self::url($action, $date, $view, $filters)) . '"' . $current . '>'
                . Escaper::text(CalendarText::text($locale, $view->value)) . '</a>';
        }
        $html .= '</nav></div>';

        return $html;
    }

    /** @param list<CalendarFilter> $filters */
    private static function filters(
        DateTimeImmutable $date,
        CalendarMode $mode,
        string $action,
        array $filters,
        CalendarLocale $locale,
    ): string {
        if ($filters === []) {
            return '';
        }

        $html = '<form class="gt-calendar__filters" method="get" action="' . Escaper::attribute($action)
            . '" aria-label="' . Escaper::attribute(CalendarText::text($locale, 'filters')) . '">';
        $html .= '<input type="hidden" name="date" value="' . Escaper::attribute($date->format('Y-m-d')) . '">';
        $html .= '<input type="hidden" name="view" value="' . Escaper::attribute($mode->value) . '">';
        foreach ($filters as $filter) {
            $id = 'gt-calendar-filter-' . $filter->name;
            $html .= '<label class="gt-calendar__filter" for="' . Escaper::attribute($id) . '"><span>'
                . Escaper::text($filter->label) . '</span><select id="' . Escaper::attribute($id) . '" name="'
                . Escaper::attribute($filter->name) . '"><option value="">' . Escaper::text(CalendarText::text($locale, 'all')) . '</option>';
            foreach ($filter->options as $rawValue => $label) {
                $value = (string) $rawValue;
                $selected = $filter->selected === $value ? ' selected' : '';
                $html .= '<option value="' . Escaper::attribute($value) . '"' . $selected . '>'
                    . Escaper::text($label) . '</option>';
            }
            $html .= '</select></label>';
        }
        $html .= '<button class="gt-calendar__control gt-calendar__control--submit" type="submit">'
            . Escaper::text(CalendarText::text($locale, 'apply')) . '</button>';
        if (self::hasSelectedFilter($filters)) {
            $html .= '<a class="gt-calendar__control" href="' . Escaper::attribute(self::url($action, $date, $mode, [])) . '">'
                . Escaper::text(CalendarText::text($locale, 'clear')) . '</a>';
        }
        $html .= '</form>';

        return $html;
    }

    /** @param list<CalendarFilter> $filters */
    private static function hasSelectedFilter(array $filters): bool
    {
        foreach ($filters as $filter) {
            if ($filter->selected !== null) {
                return true;
            }
        }

        return false;
    }

    /** @param list<DateTimeImmutable> $days
     *  @param array<string, list<CalendarEvent>> $eventGroups
     */
    private static function monthView(
        array $days,
        DateTimeImmutable $focus,
        DateTimeImmutable $today,
        array $eventGroups,
        CalendarLocale $locale,
    ): string {
        $monthKey = $focus->format('Y-m');
        $monthLabel = CalendarText::monthLabel($focus, $locale);
        $html = '<div class="gt-calendar__month" role="table" aria-label="' . Escaper::attribute($monthLabel) . '"><div role="rowgroup">';
        $html .= '<div class="gt-calendar__weekdays" role="row">';
        for ($weekday = 0; $weekday < 7; $weekday++) {
            $day = $days[$weekday];
            $short = CalendarText::weekdayShort($day, $locale);
            $long = CalendarText::weekdayLong($day, $locale);
            $html .= '<span class="gt-calendar__weekday" role="columnheader"><abbr title="'
                . Escaper::attribute($long) . '">' . Escaper::text($short) . '</abbr></span>';
        }
        $html .= '</div></div><div class="gt-calendar__weeks" role="rowgroup">';
        foreach (array_chunk($days, 7) as $week) {
            $html .= '<div class="gt-calendar__week" role="row">';
            foreach ($week as $day) {
                $key = $day->format('Y-m-d');
                $dayEvents = $eventGroups[$key] ?? [];
                $outside = $day->format('Y-m') !== $monthKey;
                $isToday = $key === $today->format('Y-m-d');
                $dayLabel = CalendarText::dateLabel($day, $locale) . ($isToday ? ', ' . CalendarText::text($locale, 'today') : '');
                $classes = 'gt-calendar__day' . ($outside ? ' is-outside' : '') . ($isToday ? ' is-today' : '');
                $html .= '<div class="' . $classes . '" role="cell" aria-label="' . Escaper::attribute($dayLabel) . '">';
                $html .= '<h3 class="gt-calendar__day-heading"><time datetime="' . Escaper::attribute($key) . '"'
                    . ($isToday ? ' aria-current="date"' : '') . '>' . Escaper::text($day->format('j')) . '</time></h3>';
                $html .= self::eventList($dayEvents, $day, $locale);
                $html .= '</div>';
            }
            $html .= '</div>';
        }
        $html .= '</div></div>';

        $mobileDays = [];
        foreach ($days as $day) {
            $key = $day->format('Y-m-d');
            $dayEvents = $eventGroups[$key] ?? [];
            if ($day->format('Y-m') === $monthKey && ($dayEvents !== [] || $key === $today->format('Y-m-d'))) {
                $mobileDays[] = $day;
            }
        }
        $html .= '<ol class="gt-calendar__month-agenda" aria-label="' . Escaper::attribute(CalendarText::monthLabel($focus, $locale)) . '">';
        foreach ($mobileDays as $day) {
            $key = $day->format('Y-m-d');
            $html .= self::agendaItem($day, $eventGroups[$key] ?? [], $today, $locale);
        }
        if ($mobileDays === []) {
            $html .= '<li class="gt-calendar__empty">' . Escaper::text(CalendarText::text($locale, 'empty')) . '</li>';
        }
        $html .= '</ol>';

        return $html;
    }

    /** @param list<DateTimeImmutable> $days
     *  @param array<string, list<CalendarEvent>> $eventGroups
     */
    private static function weekView(array $days, array $eventGroups, CalendarLocale $locale): string
    {
        $html = '<ol class="gt-calendar__week-view" aria-label="' . Escaper::attribute(CalendarText::text($locale, 'week')) . '">';
        foreach ($days as $day) {
            $key = $day->format('Y-m-d');
            $html .= '<li class="gt-calendar__week-day"><h3><time datetime="' . Escaper::attribute($key) . '">'
                . Escaper::text(CalendarText::dateLabel($day, $locale)) . '</time></h3>'
                . self::eventList($eventGroups[$key] ?? [], $day, $locale) . '</li>';
        }
        $html .= '</ol>';

        return $html;
    }

    /** @param list<CalendarEvent> $events */
    private static function agendaView(DateTimeImmutable $day, array $events, CalendarLocale $locale): string
    {
        $html = '<div class="gt-calendar__agenda" aria-label="' . Escaper::attribute(CalendarText::dateLabel($day, $locale)) . '">';
        $html .= self::eventList($events, $day, $locale);
        if ($events === []) {
            $html .= '<p class="gt-calendar__empty">' . Escaper::text(CalendarText::text($locale, 'empty')) . '</p>';
        }
        $html .= '</div>';

        return $html;
    }

    /** @param list<CalendarEvent> $events */
    private static function eventList(array $events, DateTimeImmutable $day, CalendarLocale $locale): string
    {
        if ($events === []) {
            return '<ol class="gt-calendar__events" aria-label="' . Escaper::attribute(CalendarText::dateLabel($day, $locale)) . '"></ol>';
        }

        $html = '<ol class="gt-calendar__events" aria-label="' . Escaper::attribute(CalendarText::dateLabel($day, $locale)) . '">';
        foreach ($events as $event) {
            $start = $event->startsAt->setTimezone($day->getTimezone());
            $continuation = $start->format('Y-m-d') !== $day->format('Y-m-d');
            $timeLabel = $event->allDay
                ? CalendarText::text($locale, 'allDay')
                : ($continuation ? CalendarText::text($locale, 'continued') : $start->format('H:i'));
            $html .= '<li class="gt-calendar__event">';
            if ($timeLabel !== '') {
                $html .= '<time class="gt-calendar__event-time" datetime="' . Escaper::attribute($start->format(DateTimeImmutable::ATOM)) . '">'
                    . Escaper::text($timeLabel) . '</time>';
            }
            if ($event->href === null) {
                $html .= '<span class="gt-calendar__event-title">' . Escaper::text($event->title) . '</span>';
            } else {
                $html .= '<a class="gt-calendar__event-title" href="' . Escaper::attribute($event->href) . '">'
                    . Escaper::text($event->title) . '</a>';
            }
            $html .= '</li>';
        }
        $html .= '</ol>';

        return $html;
    }

    /** @param list<CalendarEvent> $events */
    private static function agendaItem(
        DateTimeImmutable $day,
        array $events,
        DateTimeImmutable $today,
        CalendarLocale $locale,
    ): string {
        $isToday = $day->format('Y-m-d') === $today->format('Y-m-d');
        $classes = 'gt-calendar__agenda-day' . ($isToday ? ' is-today' : '');
        $html = '<li class="' . $classes . '"><h3><time datetime="' . Escaper::attribute($day->format('Y-m-d')) . '"'
            . ($isToday ? ' aria-current="date"' : '') . '>' . Escaper::text(CalendarText::dateLabel($day, $locale))
            . '</time></h3>' . self::eventList($events, $day, $locale) . '</li>';

        return $html;
    }

    private static function title(DateTimeImmutable $date, CalendarMode $mode, CalendarLocale $locale): string
    {
        if ($mode === CalendarMode::Month) {
            return CalendarText::monthLabel($date, $locale);
        }
        if ($mode === CalendarMode::Agenda) {
            return CalendarText::dateLabel($date, $locale);
        }

        $start = $date->modify('-' . (int) $date->format('w') . ' days');
        $end = $start->modify('+6 days');

        return CalendarText::dateLabel($start, $locale) . ' – ' . CalendarText::dateLabel($end, $locale);
    }

    /** @param list<CalendarFilter> $filters */
    private static function url(
        string $action,
        DateTimeImmutable $date,
        CalendarMode $mode,
        array $filters,
    ): string {
        $query = ['date' => $date->format('Y-m-d'), 'view' => $mode->value];
        foreach ($filters as $filter) {
            if ($filter->selected !== null) {
                $query[$filter->name] = $filter->selected;
            }
        }

        return $action . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
}
