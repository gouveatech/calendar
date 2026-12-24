<?php

declare(strict_types=1);

namespace GouveaTech\Calendar;

use InvalidArgumentException;
use GouveaTech\Calendar\Internal\CalendarText;

/** A server-applied, single-select filter rendered as an ordinary GET form. */
final class CalendarFilter
{
    /** @var array<array-key, string> */
    public readonly array $options;

    /** @param array<array-key, mixed> $options Safe option values mapped to visible labels. */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        array $options,
        public readonly ?string $selected = null,
    ) {
        if (!CalendarText::isFilterName($name) || in_array($name, ['date', 'view'], true)) {
            throw new InvalidArgumentException('Calendar filter names must be safe and cannot be date or view.');
        }
        CalendarText::assertVisible($label, 200, 'Calendar filter labels', false);
        if ($options === [] || count($options) > 50) {
            throw new InvalidArgumentException('A calendar filter needs between one and fifty options.');
        }

        $checked = [];
        foreach ($options as $value => $optionLabel) {
            if (!is_string($optionLabel)) {
                throw new InvalidArgumentException('Calendar filter options need safe string values and labels.');
            }
            $normalizedValue = (string) $value;
            if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,79}\z/D', $normalizedValue) !== 1) {
                throw new InvalidArgumentException('Calendar filter options need safe string values and labels.');
            }
            CalendarText::assertVisible($optionLabel, 200, 'Calendar filter option labels', false);
            $checked[$normalizedValue] = $optionLabel;
        }
        if ($selected !== null && !array_key_exists($selected, $checked)) {
            throw new InvalidArgumentException('The selected calendar filter value must be one of its options.');
        }
        $this->options = $checked;
    }

    public function accepts(CalendarEvent $event): bool
    {
        return $this->selected === null || ($event->facets[$this->name] ?? null) === $this->selected;
    }
}
