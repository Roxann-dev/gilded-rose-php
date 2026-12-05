<?php

declare(strict_types=1);

namespace GildedRose;

/**
 * Template of a daily update: the quality changes, the sell-in date decreases,
 * then an expired item gets a second quality adjustment.
 * Subclasses only define how their quality evolves.
 */
abstract class BaseItemUpdater implements ItemUpdater
{
    private const MIN_QUALITY = 0;
    private const MAX_QUALITY = 50;

    public function update(Item $item): void
    {
        $this->updateQualityForTheDay($item);
        $item->sellIn = $item->sellIn - 1;

        if (self::isExpired($item)) {
            $this->updateQualityOnceExpired($item);
        }
    }

    abstract protected function updateQualityForTheDay(Item $item): void;

    abstract protected function updateQualityOnceExpired(Item $item): void;

    protected static function increaseQuality(Item $item): void
    {
        if ($item->quality < self::MAX_QUALITY) {
            $item->quality = $item->quality + 1;
        }
    }

    protected static function decreaseQuality(Item $item, int $amount): void
    {
        if ($item->quality > self::MIN_QUALITY) {
            $item->quality = max(self::MIN_QUALITY, $item->quality - $amount);
        }
    }

    protected static function resetQuality(Item $item): void
    {
        $item->quality = self::MIN_QUALITY;
    }

    private static function isExpired(Item $item): bool
    {
        return $item->sellIn < 0;
    }
}
