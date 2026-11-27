<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Test\Unit\Model;

use Hryvinskyi\FreeGiftApi\Api\QuoteGiftStateInterface;
use Hryvinskyi\FreeGiftFrontend\Model\SpentInCartCurrency;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\Data\CurrencyInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The amount a cart has spent towards a gift rule is stored in minor units of the base currency and shown in the
 * cart's currency, to the cent
 */
class SpentInCartCurrencyTest extends TestCase
{
    private const RULE_ID = 7;

    /**
     * @param int $minorUnits Spent amount stored for the rule, in minor units of the base currency
     * @param float|null $rate Base to cart currency rate the cart carries
     * @param float $expected Spent amount in the cart's currency
     * @return void
     */
    #[DataProvider('amounts')]
    public function testTheSpentAmountIsShownInTheCartCurrencyToTheCent(
        int $minorUnits,
        ?float $rate,
        float $expected
    ): void {
        $state = $this->createMock(QuoteGiftStateInterface::class);
        $state->method('spentOf')->willReturn([self::RULE_ID => $minorUnits]);
        $currency = $this->createMock(CurrencyInterface::class);
        $currency->method('getBaseToQuoteRate')->willReturn($rate);
        $quote = $this->createMock(CartInterface::class);
        $quote->method('getCurrency')->willReturn($currency);

        self::assertSame([self::RULE_ID => $expected], (new SpentInCartCurrency($state))->of($quote));
    }

    /**
     * @return array<string, array{int, float|null, float}>
     */
    public static function amounts(): array
    {
        return [
            'a cart without a rate is in the base currency' => [5000, null, 50.0],
            'a rate converts the amount, rounded to the cent' => [3333, 1.1, 36.66],
        ];
    }
}
