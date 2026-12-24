<?php

declare(strict_types=1);

namespace GouveaTech\Calendar;

use DateTimeImmutable;
use InvalidArgumentException;
use GouveaTech\Calendar\Internal\CalendarText;
use GouveaTech\Ui\Html\UrlPolicy;

/** Immutable event data. End times are exclusive when an event spans multiple calendar days. */
final class CalendarEvent
{
    /** @var array<string, string> */
    public readonly array $facets;

    /** @param array<array-key, mixed> $facets Exact filter values keyed by CalendarFilter name. */
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly DateTimeImmutable $startsAt,
        public readonly ?DateTimeImmutable $endsAt = null,
        public readonly bool $allDay = false,
        public readonly ?string $href = null,
        array $facets = [],
    ) {
        CalendarText::assertVisible($id, 128, 'Event ids', false);
        CalendarText::assertVisible($title, 500, 'Event titles', false);
        if ($endsAt !== null && $endsAt <= $startsAt) {
            throw new InvalidArgumentException('An event end must be after its start.');
        }
        if ($href !== null) {
            self::assertLocalHref($href);
        }

        if (count($facets) > 8) {
            throw new InvalidArgumentException('An event can contain at most eight filter facets.');
        }
        $checked = [];
        foreach ($facets as $name => $value) {
            if (!is_string($name) || !CalendarText::isFilterName($name) || !is_string($value)) {
                throw new InvalidArgumentException('Event facets must be strings keyed by a safe filter name.');
            }
            CalendarText::assertVisible($value, 80, 'Event facet values', false);
            $checked[$name] = $value;
        }
        ksort($checked, SORT_STRING);
        $this->facets = $checked;
    }

    private static function assertLocalHref(string $href): void
    {
        UrlPolicy::assertAllowed($href);
        if (!str_starts_with($href, '/') || str_starts_with($href, '//')) {
            throw new InvalidArgumentException('Event links must be same-origin absolute paths.');
        }
    }
}
