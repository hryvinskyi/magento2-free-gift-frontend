<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Model;

use Hryvinskyi\CartProgressBar\Api\Data\GoalInterfaceFactory;
use Hryvinskyi\CartProgressBar\Api\GoalProviderInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Contributes the free gift goal of a store to the cart progress bar
 *
 * The goal is the spend step of the gift rule the store chose for its bar, in the store's current currency, with the
 * wording, link and priority the store view configures and the image of the rule's first gift. The shopper's amount
 * towards it is read in the browser from the `cart` customer-data section, under the rule's id. Everything here is
 * the same for every visitor of the store.
 */
class FreeGiftGoalProvider implements GoalProviderInterface
{
    private const CODE_PREFIX = 'free_gift_';
    private const XML_PATH_PRIORITY = 'free_gift/bar/priority';
    private const XML_PATH_LINK = 'free_gift/bar/link_url';
    private const XML_PATH_LABEL_INITIAL = 'free_gift/bar/label_initial';
    private const XML_PATH_LABEL_PROGRESS = 'free_gift/bar/label_progress';
    private const XML_PATH_LABEL_ACHIEVED = 'free_gift/bar/label_achieved';
    private const XML_PATH_LABEL_TERMS = 'free_gift/bar/label_terms';

    /**
     * Priority of the goal in a store that sets none
     */
    private const DEFAULT_PRIORITY = 10;

    /**
     * @param BarGiftRuleInterface $barGiftRule Gives the gift rule a store's bar shows
     * @param GiftImageInterface $giftImage Gives the image of a rule's gift
     * @param GoalInterfaceFactory $goalFactory Creates goals
     * @param ScopeConfigInterface $scopeConfig Reads the store's settings
     * @param PriceCurrencyInterface $priceCurrency Converts base currency amounts into a store's current currency
     */
    public function __construct(
        private readonly BarGiftRuleInterface $barGiftRule,
        private readonly GiftImageInterface $giftImage,
        private readonly GoalInterfaceFactory $goalFactory,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly PriceCurrencyInterface $priceCurrency
    ) {
    }

    /**
     * @inheritDoc
     */
    public function goalsFor(StoreInterface $store): array
    {
        $rule = $this->barGiftRule->of($store);
        if ($rule === null) {
            return [];
        }

        $ruleId = (int)$rule->getRuleId();
        $storeId = (int)$store->getId();

        return [$this->goalFactory->create([
            'code' => self::CODE_PREFIX . $ruleId,
            'priority' => $this->priority($storeId),
            'amount' => (float)$this->priceCurrency->convertAndRound((float)$rule->getDiscountStep(), $storeId),
            'amountKey' => SpentInCartCurrencyInterface::CART_SECTION_KEY . '.' . $ruleId,
            'initialLabel' => $this->text(self::XML_PATH_LABEL_INITIAL, $storeId),
            'progressLabel' => $this->text(self::XML_PATH_LABEL_PROGRESS, $storeId),
            'achievedLabel' => $this->text(self::XML_PATH_LABEL_ACHIEVED, $storeId),
            'termsLabel' => $this->text(self::XML_PATH_LABEL_TERMS, $storeId),
            'link' => $this->text(self::XML_PATH_LINK, $storeId),
            'image' => $this->giftImage->urlOf($ruleId, $store),
        ])];
    }

    /**
     * Get the priority of the goal in a store
     *
     * @param int $storeId Store id
     * @return int
     */
    private function priority(int $storeId): int
    {
        $priority = $this->scopeConfig->getValue(self::XML_PATH_PRIORITY, ScopeInterface::SCOPE_STORE, $storeId);

        return is_numeric($priority) ? (int)$priority : self::DEFAULT_PRIORITY;
    }

    /**
     * Get a text setting of a store
     *
     * @param string $path Configuration path
     * @param int $storeId Store id
     * @return string The setting, or an empty string when it is not set
     */
    private function text(string $path, int $storeId): string
    {
        $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_scalar($value) ? trim((string)$value) : '';
    }
}
