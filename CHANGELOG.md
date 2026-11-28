# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.3.0] - 2026-11-28

### Added
- A **Free gift** badge on every gift line, on any theme built on Magento Blank or Luma: in the price area of the
  minicart line, and under the name of the cart page line together with the store's gift line note.
- Styles for the badge and the note, recoloured by a theme through CSS custom properties.
- On a gift line, the quantity field and the edit, remove and move-to-wish-list actions are hidden in the minicart and
  on the cart page.

## [1.2.0] - 2026-11-28

### Added
- Every line of the `cart` customer-data section carries `is_free_gift`: `true` for a line a gift rule put in the
  cart, `false` for a line the shopper bought, so a theme's minicart can show a gift line as a gift.

## [1.1.0] - 2026-11-27

### Changed
- The free gift goal is not offered in a store view where free gifts are off (`free_gift/general/enabled`), so the
  cart progress bar shows no gift goal there.
- Requires `hryvinskyi/magento2-free-gift-api` ^1.1 and `hryvinskyi/magento2-free-gift` ^1.1.

## [1.0.0] - 2026-11-27

### Added
- The `cart` customer-data section carries `free_gift_spent`: the amount the cart has spent towards each gift rule,
  keyed by rule id, in the cart's currency. It is read from the state stored with the cart, without a totals
  collection.
- The free gift goal of the cart progress bar, per store view under **Stores › Configuration › Sales › Free Gift**:
  the spend step of the chosen rule while the rule is active, gives gifts for every step of spending and belongs to
  the store's website, with the configured wording, link and priority and the small image of the rule's first gift.
- The goal shows only on the store view's local dates within the rule's From and To dates, both days included.
- Deleting a gift rule, or saving one with a change the bar shows (its action, active flag, spend per step, dates,
  websites or gift SKUs), cleans the cached pages that hold the bar; a rule that gave gifts before the save counts
  too. The save an order makes to count a rule's uses cleans nothing.
- The view model `ViewModel\CartGiftLine`, which tells a gift line from a bought one and gives the gift line note of
  the store.
