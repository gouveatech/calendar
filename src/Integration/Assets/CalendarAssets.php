<?php

declare(strict_types=1);

namespace GouveaTech\Calendar\Integration\Assets;

use GouveaTech\Assets\AssetCatalog;
use GouveaTech\Assets\AssetDefinition;
use GouveaTech\Assets\AssetType;
use GouveaTech\Calendar\CalendarResources;

/** Registers the calendar stylesheet for hashed publication through gouveatech/assets. */
final class CalendarAssets
{
    private function __construct()
    {
    }

    public static function sourceRoot(): string
    {
        return CalendarResources::root();
    }

    /** @return list<AssetDefinition> */
    public static function definitions(string $prefix = 'gouveatech-calendar', bool $minify = false): array
    {
        AssetDefinition::assertName($prefix);

        return [new AssetDefinition($prefix . '/calendar.css', CalendarResources::STYLESHEET, AssetType::Stylesheet, [], $minify)];
    }

    public static function catalog(string $prefix = 'gouveatech-calendar', bool $minify = false): AssetCatalog
    {
        $catalog = new AssetCatalog();
        foreach (self::definitions($prefix, $minify) as $definition) {
            $catalog->add($definition);
        }

        return $catalog;
    }
}
