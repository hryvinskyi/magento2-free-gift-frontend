<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\ViewModel;

use Hryvinskyi\FreeGiftApi\Api\GiftItemIdentifierInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Store\Model\ScopeInterface;

/**
 * What a cart page template needs to tell a gift line from a line the shopper bought, and the note shown under a
 * gift's name
 */
class CartGiftLine implements ArgumentInterface
{
    private const XML_PATH_NOTE = 'free_gift/cart/gift_line_note';

    /**
     * @param GiftItemIdentifierInterface $giftItemIdentifier Tells a gift line from a bought one
     * @param ScopeConfigInterface $scopeConfig Reads the store's settings
     */
    public function __construct(
        private readonly GiftItemIdentifierInterface $giftItemIdentifier,
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Check whether a cart line is a gift
     *
     * @param AbstractItem $item Cart line
     * @return bool
     */
    public function isGift(AbstractItem $item): bool
    {
        return $this->giftItemIdentifier->isGift($item);
    }

    /**
     * Get the note the current store shows under the name of a gift, unescaped
     *
     * @return string The note, or an empty string for none
     */
    public function note(): string
    {
        $note = $this->scopeConfig->getValue(self::XML_PATH_NOTE, ScopeInterface::SCOPE_STORE);

        return is_scalar($note) ? trim((string)$note) : '';
    }
}
