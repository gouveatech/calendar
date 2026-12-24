<?php

declare(strict_types=1);

namespace GouveaTech\Calendar\Tests;

use DateTimeImmutable;
use DateTimeZone;
use GouveaTech\Calendar\CalendarEvent;
use GouveaTech\Calendar\CalendarFilter;
use GouveaTech\Calendar\CalendarLocale;
use GouveaTech\Calendar\CalendarMode;
use GouveaTech\Calendar\CalendarView;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/** Regressions for the independent P2 audit (GT-FRAMEWORK-061). */
final class AuditRegressionTest extends TestCase
{
    /** D1: a day whose midnight is skipped by DST must still end at the next calendar midnight. */
    public function testDstStartingAtMidnightDoesNotLeakEventsIntoThePreviousDay(): void
    {
        foreach ([['America/Santiago', '2026-09-06', '2026-09-07'], ['America/Sao_Paulo', '2018-11-04', '2018-11-05']] as [$zone, $dstDay, $nextDay]) {
            $tz = new DateTimeZone($zone);
            $event = new CalendarEvent('early', 'Early event', new DateTimeImmutable($nextDay . ' 00:10', $tz), new DateTimeImmutable($nextDay . ' 00:50', $tz));
            $week = (new CalendarView())->render([$event], new DateTimeImmutable($dstDay, $tz), CalendarMode::Week)->toString();
            $agenda = (new CalendarView())->render([$event], new DateTimeImmutable($dstDay, $tz), CalendarMode::Agenda)->toString();

            self::assertSame([$nextDay => ['Early event']], $this->eventsByDay($week), $zone);
            self::assertStringNotContainsString('Early event', $agenda, $zone);
        }
    }

    /** D2: all-day events are calendar dates and must not shift when viewed in another timezone. */
    public function testAllDayEventsKeepTheirCalendarDatesAcrossTimezones(): void
    {
        $utc = new DateTimeZone('UTC');
        $holiday = new CalendarEvent('holiday', 'Holiday', new DateTimeImmutable('2026-12-25 00:00', $utc), new DateTimeImmutable('2026-12-26 00:00', $utc), allDay: true);
        $trip = new CalendarEvent('trip', 'Trip', new DateTimeImmutable('2026-12-21', $utc), new DateTimeImmutable('2026-12-23 12:00', $utc), allDay: true);
        $single = new CalendarEvent('single', 'Single', new DateTimeImmutable('2026-12-26', $utc), allDay: true);
        $markup = (new CalendarView())->render([$holiday, $trip, $single], new DateTimeImmutable('2026-12-24', new DateTimeZone('America/Sao_Paulo')), CalendarMode::Week)->toString();

        self::assertSame([
            '2026-12-21' => ['Trip'],
            '2026-12-22' => ['Trip'],
            '2026-12-23' => ['Trip'],
            '2026-12-25' => ['Holiday'],
            '2026-12-26' => ['Single'],
        ], $this->eventsByDay($markup));
        self::assertStringContainsString('datetime="2026-12-25">Dia inteiro</time>', $markup);
        self::assertStringNotContainsString('2026-12-24T21:00', $markup);
    }

    /** D3: two calendars with filters on one page need distinct control ids. */
    public function testFilterControlIdsAreScopedToTheFrame(): void
    {
        $filters = [new CalendarFilter('team', 'Team', ['a' => 'A'])];
        $first = (new CalendarView())->render([], new DateTimeImmutable('2026-01-01'), frameId: 'cal-a', filters: $filters)->toString();
        $second = (new CalendarView())->render([], new DateTimeImmutable('2026-01-01'), frameId: 'cal-b', filters: $filters)->toString();

        self::assertStringContainsString('for="cal-a-filter-team"', $first);
        self::assertStringContainsString('id="cal-b-filter-team"', $second);
        preg_match_all('/ id="([^"]+)"/', $first . $second, $ids);
        self::assertSame(array_unique($ids[1]), $ids[1]);
    }

    /** D4: en-US uses 12-hour clock labels; pt-BR keeps 24-hour labels. */
    public function testEventTimesFollowTheLocaleClockConvention(): void
    {
        $event = new CalendarEvent('e', 'Meeting', new DateTimeImmutable('2026-03-10 15:05'));
        $english = (new CalendarView())->render([$event], new DateTimeImmutable('2026-03-10'), CalendarMode::Agenda, locale: CalendarLocale::EnglishUnitedStates)->toString();
        $portuguese = (new CalendarView())->render([$event], new DateTimeImmutable('2026-03-10'), CalendarMode::Agenda)->toString();

        self::assertStringContainsString('>3:05 PM</time>', $english);
        self::assertStringContainsString('>15:05</time>', $portuguese);
    }

    /** D5: C1 control characters are rejected like C0 controls. */
    public function testC1ControlCharactersAreRejected(): void
    {
        foreach (["Title\u{0085}", "Title\u{009B}x", "\u{0080}Title"] as $title) {
            try {
                new CalendarEvent('e', $title, new DateTimeImmutable('2026-01-01'));
                self::fail('A C1 control character was accepted.');
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
        $this->expectException(InvalidArgumentException::class);
        new CalendarFilter('team', "Team\u{009C}", ['a' => 'A']);
    }

    /** D6: navigation never emits dates outside the four-digit range applications parse back. */
    public function testNavigationStaysWithinTheFourDigitYearRange(): void
    {
        $last = (new CalendarView())->render([], new DateTimeImmutable('9999-12-15'), today: new DateTimeImmutable('2026-01-01'))->toString();
        $first = (new CalendarView())->render([], new DateTimeImmutable('0001-01-03'), CalendarMode::Agenda, today: new DateTimeImmutable('2026-01-01'))->toString();

        self::assertStringNotContainsString('date=10000', $last);
        self::assertStringContainsString('aria-disabled="true" aria-label="Próximo período"', $last);
        self::assertStringContainsString('date=9999-11-01', $last);
        self::assertStringContainsString('date=0001-01-02', $first);
        self::assertStringNotContainsString('date=0000', $first);
    }

    /** D7: per-day caps bound markup amplification and link the remainder to the day agenda. */
    public function testBusyDaysAreCappedWithAnAccessibleLinkToTheDayAgenda(): void
    {
        $filters = [new CalendarFilter('team', 'Team', ['ops' => 'Ops'], 'ops')];
        $events = [];
        for ($index = 0; $index < 12; $index++) {
            $events[] = new CalendarEvent('e' . $index, 'Busy ' . $index, new DateTimeImmutable(sprintf('2026-05-05 %02d:00', $index + 8)), facets: ['team' => 'ops']);
        }
        $view = new CalendarView();
        $month = $view->render($events, new DateTimeImmutable('2026-05-05'), filters: $filters)->toString();
        $week = $view->render($events, new DateTimeImmutable('2026-05-05'), CalendarMode::Week, filters: $filters)->toString();
        $agenda = $view->render($events, new DateTimeImmutable('2026-05-05'), CalendarMode::Agenda, filters: $filters)->toString();

        // Month grid and mobile month agenda each list three events and link the other nine.
        self::assertSame(2 * CalendarView::MONTH_EVENTS_PER_DAY, substr_count($month, 'class="gt-calendar__event"'));
        self::assertSame(2, substr_count($month, '>+9 mais</a>'));
        self::assertStringContainsString('href="/calendar?date=2026-05-05&amp;view=agenda&amp;team=ops" aria-label="+9 mais: terça-feira, 5 de maio de 2026"', $month);
        self::assertSame(CalendarView::WEEK_EVENTS_PER_DAY, substr_count($week, 'class="gt-calendar__event"'));
        self::assertStringContainsString('>+2 mais</a>', $week);
        self::assertSame(12, substr_count($agenda, 'class="gt-calendar__event"'));
        self::assertStringNotContainsString('gt-calendar__more', $agenda);
    }

    /** D8: only linked event titles look like links; plain titles are not underlined. */
    public function testOnlyLinkedEventTitlesAreUnderlined(): void
    {
        $css = (string) file_get_contents(dirname(__DIR__) . '/resources/calendar.css');
        if (preg_match('/(?:^|\n)\.gt-calendar__event-title \{([^}]*)\}/', $css, $plain) !== 1
            || preg_match('/(?:^|\n)a\.gt-calendar__event-title \{([^}]*)\}/', $css, $linked) !== 1
        ) {
            self::fail('The plain and linked event title rules must both exist.');
        }

        self::assertStringNotContainsString('underline', $plain[1]);
        self::assertStringContainsString('text-decoration: underline', $linked[1]);
    }

    public function testAdversarialMaximumInputStaysBoundedInMonthAndWeek(): void
    {
        $events = [];
        for ($index = 0; $index < CalendarView::MAX_EVENTS; $index++) {
            $events[] = new CalendarEvent('e' . $index, str_repeat('"', 500), new DateTimeImmutable('2026-01-01'), new DateTimeImmutable('2026-03-01'), href: '/' . str_repeat('&', 2047));
        }
        $view = new CalendarView();

        self::assertLessThan(4 * 1024 * 1024, strlen($view->render($events, new DateTimeImmutable('2026-01-15'))->toString()));
        self::assertLessThan(2 * 1024 * 1024, strlen($view->render($events, new DateTimeImmutable('2026-01-15'), CalendarMode::Week)->toString()));
    }

    public function testMonthLengthsLeapYearsAndYearTransitions(): void
    {
        $view = new CalendarView();
        foreach (['2024-02-10' => [29, 35], '2026-02-01' => [28, 35], '2026-04-10' => [30, 35], '2026-08-01' => [31, 42], '2100-02-01' => [28, 35]] as $date => [$days, $cells]) {
            $markup = $view->render([], new DateTimeImmutable($date), today: new DateTimeImmutable('2000-01-01'))->toString();
            self::assertSame($days, preg_match_all('/class="gt-calendar__day" role="cell"/', $markup), $date);
            self::assertSame($cells, substr_count($markup, 'role="cell"'), $date);
        }
        $december = $view->render([], new DateTimeImmutable('2026-12-31'), CalendarMode::Week)->toString();
        self::assertStringContainsString('domingo, 27 de dezembro de 2026 – sábado, 2 de janeiro de 2027', $december);
        self::assertStringContainsString('date=2027-01-07&amp;view=week', $december);
    }

    public function testOverlappingAndSimultaneousEventsKeepADeterministicOrder(): void
    {
        $utc = new DateTimeZone('UTC');
        $events = [
            new CalendarEvent('z', 'Z ten', new DateTimeImmutable('2026-05-05 10:00', $utc)),
            new CalendarEvent('a', 'A ten', new DateTimeImmutable('2026-05-05 10:00', $utc)),
            new CalendarEvent('m', 'Multi', new DateTimeImmutable('2026-05-04 20:00', $utc), new DateTimeImmutable('2026-05-05 12:00', $utc)),
            new CalendarEvent('x', 'Ends at midnight', new DateTimeImmutable('2026-05-04 23:00', $utc), new DateTimeImmutable('2026-05-05 00:00', $utc)),
        ];
        $markup = (new CalendarView())->render($events, new DateTimeImmutable('2026-05-05', $utc), CalendarMode::Agenda)->toString();

        self::assertSame(['Multi', 'A ten', 'Z ten'], $this->titles($markup));
        self::assertStringContainsString('>Continua</time>', $markup);
    }

    /** @return list<string> */
    private function titles(string $markup): array
    {
        preg_match_all('/class="gt-calendar__event-title"[^>]*>([^<]*)</', $markup, $titles);

        return $titles[1];
    }

    /** @return array<string, list<string>> */
    private function eventsByDay(string $markup): array
    {
        $result = [];
        preg_match_all('#<time datetime="(\d{4}-\d{2}-\d{2})"[^>]*>[^<]*</time></h3><ol class="gt-calendar__events"[^>]*>(.*?)</ol>#s', $markup, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            preg_match_all('/class="gt-calendar__event-title"[^>]*>([^<]*)</', $match[2], $titles);
            if ($titles[1] !== []) {
                $result[$match[1]] = $titles[1];
            }
        }

        return $result;
    }
}
