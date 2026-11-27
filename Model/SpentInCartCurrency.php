<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Model;

use Hryvinskyi\FreeGiftApi\Api\QuoteGiftStateInterface;
use Magento\Quote\Api\Data\CartInterface;

/**
 * Converts the spent amounts stored with a cart, minor units of the base currency, into the cart's currency
 *
 * The amounts are read from the state the cart row already holds: no totals collection and no query. A cart that
 * carries no base to cart currency rate counts in the base currency.
 */
class SpentInCartCurrency implements SpentInCartCurrencyInterface
{
    private const MINOR_UNITS = 100;
    private const PRECISION = 2;

    /**
     * @param QuoteGiftStateInterface $giftState Reads the gift state stored with a cart
     */
    public function __construct(
        private readonly QuoteGiftStateInterface $giftState
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(CartInterface $quote): array
    {
        $rate = $this->rateOf($quote);
        $amounts = [];
        foreach ($this->giftState->spentOf($quote) as $ruleId => $minorUnits) {
            $amounts[$ruleId] = round($minorUnits * $rate / self::MINOR_UNITS, self::PRECISION);
        }

        return $amounts;
    }

    /**
     * Get the rate from the base currency to the cart's currency
     *
     * @param CartInterface $quote Cart
     * @return float The cart's rate, or 1 when the cart carries none
     */
    private function rateOf(CartInterface $quote): float
    {
        $rate = $quote->getCurrency()?->getBaseToQuoteRate();

        return is_numeric($rate) && (float)$rate > 0.0 ? (float)$rate : 1.0;
    }
}
