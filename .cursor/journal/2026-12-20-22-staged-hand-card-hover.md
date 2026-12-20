# Staged hand card not hoverable in `highNoonBuyGoodsSelectDude`

## Problem
In `highNoonBuyGoodsSelectDude` (and the sibling `highNoonLearnSpellSelectDude` / `highNoonInventGadgetSelectInventor` states), the staged card in hand (`.dt-hand-staged`) could not be hovered to show its Tippy tooltip.

## Root Cause & WHY
`#starting-hand .card-stock.hand-stock > .bga-cards_card.dt-hand-staged` in `doomtown.css` had `pointer-events: none;`, which blocked `mouseenter`/`mouseover` events from reaching the card.

## Fix
Removed `pointer-events: none;` from `.dt-hand-staged` in `doomtown.css` and added a `WHY` comment. `startingHand.setSelectionMode('none')` is already called when staging the card, so clicking it still does nothing while Tippy hover now works.
