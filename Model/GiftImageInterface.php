<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Model;

use Magento\Store\Api\Data\StoreInterface;

/**
 * Gives the image that pictures the gift of a gift rule
 */
interface GiftImageInterface
{
    /**
     * Get the address of the small image of the rule's first gift
     *
     * @param int $ruleId Gift rule id
     * @param StoreInterface $store Store whose page shows the image
     * @return string Address of the image, or an empty string when the gift has no image to show
     */
    public function urlOf(int $ruleId, StoreInterface $store): string;
}
