<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Test\Unit\Model;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleSkusInterface;
use Hryvinskyi\FreeGiftFrontend\Model\GiftImage;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Image\UrlBuilder;
use Magento\Framework\Api\AttributeInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\StoreInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A goal shows the small image of its first gift, and no image at all, rather than a placeholder, when that gift has
 * none to show
 */
class GiftImageTest extends TestCase
{
    private const RULE_ID = 7;

    /**
     * @param list<string> $skus Gift SKUs of the rule
     * @param bool $inCatalog Whether the first gift SKU is a product of the catalog
     * @param string|null $smallImage Small image the product carries
     * @param string $expected Address of the image the goal shows
     * @return void
     */
    #[DataProvider('gifts')]
    public function testTheGoalShowsTheSmallImageOfTheFirstGiftOrNone(
        array $skus,
        bool $inCatalog,
        ?string $smallImage,
        string $expected
    ): void {
        $giftSkus = $this->createMock(GiftRuleSkusInterface::class);
        $giftSkus->method('skusOf')->with(self::RULE_ID)->willReturn($skus);

        $image = $this->createMock(AttributeInterface::class);
        $image->method('getValue')->willReturn($smallImage);
        $product = $this->createMock(ProductInterface::class);
        $product->method('getCustomAttribute')->willReturnMap([['small_image', $smallImage === null ? null : $image]]);
        $products = $this->createMock(ProductRepositoryInterface::class);
        if ($inCatalog) {
            $products->method('get')->with('LAMP')->willReturn($product);
        } else {
            $products->method('get')->willThrowException(new NoSuchEntityException());
        }

        $urlBuilder = $this->createMock(UrlBuilder::class);
        $urlBuilder->method('getUrl')->willReturnCallback(
            static fn (string $file, string $area): string => $area === 'product_small_image'
                ? 'https://shop.example/media/catalog/product' . $file
                : 'https://shop.example/media/wrong-area.jpg'
        );
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(1);

        $url = (new GiftImage($giftSkus, $products, $urlBuilder, 'product_small_image'))->urlOf(self::RULE_ID, $store);

        self::assertSame($expected, $url);
    }

    /**
     * @return array<string, array{list<string>, bool, string|null, string}>
     */
    public static function gifts(): array
    {
        return [
            'a gift with a small image' => [
                ['LAMP', 'CHARGER'],
                true,
                '/l/a/lamp.jpg',
                'https://shop.example/media/catalog/product/l/a/lamp.jpg',
            ],
            'a rule without gift SKUs' => [[], true, '/l/a/lamp.jpg', ''],
            'a gift SKU that is not in the catalog' => [['LAMP'], false, '/l/a/lamp.jpg', ''],
            'a gift whose small image was never set' => [['LAMP'], true, null, ''],
            'a gift whose small image is set to none' => [['LAMP'], true, 'no_selection', ''],
        ];
    }
}
