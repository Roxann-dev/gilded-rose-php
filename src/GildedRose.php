<?php

declare(strict_types=1);

namespace GildedRose;

final class GildedRose
{
    private const AGED_BRIE = 'Aged Brie';
    private const SULFURAS = 'Sulfuras, Hand of Ragnaros';
    private const BACKSTAGE_PASSES = 'Backstage passes to a TAFKAL80ETC concert';

    private const MIN_QUALITY = 0;
    private const MAX_QUALITY = 50;
    private const BACKSTAGE_DOUBLE_INCREASE_THRESHOLD = 11;
    private const BACKSTAGE_TRIPLE_INCREASE_THRESHOLD = 6;

    /**
     * @param Item[] $items
     */
    public function __construct(
        private array $items
    ) {
    }

    public function updateQuality(): void
    {
        foreach ($this->items as $item) {
            if (!self::isAgedBrie($item) && !self::isBackstagePasses($item)) {
                if (!self::isSulfuras($item)) {
                    self::decreaseQuality($item);
                }
            } else {
                self::increaseQuality($item);

                if (self::isBackstagePasses($item)) {
                    if ($item->sellIn < self::BACKSTAGE_DOUBLE_INCREASE_THRESHOLD) {
                        self::increaseQuality($item);
                    }

                    if ($item->sellIn < self::BACKSTAGE_TRIPLE_INCREASE_THRESHOLD) {
                        self::increaseQuality($item);
                    }
                }
            }

            if (!self::isSulfuras($item)) {
                $item->sellIn = $item->sellIn - 1;
            }

            if (self::isExpired($item)) {
                if (!self::isAgedBrie($item)) {
                    if (!self::isBackstagePasses($item)) {
                        if (!self::isSulfuras($item)) {
                            self::decreaseQuality($item);
                        }
                    } else {
                        $item->quality = self::MIN_QUALITY;
                    }
                } else {
                    self::increaseQuality($item);
                }
            }
        }
    }

    private static function isAgedBrie(Item $item): bool
    {
        return $item->name === self::AGED_BRIE;
    }

    private static function isSulfuras(Item $item): bool
    {
        return $item->name === self::SULFURAS;
    }

    private static function isBackstagePasses(Item $item): bool
    {
        return $item->name === self::BACKSTAGE_PASSES;
    }

    private static function isExpired(Item $item): bool
    {
        return $item->sellIn < 0;
    }

    private static function increaseQuality(Item $item): void
    {
        if ($item->quality < self::MAX_QUALITY) {
            $item->quality = $item->quality + 1;
        }
    }

    private static function decreaseQuality(Item $item): void
    {
        if ($item->quality > self::MIN_QUALITY) {
            $item->quality = $item->quality - 1;
        }
    }
}
