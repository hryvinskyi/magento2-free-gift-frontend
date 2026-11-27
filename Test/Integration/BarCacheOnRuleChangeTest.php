<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Test\Integration;

use Hryvinskyi\CartProgressBar\Api\BarCacheInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Magento\PageCache\Model\Cache\Type as FullPageCache;
use Magento\SalesRule\Api\RuleRepositoryInterface;
use Magento\SalesRule\Model\Coupon\Usage\Processor as UsageProcessor;
use Magento\SalesRule\Model\Coupon\Usage\UpdateInfo;
use Magento\SalesRule\Model\ResourceModel\Rule as RuleResource;
use Magento\SalesRule\Model\Rule;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A saved or deleted gift rule reaches the pages the built-in full-page cache holds with the cart progress bar: the
 * rule is saved through the real repository and resource model, and the cache entry tagged with the bar's tag is
 * cleaned by the platform's own listener, as the admin's save or delete would clean it. The save an order makes to
 * count the rule's uses changes nothing the bar shows and leaves the entry in place.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true), Cache('full_page', true)]
class BarCacheOnRuleChangeTest extends TestCase
{
    private const PAGE = 'a cached page that holds the bar';
    private const PAGE_ID = 'hryvinskyi_free_gift_frontend_bar_page';

    /**
     * @return void
     */
    public function testSavingAGiftRuleWithAnotherStepCleansTheCachedPagesThatHoldTheBar(): void
    {
        $ruleId = $this->saveGiftRule();
        $this->cacheAPageThatHoldsTheBar();

        $repository = $this->service(RuleRepositoryInterface::class);
        $rule = $repository->getById($ruleId);
        $rule->setDiscountStep(100);
        $repository->save($rule);

        self::assertFalse($this->service(FullPageCache::class)->load(self::PAGE_ID));
    }

    /**
     * @return void
     */
    public function testCountingAnOrdersUseOfAGiftRuleLeavesTheCachedPagesThatHoldTheBar(): void
    {
        $ruleId = $this->saveGiftRule();
        $this->cacheAPageThatHoldsTheBar();

        $usage = Bootstrap::getObjectManager()->create(UpdateInfo::class);
        self::assertInstanceOf(UpdateInfo::class, $usage);
        $usage->setAppliedRuleIds([$ruleId]);
        $usage->setIsIncrement(true);
        $this->service(UsageProcessor::class)->process($usage);

        self::assertSame(
            ['times used' => 1, 'page' => self::PAGE],
            [
                'times used' => (int)$this->service(RuleRepositoryInterface::class)->getById($ruleId)->getTimesUsed(),
                'page' => $this->service(FullPageCache::class)->load(self::PAGE_ID),
            ]
        );
    }

    /**
     * @return void
     */
    public function testDeletingAGiftRuleCleansTheCachedPagesThatHoldTheBar(): void
    {
        $ruleId = $this->saveGiftRule();
        $this->cacheAPageThatHoldsTheBar();

        $this->service(RuleRepositoryInterface::class)->deleteById($ruleId);

        self::assertFalse($this->service(FullPageCache::class)->load(self::PAGE_ID));
    }

    /**
     * Store a page in the full-page cache under the bar's tag, as the page cache stores a page that renders the bar
     *
     * @return void
     */
    private function cacheAPageThatHoldsTheBar(): void
    {
        $cache = $this->service(FullPageCache::class);
        $cache->save(self::PAGE, self::PAGE_ID, [BarCacheInterface::CACHE_TAG]);
        self::assertSame(self::PAGE, $cache->load(self::PAGE_ID), 'the page is cached before the rule changes');
    }

    /**
     * Save a gift rule of the default website for every 70.00 spent
     *
     * @return int Rule id
     */
    private function saveGiftRule(): int
    {
        $objectManager = Bootstrap::getObjectManager();
        $rule = $objectManager->create(Rule::class);
        self::assertInstanceOf(Rule::class, $rule);
        $rule->setData([
            'name' => 'Spend 70 and get a lamp',
            'is_active' => 1,
            'website_ids' => [$this->service(StoreManagerInterface::class)->getWebsite()->getId()],
            'customer_group_ids' => [0, 1],
            'coupon_type' => Rule::COUPON_TYPE_NO_COUPON,
            'simple_action' => GiftRuleActionInterface::CODE,
            'discount_amount' => 1,
            'discount_step' => 70,
        ]);
        $this->service(RuleResource::class)->save($rule);
        $ruleId = $rule->getId();
        self::assertIsNumeric($ruleId);

        return (int)$ruleId;
    }

    /**
     * Get a shared service from the real container, checked to be of the requested type
     *
     * @template T of object
     * @param class-string<T> $type Interface or class to resolve
     * @return T
     */
    private function service(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        if (!$service instanceof $type) {
            throw new \LogicException(sprintf('The container returned a service that is not a %s.', $type));
        }

        return $service;
    }
}
