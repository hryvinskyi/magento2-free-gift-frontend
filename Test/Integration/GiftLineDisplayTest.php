<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Test\Integration;

use Hryvinskyi\FreeGift\Model\GiftItemIdentifier;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Block\Cart\Additional\Info;
use Magento\Checkout\Block\Cart\Sidebar;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DataObject;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\View\Result\PageFactory;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * How the storefront shows a gift line on any theme: the cart page through the real layout and template, and the
 * minicart through the configuration its block prints for the browser
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class GiftLineDisplayTest extends TestCase
{
    private const NOTE = 'Free Gift Worth <£7.99>!';

    /**
     * @return void
     */
    #[
        Config('free_gift/cart/gift_line_note', self::NOTE, 'store', 'default'),
        DataFixture(ProductFixture::class, ['price' => 50], 'bought'),
        DataFixture(ProductFixture::class, ['price' => 8], 'gift'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$bought.id$']),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$gift.id$'])
    ]
    public function testTheCartPageShowsTheBadgeAndTheNoteOnlyUnderAGiftLine(): void
    {
        $storage = DataFixtureStorageManager::getStorage();
        $cartId = $this->entityId($storage->get('cart'));
        $giftId = $this->entityId($storage->get('gift'));
        $boughtId = $this->entityId($storage->get('bought'));
        $this->markAsGift($cartId, $giftId);

        $carts = Bootstrap::getObjectManager()->get(CartRepositoryInterface::class);
        self::assertInstanceOf(CartRepositoryInterface::class, $carts);
        $cart = $carts->get($cartId);
        self::assertInstanceOf(Quote::class, $cart);
        $lines = [];
        foreach ($cart->getAllVisibleItems() as $line) {
            $productId = $line->getData('product_id');
            self::assertIsNumeric($productId);
            $lines[(int)$productId] = $line;
        }
        self::assertArrayHasKey($giftId, $lines);
        self::assertArrayHasKey($boughtId, $lines);

        $info = $this->pageLayout('checkout_cart_index')->getBlock('additional.product.info');
        self::assertInstanceOf(Info::class, $info);

        $giftHtml = $info->setItem($lines[$giftId])->toHtml();
        self::assertStringContainsString('class="free-gift-badge"', $giftHtml);
        self::assertStringContainsString('Free gift', $giftHtml);
        self::assertStringContainsString('Free Gift Worth &lt;£7.99&gt;!', $giftHtml);

        $boughtHtml = $info->setItem($lines[$boughtId])->toHtml();
        self::assertStringNotContainsString('free-gift-badge', $boughtHtml);
        self::assertStringNotContainsString('Free Gift Worth', $boughtHtml);
    }

    /**
     * @return void
     */
    public function testEveryMinicartLineRendersTheGiftBadgeInItsPriceArea(): void
    {
        $minicart = $this->pageLayout('cms_index_index')->getBlock('minicart');
        self::assertInstanceOf(Sidebar::class, $minicart);
        $jsLayout = json_decode($minicart->getJsLayout(), true);
        self::assertIsArray($jsLayout);

        $badge = $jsLayout;
        $path = ['components', 'minicart_content', 'children', 'item.renderer', 'children', 'free_gift_badge'];
        foreach ($path as $key) {
            self::assertIsArray($badge);
            $badge = $badge[$key] ?? null;
        }
        self::assertIsArray($badge);
        $config = $badge['config'] ?? null;
        self::assertIsArray($config);
        self::assertSame(
            ['Hryvinskyi_FreeGiftFrontend/minicart/item/gift-badge', 'priceSidebar'],
            [$config['template'] ?? null, $config['displayArea'] ?? null]
        );
    }

    /**
     * Build the storefront layout of a page, as the page's controller does
     *
     * @param string $handle Handle of the page
     * @return LayoutInterface
     */
    private function pageLayout(string $handle): LayoutInterface
    {
        $pages = Bootstrap::getObjectManager()->get(PageFactory::class);
        self::assertInstanceOf(PageFactory::class, $pages);
        $page = $pages->create();
        $page->addHandle($handle);

        return $page->getLayout();
    }

    /**
     * Mark the line of a product in a cart as one a gift rule put there
     *
     * @param int $cartId Cart
     * @param int $productId Product of the line
     * @return void
     */
    private function markAsGift(int $cartId, int $productId): void
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        $lineId = $connection->fetchOne(
            $connection->select()
                ->from($resource->getTableName('quote_item'), ['item_id'])
                ->where('quote_id = ?', $cartId)
                ->where('product_id = ?', $productId)
        );
        self::assertIsNumeric($lineId);
        $connection->insert($resource->getTableName('quote_item_option'), [
            'item_id' => (int)$lineId,
            'product_id' => $productId,
            'code' => GiftItemIdentifier::OPTION_CODE,
            'value' => '7',
        ]);
    }

    /**
     * Get the id of a fixture's entity
     *
     * @param mixed $entity Fixture's entity
     * @return int
     */
    private function entityId(mixed $entity): int
    {
        self::assertInstanceOf(DataObject::class, $entity);
        $id = $entity->getData('entity_id');
        self::assertIsNumeric($id);

        return (int)$id;
    }
}
