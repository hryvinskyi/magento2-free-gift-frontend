<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Model;

use Magento\Quote\Api\Data\CartInterface;

/**
 * Gives the amount a cart has spent towards each gift rule in the cart's own currency
 */
interface SpentInCartCurrencyInterface
{
    /**
     * Key of the `cart` customer-data section that carries the amounts, keyed by gift rule id
     */
    public const CART_SECTION_KEY = 'free_gift_spent';

    /**
     * Get the amount the cart has spent towards each gift rule, as last stored with the cart
     *
     * @param CartInterface $quote Cart
     * @return array<int, float> Spent amount per gift rule id in the cart's currency, rounded to the cent
     */
    public function of(CartInterface $quote): array;
}
