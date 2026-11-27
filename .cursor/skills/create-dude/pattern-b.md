> Part of **create-dude**. Open from [SKILL.md](SKILL.md) when Text has player-choice Noon / Shootout / React / Resolution plays.

## Pattern B — Player-choice Actions on a Dude

Canonical Dude Actin': **Allie Hensman `_24078`** (`Action_24078` + confirm-only `State_highNoon24078`). Outfit Actin' (`_24009` / `_24012`) remains the multi-target / Nightfall exemplar. Reuse that stack's habits — do not invent a parallel framework.

### Classify the timing word

| Printed timing | Rough home |
|---|---|
| `<b>Noon…</b>` | High Noon Actin'-like choose → card GameState (mirror create-outfit Pattern B) |
| `<b>Shootout…</b>` | Shootout Plays window (pass / play) — not yet a card-Action hub; design against `ShootoutTrait` + rulebook before coding |
| `<b>React…</b>` | Reaction window via event queue / transition (7s Reaction shape; Doomtown react hubs TBD) |
| `<b>Resolution…</b>` | Shootout Resolution hub (`shootoutResolution`) → card GameState. Canonical: `_24085` Baker. Not Cheatin' Resolution (opponent punish). |

### Shared habits (from create-outfit)

Read [`../create-outfit/pattern-b.md`](../create-outfit/pattern-b.md) and [`../create-outfit/wiring.md`](../create-outfit/wiring.md) when implementing the first Dude Noon Action. Reuse:

- `IHasActions` + `ActionTrait` + `Action_NNNNN`
- Availability on a **real legal set** (not "always show then reject")
- Actin' choose list → `transitionToChosenNoonAction` `instanceof` branch
- GameState under `States/<expansion>/`; unique state ids (`.cursor/rules/unique-state-ids.mdc`)
- Boot cost via `EventCardBooted`; permanent CP via `BonusControl`
- JS `.dt2` layers: enter owns highlights; button updates **only** refresh buttons

### Dude-specific traps

- **Location** — eligibility must use Deck-synced Location (`getCardObjectFromDb`); dudes move.
- **Booted** — many Noon/Shootout abilities require unbooted; "does not boot to join" React text does **not** let a booted dude join.
- **In posse / nearby** — shootout abilities usually require the dude (or attachment) to be in the posse or at the shootout location; gate in `isAvailableToPlayer`.
- **`__wakeup`** — if Actions are added after games may already be serialized, restore empty Actions + `updateActionOwnerIds` (same as outfits).

### Do not

- Port 7s CharacterAction / City Action recipes wholesale.
- Short-circuit Actin' into the card state without the choose-action list (outfit WHYs apply).
- Claim Shootout card-Actions are "just Actin' with a different phase" without reading shootout play rules and existing `ShootoutTrait` pass loop.
