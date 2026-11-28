# Learn a Spell (DT2e 4.4)

## Context

Implement High Noon Noon play 4.4 using Buy a Goods (4.2) as the exemplar. Rulebook: pay GR, attach Hex/Miracle/Spirit to matching unbooted caster at a controlled location. Blessed→Miracles, Huckster→Hexes, Shaman→Spirits. Spells cannot be traded (Trade Goods already filters `instanceof Goods`). Totems plant at locations (separate Noon play) — exclude from Learn a Spell.

## Done

- States **226** `HIGH_NOON_LEARN_SPELL_SELECT_SPELL` / **227** `HIGH_NOON_LEARN_SPELL_SELECT_DUDE` (214 is HIGH_NOON_END; 220 SUNDOWN)
- `Spell::getRequiredSpellcasterSkill()` — Totem→null first (also has Spirit), else Hex/Miracle/Spirit → skill name
- `canLearnSpell` + `getSpellAttachableDudesForPlayer` / `dudeCanAttachSpell` (rating !== null so Blessed 0 works)
- Actions: `actLearnSpell` → `actSelectLearnSpell` → `actAttachLearnSpell`; notify `attachSpell`; attach via shared `Dude-{id}` stack
- JS mirrors buy-goods hand + dude pick; button **Learn Spell** after Buy Goods
- Regression: `tests/regression/framework/LearnSpell_Test.php` + Card_Base skill mapping; full suite green

## WHY

Goods attachability is location/boot only; spells need per-spell skill matching or wrong casters learn wrong schools. Totems must not sneak through Learn a Spell via the Spirit keyword. Reused goods tuck UI (`placeGoodsOnDude`) so spells and goods share one attachment stack visually — same physical board metaphor as paper DT.

## Not done (intentionally)

- Plant a Totem Noon play (separate rule under Skills/Totems)
- Casting / skill tests for spell abilities
