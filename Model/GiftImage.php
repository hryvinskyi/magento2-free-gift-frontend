<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Model;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleSkusInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Image\UrlBuilder;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\StoreInterface;

/**
 * The small image of a gift rule's first gift, resized for the configured display area of the theme
 *
 * A rule without gifts, a gift missing from the catalog and a gift without a small image give no image, never the
 * catalog's placeholder: a goal pictures its gift or nothing.
 */
class GiftImage implements GiftImageInterface
{
    private const SMALL_IMAGE = 'small_image';
    private const NO_IMAGE = 'no_selection';

    /**
     * @param GiftRuleSkusInterface $giftRuleSkus Reads the gift SKUs of a rule
     * @param ProductRepositoryInterface $productRepository Reads catalog products
     * @param UrlBuilder $urlBuilder Builds the address of a product image for a display area
     * @param string $imageDisplayArea Image id of the theme's view configuration the image is resized for
     */
    public function __construct(
        private readonly GiftRuleSkusInterface $giftRuleSkus,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly UrlBuilder $urlBuilder,
        private readonly string $imageDisplayArea
    ) {
    }

    /**
     * @inheritDoc
     */
    public function urlOf(int $ruleId, StoreInterface $store): string
    {
        $skus = $this->giftRuleSkus->skusOf($ruleId);
        if ($skus === []) {
            return '';
        }

        try {
            $product = $this->productRepository->get($skus[0], false, (int)$store->getId());
        } catch (NoSuchEntityException) {
            return '';
        }

        $file = $product->getCustomAttribute(self::SMALL_IMAGE)?->getValue();
        if (!is_string($file) || $file === '' || $file === self::NO_IMAGE) {
            return '';
        }

        return $this->urlBuilder->getUrl($file, $this->imageDisplayArea);
    }
}
