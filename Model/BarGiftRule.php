<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\FreeGiftFrontend\Model;

use Hryvinskyi\FreeGiftApi\Api\GiftRuleActionInterface;
use Hryvinskyi\FreeGiftApi\Api\GiftsEnabledInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\SalesRule\Api\Data\RuleInterface;
use Magento\SalesRule\Api\RuleRepositoryInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The gift rule a store view chose for its bar, kept only while it can give its gift in that store
 *
 * The store gives free gifts, the goal is enabled for the store, and the chosen rule exists, is active, gives gifts
 * for every step of spending, belongs to the store's website, has a step to spend and runs on the store's local date:
 * on or after its from date and on or before its to date, a rule without a date being open on that side, as the cart
 * applies its rules. A store or a rule that fails any of these shows no goal, so the bar never promises a gift the
 * store cannot give.
 */
class BarGiftRule implements BarGiftRuleInterface
{
    private const XML_PATH_ENABLED = 'free_gift/bar/enabled';
    private const XML_PATH_RULE_ID = 'free_gift/bar/rule_id';
    private const DATE_FORMAT = 'Y-m-d';
    private const DATE_LENGTH = 10;

    /**
     * @param ScopeConfigInterface $scopeConfig Reads the store's settings
     * @param RuleRepositoryInterface $ruleRepository Reads cart price rules
     * @param TimezoneInterface $timezone Gives the local date of a store
     * @param GiftsEnabledInterface $giftsEnabled Tells whether a store gives free gifts
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly RuleRepositoryInterface $ruleRepository,
        private readonly TimezoneInterface $timezone,
        private readonly GiftsEnabledInterface $giftsEnabled
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(StoreInterface $store): ?RuleInterface
    {
        $storeId = (int)$store->getId();
        if (!$this->giftsEnabled->inStore($storeId)
            || !$this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId)
        ) {
            return null;
        }

        $ruleId = $this->scopeConfig->getValue(self::XML_PATH_RULE_ID, ScopeInterface::SCOPE_STORE, $storeId);
        if (!is_numeric($ruleId) || (int)$ruleId <= 0) {
            return null;
        }

        try {
            $rule = $this->ruleRepository->getById((int)$ruleId);
        } catch (NoSuchEntityException) {
            return null;
        }

        return $this->canGiveIn($rule, (int)$store->getWebsiteId())
            && $this->runsOn($rule, $this->timezone->scopeDate($storeId)->format(self::DATE_FORMAT))
            ? $rule
            : null;
    }

    /**
     * Check whether a rule can give its gift on a website
     *
     * @param RuleInterface $rule Cart price rule
     * @param int $websiteId Website id
     * @return bool
     */
    private function canGiveIn(RuleInterface $rule, int $websiteId): bool
    {
        return $rule->getIsActive()
            && $rule->getSimpleAction() === GiftRuleActionInterface::CODE
            && in_array($websiteId, $this->websiteIdsOf($rule), true)
            && (float)$rule->getDiscountStep() > 0;
    }

    /**
     * Check whether a date lies within a rule's dates, both days included
     *
     * @param RuleInterface $rule Cart price rule
     * @param string $date Date as `Y-m-d`
     * @return bool
     */
    private function runsOn(RuleInterface $rule, string $date): bool
    {
        $from = $this->dayOf($rule->getFromDate());
        $to = $this->dayOf($rule->getToDate());

        return ($from === null || $from <= $date) && ($to === null || $to >= $date);
    }

    /**
     * Get the day of a rule date, which a rule may carry with a time of day
     *
     * @param string|null $date Rule date
     * @return string|null Day as `Y-m-d`, or null for no date
     */
    private function dayOf(?string $date): ?string
    {
        return $date === null || $date === '' ? null : substr($date, 0, self::DATE_LENGTH);
    }

    /**
     * Get the websites of a rule, whose ids a saved rule may carry as numeric strings
     *
     * @param RuleInterface $rule Cart price rule
     * @return list<int>
     */
    private function websiteIdsOf(RuleInterface $rule): array
    {
        return array_values(array_map(
            static fn (int|string $websiteId): int => (int)$websiteId,
            (array)$rule->getWebsiteIds()
        ));
    }
}
