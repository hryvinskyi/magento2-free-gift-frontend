<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Plugin;

use Hryvinskyi\FreeGiftFrontend\Model\SpentInCartCurrencyInterface;
use Magento\Checkout\CustomerData\Cart;
use Magento\Checkout\Model\Session as CheckoutSession;

/**
 * Adds the amount the shopper's cart has spent towards each gift rule to the `cart` customer-data section
 *
 * The section is private data, loaded by the browser apart from the cached page, so the bar can show the shopper's
 * progress on pages the full-page cache shares. The amounts are read from the cart the section already loaded,
 * without a totals collection. A visitor without a saved cart gets no amounts.
 */
class AddGiftSpentToCartSection
{
    /**
     * @param CheckoutSession $checkoutSession Gives the shopper's cart
     * @param SpentInCartCurrencyInterface $spentInCartCurrency Gives a cart's spent amounts in its currency
     */
    public function __construct(
        private readonly CheckoutSession $checkoutSession,
        private readonly SpentInCartCurrencyInterface $spentInCartCurrency
    ) {
    }

    /**
     * Add the spent amounts of the shopper's cart to the section data
     *
     * @param Cart $subject Cart section source
     * @param array<string,mixed> $result Section data
     * @return array<string,mixed>
     */
    public function afterGetSectionData(Cart $subject, array $result): array
    {
        $quote = $this->checkoutSession->getQuote();
        if (!$quote->getId()) {
            return $result;
        }

        $result[SpentInCartCurrencyInterface::CART_SECTION_KEY] = $this->spentInCartCurrency->of($quote);

        return $result;
    }
}
