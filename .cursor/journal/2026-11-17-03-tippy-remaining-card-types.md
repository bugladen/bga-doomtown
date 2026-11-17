# Tippy hover for goods / spell / action / joker

## WHY

Outfit, dude, and deed already had image+property Tippy tables. Other types still fell back to image-only, so hand/deck browse could not show cost, bonuses, or rules text beside the art.

## What landed

- `Goods::getPropertyArray` now ships `bullets` / `influence` / `shooter` (spell / action / joker already get enough from `Card`)
- `Utilities.createTooltipForCard` dispatches type-specific tables for goods, spell, action, and joker (same image-left + props layout)
- Regression coverage on `Card_Base_Test` for those payloads

## Not yet

- User preference for image-only vs image+text (7s5s pref 100)
- Deck-picker outfit preview tooltips
- Suit / rank rows on poker-card tippies
