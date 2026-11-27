<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Model;

use Magento\SalesRule\Api\Data\RuleInterface;
use Magento\Store\Api\Data\StoreInterface;

/**
 * Gives the gift rule whose goal the cart progress bar of a store shows
 */
interface BarGiftRuleInterface
{
    /**
     * Get the gift rule chosen for the store's bar, while it can give its gift in the store
     *
     * @param StoreInterface $store Store
     * @return RuleInterface|null The rule, or null when the store shows no free gift goal
     */
    public function of(StoreInterface $store): ?RuleInterface;
}
