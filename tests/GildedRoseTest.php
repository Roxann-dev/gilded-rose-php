<?php

declare(strict_types=1);

namespace Tests;

use GildedRose\GildedRose;
use GildedRose\Item;
use PHPUnit\Framework\TestCase;

/**
 * Characterization tests: they freeze the current behavior of GildedRose::updateQuality()
 * so that it can be refactored without regressions.
 */
class GildedRoseTest extends TestCase
{
    private const AGED_BRIE = 'Aged Brie';
    private const SULFURAS = 'Sulfuras, Hand of Ragnaros';
    private const BACKSTAGE = 'Backstage passes to a TAFKAL80ETC concert';
    private const CONJURED = 'Conjured Mana Cake';
    private const NORMAL = '+5 Dexterity Vest';

    private static function updateOnce(string $name, int $sellIn, int $quality): Item
    {
        $item = new Item($name, $sellIn, $quality);
        (new GildedRose([$item]))->updateQuality();

        return $item;
    }

    private static function assertState(Item $item, int $expectedSellIn, int $expectedQuality): void
    {
        self::assertSame($expectedSellIn, $item->sellIn, 'sellIn');
        self::assertSame($expectedQuality, $item->quality, 'quality');
    }

    // --- Normal item ---

    public function testNormalItemLosesOneQualityAndOneSellInPerDay(): void
    {
        self::assertState(self::updateOnce(self::NORMAL, 10, 20), 9, 19);
    }

    public function testNormalItemLosesTwoQualityOncePastSellByDate(): void
    {
        self::assertState(self::updateOnce(self::NORMAL, 0, 20), -1, 18);
    }

    public function testNormalItemKeepsDegradingTwiceAsFastWhenAlreadyExpired(): void
    {
        self::assertState(self::updateOnce(self::NORMAL, -5, 20), -6, 18);
    }

    public function testNormalItemQualityIsNeverNegative(): void
    {
        self::assertState(self::updateOnce(self::NORMAL, 5, 0), 4, 0);
    }

    public function testExpiredNormalItemQualityIsNeverNegative(): void
    {
        self::assertState(self::updateOnce(self::NORMAL, 0, 1), -1, 0);
        self::assertState(self::updateOnce(self::NORMAL, -1, 0), -2, 0);
    }

    // --- Aged Brie ---

    public function testAgedBrieGainsOneQualityPerDay(): void
    {
        self::assertState(self::updateOnce(self::AGED_BRIE, 5, 10), 4, 11);
    }

    public function testAgedBrieGainsTwoQualityOncePastSellByDate(): void
    {
        self::assertState(self::updateOnce(self::AGED_BRIE, 0, 10), -1, 12);
    }

    public function testAgedBrieQualityNeverExceedsFifty(): void
    {
        self::assertState(self::updateOnce(self::AGED_BRIE, 5, 50), 4, 50);
    }

    public function testExpiredAgedBrieQualityNeverExceedsFifty(): void
    {
        self::assertState(self::updateOnce(self::AGED_BRIE, 0, 49), -1, 50);
        self::assertState(self::updateOnce(self::AGED_BRIE, -1, 50), -2, 50);
    }

    // --- Sulfuras ---

    public function testSulfurasNeverChanges(): void
    {
        self::assertState(self::updateOnce(self::SULFURAS, 0, 80), 0, 80);
    }

    public function testSulfurasNeverChangesEvenWithNegativeSellIn(): void
    {
        self::assertState(self::updateOnce(self::SULFURAS, -1, 80), -1, 80);
    }

    // --- Backstage passes ---

    public function testBackstagePassGainsOneQualityWhenMoreThanTenDaysLeft(): void
    {
        self::assertState(self::updateOnce(self::BACKSTAGE, 15, 20), 14, 21);
        self::assertState(self::updateOnce(self::BACKSTAGE, 11, 20), 10, 21);
    }

    public function testBackstagePassGainsTwoQualityWhenTenDaysOrLess(): void
    {
        self::assertState(self::updateOnce(self::BACKSTAGE, 10, 20), 9, 22);
        self::assertState(self::updateOnce(self::BACKSTAGE, 6, 20), 5, 22);
    }

    public function testBackstagePassGainsThreeQualityWhenFiveDaysOrLess(): void
    {
        self::assertState(self::updateOnce(self::BACKSTAGE, 5, 20), 4, 23);
        self::assertState(self::updateOnce(self::BACKSTAGE, 1, 20), 0, 23);
    }

    public function testBackstagePassDropsToZeroAfterTheConcert(): void
    {
        self::assertState(self::updateOnce(self::BACKSTAGE, 0, 20), -1, 0);
        self::assertState(self::updateOnce(self::BACKSTAGE, -1, 20), -2, 0);
    }

    public function testBackstagePassQualityNeverExceedsFifty(): void
    {
        self::assertState(self::updateOnce(self::BACKSTAGE, 15, 50), 14, 50);
        self::assertState(self::updateOnce(self::BACKSTAGE, 10, 49), 9, 50);
        self::assertState(self::updateOnce(self::BACKSTAGE, 5, 48), 4, 50);
    }

    // --- Out-of-range quality is preserved as-is ---

    public function testAgedBrieAboveMaxQualityIsLeftUnchanged(): void
    {
        self::assertState(self::updateOnce(self::AGED_BRIE, 5, 51), 4, 51);
    }

    public function testBackstagePassAboveMaxQualityIsLeftUnchanged(): void
    {
        self::assertState(self::updateOnce(self::BACKSTAGE, 5, 51), 4, 51);
    }

    public function testExpiredBackstagePassAboveMaxQualityDropsToZero(): void
    {
        self::assertState(self::updateOnce(self::BACKSTAGE, 0, 51), -1, 0);
    }

    public function testNormalItemWithNegativeQualityIsLeftUnchanged(): void
    {
        self::assertState(self::updateOnce(self::NORMAL, 5, -1), 4, -1);
    }

    public function testExpiredNormalItemWithNegativeQualityIsLeftUnchanged(): void
    {
        self::assertState(self::updateOnce(self::NORMAL, 0, -1), -1, -1);
    }

    // --- Conjured items ---

    public function testConjuredItemLosesTwoQualityPerDay(): void
    {
        self::assertState(self::updateOnce(self::CONJURED, 10, 20), 9, 18);
    }

    public function testConjuredItemLosesFourQualityOncePastSellByDate(): void
    {
        self::assertState(self::updateOnce(self::CONJURED, 0, 20), -1, 16);
        self::assertState(self::updateOnce(self::CONJURED, -3, 20), -4, 16);
    }

    public function testConjuredItemQualityIsNeverNegative(): void
    {
        self::assertState(self::updateOnce(self::CONJURED, 5, 1), 4, 0);
        self::assertState(self::updateOnce(self::CONJURED, 5, 0), 4, 0);
        self::assertState(self::updateOnce(self::CONJURED, 0, 3), -1, 0);
    }

    public function testAnyItemWhoseNameStartsWithConjuredIsConjured(): void
    {
        self::assertState(self::updateOnce('Conjured Elixir of the Mongoose', 5, 10), 4, 8);
    }

    // --- Several items / several days ---

    public function testEachItemOfTheInventoryIsUpdatedIndependently(): void
    {
        $items = [
            new Item(self::NORMAL, 10, 20),
            new Item(self::AGED_BRIE, 2, 0),
            new Item(self::SULFURAS, 0, 80),
        ];
        (new GildedRose($items))->updateQuality();

        self::assertState($items[0], 9, 19);
        self::assertState($items[1], 1, 1);
        self::assertState($items[2], 0, 80);
    }

    public function testNormalItemDegradesOverSeveralDaysAcrossTheSellByDate(): void
    {
        $item = new Item(self::NORMAL, 2, 10);
        $app = new GildedRose([$item]);

        $app->updateQuality(); // 1, 9
        $app->updateQuality(); // 0, 8
        self::assertState($item, 0, 8);

        $app->updateQuality(); // -1, 6
        self::assertState($item, -1, 6);
    }

    public function testEmptyInventoryIsSupported(): void
    {
        $this->expectNotToPerformAssertions();

        (new GildedRose([]))->updateQuality();
    }

    // --- Invalid input is reported, not hidden ---

    public function testNullInventoryIsRejectedAtConstruction(): void
    {
        $this->expectException(\TypeError::class);

        // Intentionally invalid input: PHP enforces the array type.
        // @phpstan-ignore-next-line
        new GildedRose(null);
    }

    public function testNullItemIsRejected(): void
    {
        $app = new GildedRose([null]);
        $this->expectException(\TypeError::class);

        $app->updateQuality();
    }

    public function testItemWithoutNameIsRejected(): void
    {
        // PHP rejects null at construction, earlier than Java's runtime check.
        $this->expectException(\TypeError::class);

        // @phpstan-ignore-next-line
        new Item(null, 5, 10);
    }
}
