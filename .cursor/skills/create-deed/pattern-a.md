> Part of **create-deed**. Open from [SKILL.md](SKILL.md) when Text is passive / Forced / deferred Nightfall — keep WHYs intact.

## Pattern A — Passive / Forced / deferred on a Deed

Most DT2 deed abilities shipped so far are **Controller Noon** (Pattern B). Pattern A is for continuous or event-driven text with **no Actin' button**.

Reuse the habits in [`create-outfit/pattern-a.md`](../create-outfit/pattern-a.md) and [`create-dude/pattern-a.md`](../create-dude/pattern-a.md): `handleEvent` / `eventCheck` on the deed class, prefer typed World events, clear pending on leave-play.

### Typical deed Pattern A shapes

| Phrase | Approach |
|---|---|
| **"While …" / "Your dudes at nearby locations …"** continuous | Bonus hooks or recompute on location/control edges — not per-tick spam. Nearby = this seat + adjacent (Out of Town: nowhere). |
| **"… until after Nightfall / next Production"** started by a Noon Action | Pattern B Noon stashes pending → Pattern A listens `EventNightfallBegin` / `EventProductionPhaseEnd`. Prefer **EventHub sweep** when the deed may leave play (Ike Rowdy model on create-dude). |
| **React printed on the deed** | `IHasReacts` + `React_NNNNN` — not `handleEvent` methods crammed on the Deed for optional you-may. |

### Do not

- Put Controller Noon player choice in Pattern A — that is Pattern B Actin'.
- Invent a parallel listener that mutates + notifies while skipping `World::runEvents` (cards cannot react).
- Assume Private/Public need Pattern A code — Keywords + `isPrivateLocation` already handle shootout bounty.

When a new deed Pattern A ships, add a row to [references.md](references.md) and thicken this file with the WHY from that journal.
