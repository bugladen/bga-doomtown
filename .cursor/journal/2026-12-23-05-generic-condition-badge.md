# Generic Condition Badge on In-Play Cards

Added a generic upper-right Condition badge (`.dt-card-condition`) for any in-play card with one or more active Conditions, driven by `cardConditionAdded` / `cardConditionRemoved` notifications.

## What changed & WHY

- **Generic PHP helpers (`DeckTrait::addCardCondition` / `removeCardCondition`, mirrored on `FakeGame`)**:
  - WHY centralize here instead of relying only on per-card `condition24xxxStarted/Ended` notifications: future cards with hover Conditions can just call `$game->addCardCondition($card, $condition)` / `$game->removeCardCondition($card, $condition)` without adding bespoke client notification handlers, while existing per-card notifications remain intact for backwards compatibility with tests and card-specific side effects (Rowdy icon, Jacqueline Stud bullet badge, Hiding in the Shadows log line).
  - Payload ships `cardId`, `condition`, and the authoritative `conditions` array so stacking/removing multiple Conditions on the same card never removes the badge prematurely while another Condition remains.
  - Wired all 5 existing Condition callers (`Action_24012`, `Action_24079`, `_24103`, `Action_24116`, `Action_24226`) through the helpers.
- **Client badge + notifications (`Utilities.js`, `Setup.js`, `Notifications.js`)**:
  - `createCardConditionBadgeHtml(card)` renders `<div class="dt-card-condition">!</div>` whenever `card.conditions.length > 0`, wired into `createCardHtml` (all card types: Dude, Deed, Goods, Spell, Outfit), `paintDudeStatBadges`, `Setup.js` shootout panel dudes, and `createShootoutAttachmentHtml`.
  - `updateCardConditionBadge(card, { pulse })` updates all in-play copies of a card (board `#card-{id}`, Shootout panel dude art, and Shootout panel attachment) and pops the badge on both add and remove via `pulseBadge` (with `650` ms notif duration on both `cardConditionAdded` and `cardConditionRemoved` per `badge-value-pulse.mdc`; on last-condition removal, `pulseBadge(el, () => el.remove())` removes the badge once the pulse completes).
  - `refreshTooltipForCard(card)` now also refreshes Tippy on Shootout panel copies (`#dt-shootout-dude-{id}`, `#dt-shootout-attach-{id}`) when present.
  - Existing `notif_condition24xxxStarted/Ended` handlers also call `updateCardConditionBadge(card)` as a defensive sync.
- **CSS (`doomtown.css`)**:
  - Upper-right corner (`right: -5px; top: 2px;`), high-contrast purple/gold circular `!` medallion so it stands out against parchment, red/black suits, gold sheriff star, and red crosshairs.
  - WHY `:has(> .dt-card-rowdy, > .dt-card-bullets-for-control, > .dt-card-job-leader, > .dt-card-job-mark) > .dt-card-condition`: those four tokens also occupy the top-right slot; `:has()` shifts the Condition badge cleanly below them (`top: 34px` on board, `top: 28px` on Shootout panel) regardless of DOM insertion order.
- **Tests**: Added `DeckTrait_Test` coverage for `addCardCondition` / `removeCardCondition` (idempotency, multi-condition stacking, DB persistence, `cardConditionAdded` / `cardConditionRemoved` payloads). Full suite: 887 passed, 0 failed.
