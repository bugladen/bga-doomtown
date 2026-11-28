> Part of **create-spell**. Open from [SKILL.md](SKILL.md) for passive / Forced spell text or post-cast hooks.

## Pattern A — Passive / Forced on Spells

Most spells are Pattern B casts. Use Pattern A when:

| Phrase | Approach |
|---|---|
| **"While attached…"** continuous | Prefer edge transitions (attach / detach / shootout end) over recompute spam; mirror create-dude While… habits. |
| **"After … casts a Shootout Hex"** (e.g. Dave `_24086`) | Shared `EventHexCastResolved` via `finishShootoutHexCast`. The **listening card** owns `React_NNNNN` (`IHasReacts`) — not the Hex Action and not methods on the Dude class. See create-dude Pattern A. |
| **Totem location traits** | Listen for location events; Totem is not on a Dude stack. |

### Shared habits

- `parent::handleEvent` first when overriding on the Spell class.
- Identity gate on `$this->Id` / host Dude id from `Dude-{id}` Location.
- Prefer **shared World events** + fire sites over card-specific branches in Actin' / ShootoutTrait.

### Do not

- Invent React priority windows without reading rulebook React Priorities.
- Fire "cast" only on success — fail still used the ability / still "cast" for After-cast Reacts unless card text says otherwise (confirm in rulebook + card).
- Put printed React logic on the Spell / Dude class body — use `React_NNNNN` (7s Reaction class split).
- Hardcode after-cast React consumers inside Hex `Action_NNNNN::finishCast`.
