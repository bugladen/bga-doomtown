# Unify selection highlights to Call Out solid style

## Canonical name (say this in chat)
**"Call Out solid select"** (aliases: "solid card-face select", "Rattler yellow" for chosen).

Means: outline on `.dt-card-face` (rounded), soft glow only — **not** outline/glow on `.dt-location-stack` / seat AABB (that sits behind the card = Hunter Protections bug). Tokens: cyan available / yellow chosen / white context. Never `box-shadow: 0 0 0 Npx` hard rings next to outline.

Helper: `getPlayLocationHighlightElement()` when the target is a deed/Outfit seat.

## Ask
Card selection / marker highlights from `highNoonCallOutSelectLeader` and `highNoonCallOutSelectMark` (solid, not weird double border) should be used throughout the game.

## Cause
Call Out used the good look: `outline 2–3px` + `outline-offset: 2px` + soft glow (`box-shadow: 0 0 10px 2px …`).

Move / Actin' / Trade destinations / Law Dogs mark / shootout seat stacked the same outline with a **hard ring** `box-shadow: 0 0 0 Npx` (zero blur). Outline + solid ring = double border. Buy/Learn/Trade board cards also used a different `filter: drop-shadow` vocabulary.

## Fix (CSS-only, `doomtown.css`)
Canonical board vocabulary (documented in the buy/move block):
- available → outline 2px + offset 2px + soft cyan glow
- chosen → outline 3px + offset 2px + soft yellow glow
- **Never** pair outline with `0 0 0 Npx` hard rings

Wired the same into: move/actin/mugging/deed, buy/learn/trade (cards on `.dt-card-face`, stacks/seats on host), trade + move destinations, Law Dogs `_24009` crimson, job posse white offset, shootout location pulse, hand-buildable glow, upkeep discard chosen.

Left alone (deliberate):
- Shootout **panel** picks + hand staged/selected → `filter: drop-shadow` (boot outline×transform ghost; hand forces `outline: none !important`)
- White context thin **dark** rim (`0 0 0 1px rgba(0,0,0,.45)`) — contrast on parchment, not a second color border
- Soul-blast hit FX / shooter badge chrome

## WHY not invent a shared utility class
Class names are feature-scoped (`dt-move-selected`, `dt-callout-selected`, …) and JS already toggles those. Sharing the *values* via grouped selectors is enough; renaming every highlight class would churn JS for zero player benefit.

## Follow-up (same day): Move dest still looked “behind” the card

User screenshots: Hunter Protections (Move dest selected) = yellow **plate under** the deed; Rattler (Call Out) = yellow hugging the rounded face.

**Real cause (not just CSS weight):** destination paint was on `.dt-location-stack` (square AABB + box-shadow). The rounded `.dt-card-face` sits above it → glow reads as sitting behind the card. Call Out paints on the face itself.

**Fix:** `getPlayLocationHighlightElement(location)` — Deed → `#card-{id}`, Home → Outfit anchor card, TS → frame. Move / Trade: visual classes on paint, click + `data-*-location` on seat (so splayed occupants still bubble). Shootout seat highlight uses paint + face CSS. Clear paths also sweep `[data-move-location]` / `[data-trade-location]` so seat listeners do not leak.

## Unfinished
Studio eyeball Move dest on a deed (Hunter Protections case), Trade location, Home dest, TS dest, shootout seat on a deed.
