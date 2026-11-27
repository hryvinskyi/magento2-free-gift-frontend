<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Test\Integration;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\CustomerData\SectionPoolInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DataObject;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The `cart` customer-data section of a guest's cart, loaded through the storefront's section pool, on a store with
 * one currency
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class CartSectionTest extends TestCase
{
    private const RULE_ID = 7;

    /**
     * @return void
     */
    #[
        DataFixture(ProductFixture::class, ['price' => 50], 'product'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])
    ]
    public function testTheCartSectionCarriesTheAmountSpentTowardsEachGiftRuleInTheCartCurrency(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $cart = DataFixtureStorageManager::getStorage()->get('cart');
        self::assertInstanceOf(DataObject::class, $cart);
        $cartId = $cart->getData('entity_id');
        self::assertIsNumeric($cartId);
        $cartId = (int)$cartId;

        $resource = $objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $resource->getConnection()->update(
            $resource->getTableName('quote'),
            ['free_gift_state' => sprintf('{"spent":{"%d":5000},"declined":[]}', self::RULE_ID)],
            ['entity_id = ?' => $cartId]
        );
        $session = $objectManager->get(CheckoutSession::class);
        self::assertInstanceOf(CheckoutSession::class, $session);
        $session->setQuoteId($cartId);

        $sectionPool = $objectManager->get(SectionPoolInterface::class);
        self::assertInstanceOf(SectionPoolInterface::class, $sectionPool);
        $section = $sectionPool->getSectionsData(['cart'])['cart'] ?? null;

        self::assertIsArray($section);
        self::assertSame([self::RULE_ID => 50.0], $section['free_gift_spent'] ?? null);
    }
}
