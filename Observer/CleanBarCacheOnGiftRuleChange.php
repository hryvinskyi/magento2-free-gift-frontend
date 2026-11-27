<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Observer;

use Hryvinskyi\CartProgressBar\Api\BarCacheInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftRuleSkusInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Model\AbstractModel;

/**
 * Cleans the cached pages that hold the cart progress bar when a cart price rule that gives gifts changes what the
 * bar shows, or is deleted
 *
 * The free gift goal is built from such a rule: its action, its activity, its spend per step, its dates, its websites
 * and its gift SKUs. A rule that gave gifts before the save counts too, so a goal whose rule stops giving gifts leaves
 * the cached pages. A save that changes nothing the goal is built from leaves them: the platform saves a rule on every
 * order that used it, to count its uses, and that save must not empty the store's page cache. A change to any other
 * rule leaves them too.
 */
class CleanBarCacheOnGiftRuleChange implements ObserverInterface
{
    private const SIMPLE_ACTION = 'simple_action';

    private const WEBSITE_IDS = 'website_ids';

    /**
     * Fields of the rule, compared as they were loaded, that the free gift goal is built from
     */
    private const WATCHED_FIELDS = [
        self::SIMPLE_ACTION,
        'is_active',
        'discount_step',
        'from_date',
        'to_date',
    ];

    /**
     * @param BarCacheInterface $barCache Cleans the cached pages that hold the bar
     */
    public function __construct(
        private readonly BarCacheInterface $barCache
    ) {
    }

    /**
     * Clean the bar's cached pages after a gift rule is deleted, or saved with a change the bar shows
     *
     * @param Observer $observer Event of the saved or deleted rule
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $rule = $observer->getEvent()->getData('data_object');
        if (!$rule instanceof AbstractModel || !$this->givesOrGaveGifts($rule)) {
            return;
        }

        if ($rule->isDeleted() || $this->changesWhatTheBarShows($rule)) {
            $this->barCache->clean();
        }
    }

    /**
     * Check whether the rule gives gifts, or gave them when it was loaded
     *
     * @param AbstractModel $rule Saved or deleted rule
     * @return bool
     */
    private function givesOrGaveGifts(AbstractModel $rule): bool
    {
        return $rule->getData(self::SIMPLE_ACTION) === GiftRuleActionInterface::CODE
            || $rule->getOrigData(self::SIMPLE_ACTION) === GiftRuleActionInterface::CODE;
    }

    /**
     * Check whether the save changes something the free gift goal is built from
     *
     * A save that carries the gift SKUs replaces them, so it counts as a change whatever the SKUs are.
     *
     * @param AbstractModel $rule Saved rule
     * @return bool
     */
    private function changesWhatTheBarShows(AbstractModel $rule): bool
    {
        if ($rule->hasData(GiftRuleSkusInterface::RULE_DATA_KEY)) {
            return true;
        }

        foreach (self::WATCHED_FIELDS as $field) {
            if ($rule->dataHasChangedFor($field)) {
                return true;
            }
        }

        return $this->websiteIds($rule->getData(self::WEBSITE_IDS))
            !== $this->websiteIds($rule->getOrigData(self::WEBSITE_IDS));
    }

    /**
     * Get website ids as sorted integers, so that the same websites in another order or type compare equal
     *
     * @param mixed $websiteIds Website ids as the rule holds them
     * @return list<int>
     */
    private function websiteIds(mixed $websiteIds): array
    {
        if (!is_array($websiteIds)) {
            return [];
        }

        $ids = array_map(static fn (mixed $id): int => is_numeric($id) ? (int)$id : 0, array_values($websiteIds));
        sort($ids);

        return $ids;
    }
}
