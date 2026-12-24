<?php

declare(strict_types=1);

namespace GouveaTech\Calendar\Tests;

use DateTimeImmutable;
use GouveaTech\Assets\AssetCompiler;
use GouveaTech\Calendar\CalendarEvent;
use GouveaTech\Calendar\CalendarFilter;
use GouveaTech\Calendar\CalendarLocale;
use GouveaTech\Calendar\CalendarMode;
use GouveaTech\Calendar\CalendarView;
use GouveaTech\Calendar\Integration\Assets\CalendarAssets;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Throwable;

final class CalendarViewTest extends TestCase
{
    public function testMonthViewUsesFrameAndResponsiveAccessibleGrid(): void
    {
        $html = $this->render([
            new CalendarEvent('event-1', 'Planejamento', new DateTimeImmutable('2026-12-12 09:30:00 America/Sao_Paulo'), href: '/events/1'),
        ], new DateTimeImmutable('2026-12-01 America/Sao_Paulo'));
        $markup = $html->toString();

        self::assertStringContainsString('data-gt-frame="calendar"', $markup);
        self::assertStringContainsString('data-gt-history="advance"', $markup);
        self::assertStringContainsString('aria-label="Calendário"', $markup);
        self::assertStringContainsString('role="table"', $markup);
        self::assertSame(35, substr_count($markup, ' role="cell"'));
        self::assertStringContainsString('class="gt-calendar__month-agenda"', $markup);
        self::assertStringContainsString('href="/calendar?date=2026-11-01&amp;view=month"', $markup);
        self::assertStringContainsString('Planejamento', $markup);
    }

    public function testWeekAndAgendaViewsRenderTheirDateRangesWithoutJavaScript(): void
    {
        $event = new CalendarEvent('event-1', 'Consulta', new DateTimeImmutable('2026-12-24 10:00:00 America/Sao_Paulo'));
        $week = $this->render([$event], new DateTimeImmutable('2026-12-24 America/Sao_Paulo'), CalendarMode::Week)->toString();
        $agenda = $this->render([$event], new DateTimeImmutable('2026-12-24 America/Sao_Paulo'), CalendarMode::Agenda)->toString();

        self::assertSame(7, substr_count($week, 'class="gt-calendar__week-day"'));
        self::assertStringContainsString('Consulta', $week);
        self::assertStringContainsString('Consulta', $agenda);
        self::assertStringContainsString('href="/calendar?date=2026-12-24&amp;view=agenda"', $agenda);
        self::assertStringNotContainsString('<script', strtolower($week . $agenda));
        self::assertStringNotContainsString('onclick=', strtolower($week . $agenda));
    }

    public function testFiltersApplyServerSideAndSurviveNavigation(): void
    {
        $filters = [new CalendarFilter('team', 'Equipe', ['design' => 'Design', 'ops' => 'Operações'], 'design')];
        $events = [
            new CalendarEvent('event-design', 'Revisão de interface', new DateTimeImmutable('2026-12-12 09:00:00'), facets: ['team' => 'design']),
            new CalendarEvent('event-ops', 'Rotina interna', new DateTimeImmutable('2026-12-12 11:00:00'), facets: ['team' => 'ops']),
        ];
        $markup = $this->render($events, new DateTimeImmutable('2026-12-01'), filters: $filters)->toString();

        self::assertStringContainsString('Revisão de interface', $markup);
        self::assertStringNotContainsString('Rotina interna', $markup);
        self::assertStringContainsString('name="team"', $markup);
        self::assertStringContainsString('selected>Design</option>', $markup);
        self::assertStringContainsString('&amp;team=design', $markup);
        self::assertStringContainsString('Limpar filtros', $markup);
    }

    public function testNumericFilterValuesRemainSelectable(): void
    {
        $filter = new CalendarFilter('status', 'Status', ['1' => 'Aberto', '2' => 'Fechado'], '1');
        $markup = $this->render([], new DateTimeImmutable('2026-12-01'), filters: [$filter])->toString();

        self::assertStringContainsString('<option value="1" selected>Aberto</option>', $markup);
        self::assertStringContainsString('<option value="2">Fechado</option>', $markup);
    }

    public function testEnglishLocaleAlsoLocalizesFrameStatusText(): void
    {
        $markup = $this->render([], new DateTimeImmutable('2026-12-01'), locale: CalendarLocale::EnglishUnitedStates)->toString();

        self::assertStringContainsString('aria-label="Calendar"', $markup);
        self::assertStringContainsString('data-gt-loading-label="Loading…"', $markup);
        self::assertStringContainsString('data-gt-error-label="This content could not be updated."', $markup);
    }

    public function testEscapesEventTextAndRejectsRemoteOrDangerousUrls(): void
    {
        $markup = $this->render([
            new CalendarEvent('event-1', '<img src=x onerror=alert(1)> & agenda', new DateTimeImmutable('2026-12-12 09:30:00')),
        ], new DateTimeImmutable('2026-12-01'))->toString();

        self::assertStringNotContainsString('<img', $markup);
        self::assertStringContainsString('&lt;img', $markup);
        self::assertStringContainsString('&amp; agenda', $markup);

        try {
            new CalendarEvent('remote', 'Remote', new DateTimeImmutable('2026-12-12'), href: 'https://example.test/event');
            self::fail('A cross-origin event link was accepted.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(Throwable::class);
        new CalendarEvent('dangerous', 'Dangerous', new DateTimeImmutable('2026-12-12'), href: 'javascript:alert(1)');
    }

    public function testSpanningEventsUseExclusiveEndAndRenderOnEachVisibleDay(): void
    {
        $event = new CalendarEvent(
            'multi-day',
            'Congresso',
            new DateTimeImmutable('2026-12-02 14:00:00 America/Sao_Paulo'),
            new DateTimeImmutable('2026-12-04 00:00:00 America/Sao_Paulo'),
        );
        $month = $this->render([$event], new DateTimeImmutable('2026-12-01 America/Sao_Paulo'))->toString();
        $lastDay = $this->render([$event], new DateTimeImmutable('2026-12-04 America/Sao_Paulo'), CalendarMode::Agenda)->toString();

        // Each rendered day is present once in the desktop grid and once in the mobile agenda fallback.
        self::assertSame(4, substr_count($month, 'Congresso'));
        self::assertStringContainsString('Continua', $month);
        self::assertStringNotContainsString('Congresso', $lastDay);
    }

    public function testRejectsInvalidCollectionsAndConfiguration(): void
    {
        $view = new CalendarView();
        $date = new DateTimeImmutable('2026-12-01');
        foreach ([
            static fn () => $view->render([0 => new CalendarEvent('event', 'Evento', $date)], $date),
            static fn () => $view->render([new \stdClass()], $date),
            static fn () => $view->render([], $date, action: 'https://example.test/calendar'),
            static fn () => new CalendarFilter('date', 'Data', ['today' => 'Hoje']),
            static fn () => new CalendarFilter('team', 'Equipe', ['design' => 'Design'], 'unknown'),
        ] as $invalidCall) {
            try {
                $invalidCall();
                self::fail('An invalid calendar input was accepted.');
            } catch (Throwable) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testAssetsIntegrationCompilesTheDeclaredStylesheet(): void
    {
        $build = (new AssetCompiler(CalendarAssets::sourceRoot()))->compile(CalendarAssets::catalog());
        $asset = $build->get('gouveatech-calendar/calendar.css');

        self::assertSame('css', $asset->record->extension);
        self::assertSame(hash('sha256', $asset->content()), $asset->record->sha256);
        self::assertStringContainsString('@media (max-width: 760px)', $asset->content());
    }

    /** @param list<CalendarEvent> $events
     *  @param list<CalendarFilter> $filters
     */
    private function render(
        array $events,
        DateTimeImmutable $date,
        CalendarMode $mode = CalendarMode::Month,
        array $filters = [],
        CalendarLocale $locale = CalendarLocale::PortugueseBrazil,
    ): \GouveaTech\Ui\Html\TrustedHtml {
        return (new CalendarView())->render($events, $date, $mode, filters: $filters, today: new DateTimeImmutable('2026-12-24', $date->getTimezone()), locale: $locale);
    }
}
