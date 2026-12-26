# _24119 Killer Bunnies Casino

User: `/create-deed 24119`.

Last deed today was Hustings `_24110` (continuous −1 influence at home). This one is not that family, and not Pattern B.

## Art / stub / DTDB

JPG + DTDB card page: Public • Saloon • Casino. Cost 3 / Control 1 / Production 2. 6 of Diamonds. Illustrator David Hovey.

Printed: *The controller of this deed may discard one additional card each Nightfall.*

Stub already matches. No Text lie this time.

## Ability shape

Pattern A trait. No Actin', no Boot, no Used, no GameState.

Nightfall already has `getNightfallDiscardAllowance()` returning hardcoded 1. The Nightfall journal from 2026-11-21 said card effects would override that later. This is that later.

Plan:
- `Card::getNightfallDiscardAllowanceBonus` default 0. WHY on Card, not Deed: DT2 also prints this Nightfall-discard shape on 108 Gracious Gifts (Outfit) and Alexander Sequoia (Dude). A Deed-only hook would make those cards silent when they land.
- `getNightfallDiscardAllowance` starts at 1 and sums the bonus from in-play deeds, dudes, and home outfits. Recompute from the board each Nightfall — no cached allowance to stale after a control flip.
- `_24119` returns +1 when in play and `ControllerId` is the Nightfall player.

## Rules notes

- Controller, not owner. Flip control, the other player gets the extra discard.
- Trait while in play (rulebook p. 8). Booted still applies. Text never says unbooted.
- "May" stays optional: existing Nightfall UI already lets you discard 0..allowance. Raising 1 → 2 is the whole effect.
- Unique per owner. Same player controlling two copies (own + stolen) stacks to allowance 3. Test that; do not put two Unique copies under one owner.

## Outcome

- `_24119` overrides `getNightfallDiscardAllowanceBonus` → +1 for its controller while in play.
- `Card` default 0; `NightfallTrait::getNightfallDiscardAllowance` sums deeds + dudes + home outfits on top of 1.
- Tests: `tests/regression/dt2/_24119_Test.php`. Full suite 1104 / 0.

Felt right: this is a query at Nightfall time, not an event edge. The existing 0..allowance UI already implements "may".

## Nightfall begin log

User: at the beginning of Nightfall, announce that the Killer Bunnies player may discard up to two cards.

User said "owner". Printed text and the allowance hook use **controller**. The log names the controller so a control flip stays honest.

Announce from `_24119::handleEvent(EventNightfallBegin)`, not `stNightfallBegin`. WHY: NightfallTrait stays generic; 108 / Alexander can log their own Nightfall discard traits later. Allowance in the log is `getNightfallDiscardAllowance` so one casino prints 2 and a stacked controller prints the real total.

Wording: printed text is optional ("may"), so the log says the controller **may discard up to N cards**, with the deed inject badge. User asked for "up to two"; the number is the real allowance so stacked copies stay honest.

`EventNightfallBegin` drains in `NIGHTFALL_BEGIN_EVENTS`, after `IT IS Nightfall` and before any player's discard window. That is still the beginning of Nightfall.

Shipped: `_24119::handleEvent` logs it. Tests cover in-play announce, hand silence, controller after flip, booted, stacked allowance 3. Full suite 1111 / 0. Felt like the right place — the deed already owns the Nightfall-discard bonus, so it owns the log too.

## Not doing

- Pattern B / states / JS actin. Nightfall client already reads `args.allowance`.
- `__wakeup`
- Implementing 108 / Alexander. Only the shared hook so they can plug in later.
- Skill update unless asked. (Asked later the same day — journal 19.)
- Live Studio table this turn. No Studio session; regressions cover controller, boot, hand, flip, leave, stack, the discard action, and the Nightfall-begin log.
