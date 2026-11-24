# create-outfit skill

## What

Added `.cursor/skills/create-outfit/` (progressive disclosure, 7s `create-character` layout):

- `SKILL.md` — anatomy, shape table, naming exception for `_NNNNN`
- `pattern-a.md` — handleEvent / deferred Nightfall / EventTransition
- `pattern-b.md` — Actin' Action + GameState + BonusControl + availability traps
- `wiring.md` — hub keys, `.dt2` JS layers, regression
- `references.md` — `_24012` / `_24001` + 7s structure-only map
- `checklist.md` — finish gates

Linked from `doomtown-bga` skill; clarified Pascal vs card-catalog exception.

## WHY this shape

- 7s create-character works because agents only load matching pattern files. Outfits need the same: Sloane taught both Pattern A (Nightfall) and Pattern B (Noon Actin') on one card — splitting keeps future "stats-only" outfits cheap.
- Documented Actin' **choose list always** (no single-action short-circuit): we already regressed once by short-circuiting; skill must encode that.
- Documented **BonusControl** not printed Control: attachment refresh would wipe permanent CP otherwise.
- Documented **`__wakeup` / Location sync / OwnerId**: Actin' "missing" bugs were not ability logic — serialization/Deck desync. Future agents will "clean up" wakeup unless WHY is in the skill + journal.
- Kept `_NNNNN.php` despite pascal-case rule: DeckTrait `getCardClassName` is the real constraint; fighting it for outfits would fork instantiateCard.

## Not done / next

- No create-dude / create-deed yet — skill explicitly points future agents there.
- `_24001` Text (While + Noon Pay/Boot) still unimplemented; skill points at it as next Pattern A+B candidate.
