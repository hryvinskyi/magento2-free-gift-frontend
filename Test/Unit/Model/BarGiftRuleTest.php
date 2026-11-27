<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Test\Unit\Model;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftsEnabledInterface;
use Hryvinskyi\FreeGiftFrontend\Model\BarGiftRule;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\SalesRule\Api\Data\RuleInterface;
use Magento\SalesRule\Api\RuleRepositoryInterface;
use Magento\Store\Api\Data\StoreInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The bar of a store shows the free gift goal of the chosen rule only while that rule can give the gift in the store:
 * the store gives free gifts at all, and the rule exists, gives gifts for every step of spending, belongs to the
 * store's website, has a step to spend and the store's local date lies within its dates, both days included
 */
class BarGiftRuleTest extends TestCase
{
    private const STORE_ID = 1;
    private const WEBSITE_ID = 1;
    private const RULE_ID = 7;
    private const TODAY = '2026-11-27';

    /**
     * @param array{action?: string, websiteIds?: list<int|string>, step?: int|float, from?: string, to?: string} $rule
     *     What differs from a rule that can give the gift in the store
     * @param bool $exists Whether the chosen rule exists
     * @param bool $shown Whether the bar shows the rule's goal
     * @param bool $giftsEnabled Whether the store gives free gifts
     * @return void
     */
    #[DataProvider('rules')]
    public function testTheBarShowsOnlyARuleThatCanGiveTheGiftInTheStore(
        array $rule,
        bool $exists,
        bool $shown,
        bool $giftsEnabled = true
    ): void {
        $saved = $this->createMock(RuleInterface::class);
        $saved->method('getIsActive')->willReturn(true);
        $saved->method('getSimpleAction')->willReturn($rule['action'] ?? GiftRuleActionInterface::CODE);
        $saved->method('getWebsiteIds')->willReturn($rule['websiteIds'] ?? [(string)self::WEBSITE_ID]);
        $saved->method('getDiscountStep')->willReturn($rule['step'] ?? 70);
        $saved->method('getFromDate')->willReturn($rule['from'] ?? null);
        $saved->method('getToDate')->willReturn($rule['to'] ?? null);

        $repository = $this->createMock(RuleRepositoryInterface::class);
        if ($exists) {
            $repository->method('getById')->with(self::RULE_ID)->willReturn($saved);
        } else {
            $repository->method('getById')->willThrowException(new NoSuchEntityException());
        }

        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('isSetFlag')->willReturnMap([
            ['free_gift/bar/enabled', 'store', self::STORE_ID, true],
        ]);
        $config->method('getValue')->willReturnMap([
            ['free_gift/bar/rule_id', 'store', self::STORE_ID, (string)self::RULE_ID],
        ]);

        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(self::STORE_ID);
        $store->method('getWebsiteId')->willReturn(self::WEBSITE_ID);

        $timezone = $this->createMock(TimezoneInterface::class);
        $timezone->method('scopeDate')->willReturnCallback(
            static fn (mixed $scope): \DateTime => new \DateTime($scope === self::STORE_ID ? self::TODAY : '1970-01-01')
        );

        $gifts = $this->createMock(GiftsEnabledInterface::class);
        $gifts->method('inStore')->willReturnCallback(
            static fn (int $storeId): bool => $storeId === self::STORE_ID ? $giftsEnabled : true
        );

        $shownRule = (new BarGiftRule($config, $repository, $timezone, $gifts))->of($store);

        self::assertSame($shown ? $saved : null, $shownRule);
    }

    /**
     * @return array<string, array{
     *     0: array{action?: string, websiteIds?: list<int|string>, step?: int|float, from?: string, to?: string},
     *     1: bool,
     *     2: bool,
     *     3?: bool
     * }>
     */
    public static function rules(): array
    {
        return [
            'a rule that can give the gift in the store' => [[], true, true],
            'a store that gives no free gifts' => [[], true, false, false],
            'a rule that no longer exists' => [[], false, false],
            'a rule with another action' => [['action' => 'by_percent'], true, false],
            'a rule of another website' => [['websiteIds' => ['2']], true, false],
            'a rule without a step to spend' => [['step' => 0], true, false],
            'a rule whose step is less than one' => [['step' => 0.5], true, true],
            'a rule that ended yesterday' => [['to' => '2026-11-26'], true, false],
            'a rule that ends today' => [['to' => self::TODAY], true, true],
            'a rule that starts tomorrow' => [['from' => '2026-11-28'], true, false],
            'a rule that starts today' => [['from' => self::TODAY], true, true],
        ];
    }
}
