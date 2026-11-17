# Other-faction Dude upkeep surcharge

## WHY

DT2e Upkeep: when paying a Dude whose faction differs from your Outfit, increase upkeep by their influence. Drifters (no faction) are exempt. The log must spell out the surcharge so players see why GR dropped.

## What landed

- `getPayableUpkeepForDude` / `getOtherFactionUpkeepSurcharge` on `DeckTrait`
- Payment, affordability check, discard panel/args, confirm discard, and zombie discard all use payable upkeep
- Upkeep notif: `(${base} + ${surcharge} influence for other faction, Stash: …)` when surcharge &gt; 0

## Tests

DeckTrait / StatesTrait / ArgumentsTrait coverage for same-faction, drifter, and other-faction paths.
