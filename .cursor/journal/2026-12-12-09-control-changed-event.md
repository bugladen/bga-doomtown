# Q: event when card control changes?

Superseded same day by `2026-12-12-12-control-changed-event.md`: **`EventCardControlChanged`** (ModifiedControl deltas via `commitCardControlChange`; Dude + Deed). ControllerId / deed *owner* flips still notify-only (`deedControlChanged`).

Original answer (pre-event):

## What exists

- Client notify `dudeControlChanged` — CP / ModifiedControl + panel influence/control (Allie, Sloane, Lawrence, debug_SetControl, LocationTrait)
- Client notify `deedControlChanged` — deed ControllerId flip after location influence contest (`LocationTrait`)
- Continuous traits (Miranda `_24082`) poll `ModifiedControl` in getters; they do not listen for an event

## WHY this matters

If something needs to react when a Dude gains/loses CP (or a deed flips controller), today you either:
1. Piggyback wherever CP/controller is mutated and call refresh + notify yourself, or
2. Add a new `EventDudeControlChanged` (not present yet)

Don't assume EventHub covers it — Wanted has events; Control does not.

## Follow-up (same day)

User asked for standing guidance: prefer use/create of event classes in `modules/php/world/events` whenever possible. Captured as always-apply rule `.cursor/rules/world-events.mdc`. Control CP is the motivating gap — notify-only today; if react-style needs appear, add an Event rather than more ad-hoc paths.
