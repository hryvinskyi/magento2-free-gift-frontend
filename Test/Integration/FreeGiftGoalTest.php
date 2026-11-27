<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Test\Integration;

use Hryvinskyi\CartProgressBar\ViewModel\BarConfig;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\DataObject;
use Magento\SalesRule\Test\Fixture\Rule as RuleFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The free gift goal as the cart progress bar of the default store receives it, through the bar's real view model,
 * from a saved cart price rule that gives one gift with an image for every 70.00 spent
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class FreeGiftGoalTest extends TestCase
{
    private const STORE = 'default';
    private const INITIAL_LABEL = 'Spend {{goal}} & get a FREE lamp!';
    private const GIFT = ['media_gallery_entries' => [[]]];
    private const GIFT_RULE = [
        'simple_action' => GiftRuleActionInterface::CODE,
        'discount_amount' => 1,
        'discount_step' => 70,
        'free_gift_skus' => '$gift.sku$',
    ];

    /**
     * @return void
     */
    #[
        Config('free_gift/bar/enabled', '1', 'store', self::STORE),
        Config('free_gift/bar/label_initial', self::INITIAL_LABEL, 'store', self::STORE),
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule')
    ]
    public function testTheBarReceivesTheGoalOfTheChosenRuleInTheStoreCurrency(): void
    {
        $ruleId = $this->chooseRule();

        $goal = $this->freeGiftGoal($ruleId);

        self::assertIsArray($goal, 'The bar receives the free gift goal.');
        self::assertSame(70.0, $goal['amount']);
        self::assertSame('free_gift_spent.' . $ruleId, $goal['amountKey']);
        self::assertSame(self::INITIAL_LABEL, $goal['labels']['initial']);
        $gift = DataFixtureStorageManager::getStorage()->get('gift');
        self::assertInstanceOf(DataObject::class, $gift);
        $smallImage = $gift->getData('small_image');
        self::assertIsString($smallImage);
        self::assertMatchesRegularExpression('#/' . preg_quote(basename($smallImage), '#') . '$#', $goal['image']);
    }

    /**
     * @return void
     */
    #[
        Config('free_gift/bar/enabled', '1', 'store', self::STORE),
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(RuleFixture::class, ['is_active' => 0] + self::GIFT_RULE, 'gift_rule')
    ]
    public function testAnInactiveRuleGivesTheBarNoGoal(): void
    {
        self::assertNull($this->freeGiftGoal($this->chooseRule()));
    }

    /**
     * @return void
     */
    #[
        Config('free_gift/bar/enabled', '0', 'store', self::STORE),
        DataFixture(ProductFixture::class, self::GIFT, 'gift'),
        DataFixture(RuleFixture::class, self::GIFT_RULE, 'gift_rule')
    ]
    public function testAStoreWithTheGoalDisabledGivesTheBarNoGoal(): void
    {
        self::assertNull($this->freeGiftGoal($this->chooseRule()));
    }

    /**
     * Choose the fixture's gift rule as the rule whose goal the default store's bar shows
     *
     * @return int Rule id
     */
    private function chooseRule(): int
    {
        $rule = DataFixtureStorageManager::getStorage()->get('gift_rule');
        self::assertInstanceOf(DataObject::class, $rule);
        $ruleId = $rule->getData('rule_id');
        self::assertIsNumeric($ruleId);
        $ruleId = (int)$ruleId;
        $config = Bootstrap::getObjectManager()->get(MutableScopeConfigInterface::class);
        self::assertInstanceOf(MutableScopeConfigInterface::class, $config);
        $config->setValue('free_gift/bar/rule_id', (string)$ruleId, ScopeInterface::SCOPE_STORE, self::STORE);

        return $ruleId;
    }

    /**
     * Get the free gift goal of a rule from the configuration the bar prints for the current store
     *
     * @param int $ruleId Rule id
     * @return array{amount: float, amountKey: string, labels: array{initial: string}, image: string}|null
     */
    private function freeGiftGoal(int $ruleId): ?array
    {
        $barConfig = Bootstrap::getObjectManager()->create(BarConfig::class);
        self::assertInstanceOf(BarConfig::class, $barConfig);
        foreach ($barConfig->config()['goals'] as $goal) {
            if ($goal['code'] === 'free_gift_' . $ruleId) {
                return $goal;
            }
        }

        return null;
    }
}
