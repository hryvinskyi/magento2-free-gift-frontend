<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Plugin;

use Hryvinskyi\FreeGiftApi\Api\GiftItemIdentifierInterface;
use Magento\Checkout\CustomerData\ItemPoolInterface;
use Magento\Quote\Model\Quote\Item;

/**
 * Marks each line of the `cart` customer-data section that a gift rule put in the cart
 *
 * The minicart renders its lines from the section, apart from the cached page, so a theme can tell a gift line from
 * a bought one there only by this mark.
 */
class MarkGiftLineInCartSection
{
    /**
     * Key of the line data that is true for a gift line and false for a line the shopper bought
     */
    public const ITEM_KEY = 'is_free_gift';

    /**
     * @param GiftItemIdentifierInterface $giftItemIdentifier Tells a gift line from a bought one
     */
    public function __construct(
        private readonly GiftItemIdentifierInterface $giftItemIdentifier
    ) {
    }

    /**
     * Add the gift mark to the data of one cart line
     *
     * @param ItemPoolInterface $subject Line data source of the section
     * @param array<string,mixed> $result Line data
     * @param Item $item Cart line
     * @return array<string,mixed>
     */
    public function afterGetItemData(ItemPoolInterface $subject, array $result, Item $item): array
    {
        $result[self::ITEM_KEY] = $this->giftItemIdentifier->isGift($item);

        return $result;
    }
}
