# Inventing via Card Effect (DT2e p. 29) — Framework & Long Strides Ranch (`_24117`)

## Rulebook text (`misc/Assets/rulebook.txt`, p. 29, lines 1177–1184 + right column lines 1139–1142)
> **INVENTING VIA CARD EFFECT**
> If a card effect allows you to play a goods, dude, or deed, you can use them to play Gadgets of the appropriate type, but you still need to invent them!
>
> This means you'll have to boot a Mad Scientist and make a skill pull to successfully invent the Gadget. However, the inventor can be at any location (allowed by the card), and does not need to control that location! In addition, if the Gadget is a goods, it does not need to attach to the inventor.

## What went wrong previously (WHY this fix matters)
- A previous note (`2026-12-19-02-goods-copy-limits.md`) misread `"(allowed by the card)"` as meaning "the card must explicitly grant an any-location exemption", and changed all 5 call sites in `Action_24117.php` to pass `$requireControlledLocation = true`.
- That reading is backwards. The parenthetical `(allowed by the card)` is a *narrowing* qualifier for cards that specify a location (e.g. "at this location" or "at an in-town location"): unless the card restricts the location, the inventor can be at **any location** and **does not need to control that location**.
- Long Strides Ranch (`_24117`) imposes no location restriction on the inventor or dude, so any unbooted Mad Scientist controlled by the player at any in-play location (Home, Town Square, own deed, opponent's deed, Out of Town) is eligible to boot and invent the Gadget Horse, and the Horse still attaches to the chosen recipient dude (not necessarily the inventor).

## Changes
1. **`modules/php/LocationTrait.php` (`getEligibleMadScientistsForPlayer`)**:
   - Kept `$requireControlledLocation = false` as default for card-effect inventing (normal Noon inventing passes `true`).
   - Added optional `?array $allowedLocations = null` (supports cards that restrict locations via "(allowed by the card)" while still not requiring control) and `bool $requireUnbooted = true` (supports future "without booting" cards like `_24072` / `_24233`).
2. **`modules/php/cards/dt2/actions/Action_24117.php` & `State_highNoon24117Inventor.php`**:
   - Switched all 5 `getEligibleMadScientistsForPlayer($playerId, true)` calls back to `false` and removed "at a location you control" from the Gadget inventor error messages and docblocks.
3. **Regression tests**:
   - Updated `tests/regression/dt2/_24117_Test.php` to assert that an unbooted Mad Scientist in Town Square (uncontrolled) makes Gadget Horses available and can successfully invent and attach to a different dude, while non-Mad Scientists and booted Mad Scientists are rejected.
   - Added `tests/regression/framework/Inventing_Test.php` (4 cases covering card-effect default, normal Noon `$requireControlledLocation = true`, `$allowedLocations`, and `$requireUnbooted = false`).
