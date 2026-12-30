# Rules: ability posse join does not boot the dude

User asked: when a dude joins a posse by an ability, do they boot as normal?

Last session shipped Stakes Just Rose `_24220` and treated a missing `(moving if necessary)` / `(without booting)` as default Form Posses: nearby only, adjacent unbooted dudes boot, adjacent booted dudes cannot join. That is why this question matters. No code change this turn — rules only.

## Answer from DT2e

**No.** An ability that tells a dude to join a posse is a card effect. The dude keeps their current boot state unless the card itself boots them or says they join booted.

## Rulebook

- **Cards Rule All** (`rulebook.txt` ~321–333): via card effect, "do just what the card says" and "disregard the normal rules and restrictions."
- **Via Card Effect** (~764–767, Example 1): a card-effect move can target a booted dude; an unbooted dude does **not** boot when moving.
- **Boot** (~218): you only boot to pay an ability cost, or if an effect instructs you to. "Joins your posse" does not instruct a boot.
- **Shootout Plays** (~914–918): if an ability moves a dude into the shootout, they join the posse and gain **bounty as normal**. Boot is not listed as applying "as normal."
- **Form Posses** (~865–871): adjacent joiners boot, and adjacent booted dudes cannot join. That is the formation procedure, not a tax on every later join.

Private bounty still applies. "Cannot" still beats "can." Movement restrictions that stop the move still stop the join.

## Why the 24220 implementation was the wrong default

I treated missing parentheticals as "use Form Posses." That was a guess from templating, not from the book.

DT2e reworded Reloaded "Move … into your posse" to "joins your posse" on Stakes Just Rose, Shadow Walk, Pinto, Carter's. Reloaded treated those as card-effect moves: from anywhere, booted or not, **without booting**. Reloaded Pinto's "(without booting; this can move a booted dude)" was help text. DT2e Pinto kept a similar reminder. Absence of that reminder on Stakes / Shadow Walk / Ragged Mule / Lunar Leap does not re-impose formation boot.

Parentheticals on Carter's `(from any location)` and La Quema `(moving if necessary)` look like range reminders after the "move into posse" → "joins" wording change. I would not use missing range text as a reason to boot.

## Table today

- `_24220` boots adjacent joiners and rejects adjacent booted / far dudes. That is formation rules on a Shootout play.
- Pinto / La Quema `joinDudeToPosseByAbility` already join without booting the host. That helper matches the ability-join boot rule.
- Prevent-boot Reacts (`_24158` Roan, `_24167` Mechanical Horse, `_24243` Shortcut) still matter for **forming** a posse, when adjacent joiners actually boot.

## If asked to fix

Do not reuse `getPosseJoinInfo` for ability joins. Join without changing boot. Range is a separate question: Reloaded Stakes came from anywhere; DT2e text no longer says "move." I would still let an ability join bring a dude in and move them if needed unless the card names a location, because Shootout Plays talks about abilities that move a dude into the shootout, and Cards Rule All disregards the nearby restriction. Confirm with the user before changing `_24220`.

## User said yes — change the 24220 join

My last reply offered to change 24220 because it boots adjacent joiners **and** uses Form Posses nearby. "Yes" covers both. WHY both: the user's original question was boot, but the offer named nearby in the same sentence, and Reloaded treated this card as a card-effect move from anywhere without booting. DT2e only reworded "Move … into your posse" to "joins your posse." Implementing only the boot half would still leave far / adjacent-booted dudes illegal, which is formation leftover.

Plan: drop `getPosseJoinInfo` and the boot/record/notify path; list any own in-play dude not already in a posse; `joinDudeToPosseByAbility` does move + bounty + event. Board seats stay — dude is not in the panel yet.

## Shipped

`Action_24220` lists own in-play dudes not already in a posse (booted, adjacent, or far). Confirm calls `joinDudeToPosseByAbility` only — no persist boot, no join-boot record, no `cardBooted`. Tests flipped: adjacent unbooted stays unbooted; far dude from Home-102 joins; adjacent booted stays booted. `_24220` suite 9/0. Full `php tests/run.php` 1319/0.

Removed `recordShootoutJoinBooted`: it existed only because 24220 could not call protected `setPosseIds`. `actJoinPosse` still records formation join-boots inline. Dead public helper would have invited the old boot path back.

JS did not change. Highlights already follow PHP `targetDudeIds`; far dudes on the board become selectable once the server lists them. No Studio click this turn.

## Feelings

The original 24220 nearby+boot read felt tidy because Pinto and Carter print waivers. The rulebook never said those waivers are required. I overfit templating. The join fix is the right default for Shadow Walk / Ragged Mule / Lunar Leap later. Don't copy Form Posses onto those cards.
