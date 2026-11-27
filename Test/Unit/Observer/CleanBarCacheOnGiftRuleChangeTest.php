<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Test\Unit\Observer;

use Hryvinskyi\CartProgressBar\Api\BarCacheInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleSkusInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Hryvinskyi\FreeGiftFrontend\Observer\CleanBarCacheOnGiftRuleChange;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Model\AbstractModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cached pages that hold the bar are cleaned when a cart price rule that gives gifts, or gave them before the save,
 * changes something the bar's free gift goal is built from, or is deleted; a save that changes only what the goal
 * does not show, such as the count of the rule's uses an order adds, and a change to any other rule leave them
 */
class CleanBarCacheOnGiftRuleChangeTest extends TestCase
{
    /**
     * A gift rule as it is loaded
     */
    private const LOADED_GIFT_RULE = [
        'name' => 'Spend 70 and get a lamp',
        'simple_action' => GiftRuleActionInterface::CODE,
        'is_active' => '1',
        'discount_step' => '70',
        'from_date' => '2026-11-01',
        'to_date' => '2026-12-31',
        'website_ids' => ['1', '2'],
        'times_used' => '4',
    ];

    /**
     * @param array<string, mixed> $loaded Data the rule had when it was loaded
     * @param array<string, mixed> $changes Data the save or the deletion changes or adds
     * @param bool $deleted Whether the rule is deleted rather than saved
     * @param bool $cleaned Whether the cached pages that hold the bar are cleaned
     * @return void
     */
    #[DataProvider('changes')]
    public function testTheBarsPagesAreCleanedOnlyWhenAGiftRuleChangesWhatTheBarShows(
        array $loaded,
        array $changes,
        bool $deleted,
        bool $cleaned
    ): void {
        $rule = new class extends AbstractModel {
            /**
             * A rule model with no resource, holding only the data a test gives it
             */
            public function __construct()
            {
            }
        };
        $rule->setData($loaded);
        $rule->setOrigData();
        $rule->addData($changes);
        $rule->isDeleted($deleted);

        $barCache = $this->createMock(BarCacheInterface::class);
        $barCache->expects($cleaned ? self::once() : self::never())->method('clean');

        (new CleanBarCacheOnGiftRuleChange($barCache))->execute(
            new Observer(['event' => new Event(['data_object' => $rule])])
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>, bool, bool}>
     */
    public static function changes(): array
    {
        $otherRule = ['simple_action' => 'by_percent'] + self::LOADED_GIFT_RULE;

        return [
            'a gift rule whose count of uses is all that changes' => [
                self::LOADED_GIFT_RULE,
                ['times_used' => '5'],
                false,
                false,
            ],
            'a gift rule with another spend per step' => [
                self::LOADED_GIFT_RULE,
                ['discount_step' => 100],
                false,
                true,
            ],
            'a rule that starts giving gifts' => [
                $otherRule,
                ['simple_action' => GiftRuleActionInterface::CODE],
                false,
                true,
            ],
            'a rule that stops giving gifts' => [
                self::LOADED_GIFT_RULE,
                ['simple_action' => 'by_percent'],
                false,
                true,
            ],
            'a gift rule with another start date' => [
                self::LOADED_GIFT_RULE,
                ['from_date' => '2026-11-15'],
                false,
                true,
            ],
            'a gift rule with another end date' => [
                self::LOADED_GIFT_RULE,
                ['to_date' => '2027-01-31'],
                false,
                true,
            ],
            'a gift rule switched off' => [
                self::LOADED_GIFT_RULE,
                ['is_active' => 0],
                false,
                true,
            ],
            'a gift rule taken out of a website' => [
                self::LOADED_GIFT_RULE,
                ['website_ids' => [1]],
                false,
                true,
            ],
            'a gift rule given the same websites in another order' => [
                self::LOADED_GIFT_RULE,
                ['website_ids' => [2, 1]],
                false,
                false,
            ],
            'a gift rule saved with its gift SKUs' => [
                self::LOADED_GIFT_RULE,
                [GiftRuleSkusInterface::RULE_DATA_KEY => 'LAMP'],
                false,
                true,
            ],
            'a gift rule deleted as it was loaded' => [
                self::LOADED_GIFT_RULE,
                [],
                true,
                true,
            ],
            'a rule that never gave gifts' => [
                $otherRule,
                ['simple_action' => 'by_fixed', 'discount_step' => 100],
                false,
                false,
            ],
        ];
    }
}
