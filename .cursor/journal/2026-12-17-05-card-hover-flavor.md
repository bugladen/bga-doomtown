# Card hover: show Flavor text

## Ask

If a card has non-empty flavor text, show it in the Tippy card hover — all card types.

## What shipped

- `Card::getPropertyArray` now ships `flavor` (was already a `$Flavor` field on cards; never left the server).
- Client: shared `appendTextAndFlavorRows` used by outfit / dude / deed / goods / spell / action / joker tippies — Text then Flavor when present; empty/whitespace skipped.
- CSS: `.dt-card-tooltip-flavor { font-style: italic }` under the `dt` Tippy theme (matches printed cards).
- Regression: `Card_Base_Test` asserts `flavor` key/value on all type samples + empty vs non-empty cases.

## WHY shared helper, not 7 copy-pastes

Same pattern as Illustrator going through `attachImageTextTooltip` — Text was duplicated in every type builder. Flavor belongs next to Text (before Card #), so a shared append keeps order correct without pushing Flavor into the Illustrator/Conditions/Abilities footer (which would land Flavor *after* Card #).

## WHY always ship `flavor` (even `''`)

Matches `text` / `illustrator` — client decides visibility with a truthy/trim check. Omitting the key on empty would force every consumer to `array_key_exists` vs empty-string.

## Not doing

- No JS unit test harness for tippy HTML (PHP props coverage is the contract; hover is visual).
