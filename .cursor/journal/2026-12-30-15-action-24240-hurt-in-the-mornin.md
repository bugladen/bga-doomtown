# This'll Hurt in the Mornin' `_24240`

User: `/create-action 24240`. Last notes: 24220 ship + skill fold. Unrelated.

## Card

JPG + rulebook catalog: Clubs 8, Cost 0, Neutral, qty 2. Title on the stub was `This'll Hurt in the Morning'` — printed title is **This'll Hurt in the Mornin'**. Fix it.

Text: *Cheatin' Resolution: Discard one or two cards of your choice in an opponent's cheatin' hand. Replace them with cards drawn from their owner's deck. If your hand is legal, then for each card discarded, your opponent must either pay you 1 ghost rock or ace the card.*

Hand Cheatin' Resolution. Same hubs as Coachwhip `_24224` (Shootout Resolution + Gamblin' Cheatin' Resolution). Not a Job. Not a Shootout Action.

## What "cheatin' hand" means

Rulebook DRAW HAND: a poker hand. Cheatin' Resolutions fire after reveal. This is `GamblingHand-{id}`, not the play hand. Philip `_24066` discards from the play hand; do not copy that.

Replacements come from each discarded card's **OwnerId** deck, then sit back in the cheatin' player's GamblingHand. After Quickdraw `_24165` those owners can differ from the holder.

## Choice order

"Your choice" is the caster. Unlike Coachwhip, legality does **not** switch who picks the discarded cards. "If your hand is legal" only unlocks the second clause.

Evaluate caster legality at announce, same as Coachwhip. Replacement only mutates the opponent's hand.

Second clause is per discarded card, sequential. Opponent chooses pay 1 GR **to the caster** or ace **that discarded card** (now in discard → Boot Hill). Cannot pay at 0 stash → must ace. Two cards can mix pay/ace.

Ace here is `aceCardFromPlay` on a draw-hand card, not `aceDudeFromPlayByEffect`. The card is not an in-play dude; no bounty.

## Discard timing

Coachwhip discards on announce and has no Back — the next pick is mandatory. Same here: hub click pays/discards/`setUsed`, then caster picks 1–2 cards. Do **not** copy Point Blank's pre-commit Back.

Coachwhip currently skips `setUsed`. Ability-used rule still applies; 24240 will World + `setUsed` like other hand Actions.

## UI

After reveal, opponents only see the log string. Caster cannot click the opponent's `gamblingHand` stock (that row is the local player's own hand). Ship revealed card props in state args and a dedicated picker row. Do not hijack `#gambling-hand`.

## Event

Draw-hand mutation after reveal needs a hub path so the opponent's private hand and the public new rank stay in sync (same reason Quickdraw has `EventDrawHandsExchanged`). New `EventDrawHandCardsReplaced`. Do not reuse exchange. Do not re-fire `EventCheatinHand` (Tommy already resolved at reveal). Gamblin': `syncGamblinHandLegality` after replace so Lowball settle sees the new hand.

## States

- `4024240` caster picks 1–2 cards
- `5024240` opponent pay-or-ace, loops with `stay` when two cards were discarded

Grep'd `States.php`; both ids unused.

## Tests to lock

- Listed in both Cheatin' Resolution windows; absent from Actin' / Shootout Plays / plain Resolution-only scanners as appropriate
- Caster always picks, even when caster is also cheating
- 1 and 2 discards; replacements from deck; hand stays 5
- Legal caster → opponent pay or ace, including 0-stash must-ace
- Cheatin' caster skips pay-or-ace
- One Cheatin' Resolution per cheatin' player
- `actionUsed` [true, false]

## Shipped

`_24240` + `Action_24240` + `State_cheatinResolution24240` (`4024240`) + `State_cheatinResolution24240Pay` (`5024240`). Transition `'24240'` on both Cheatin' Resolution windows. Dedicated revealed-hand picker row. `EventDrawHandCardsReplaced` + hub notify.

Gamblin availability live-evaluates the opponent hand as cheatin', not only the reveal snapshot. After a replacement the list is synced, but a stale "cheatin'" flag must not keep the card legal against a now-legal hand.

Discard after `setUsed` queues `actionUsed` false; I drain `runEvents` after discard so hover matches. First suite run only saw `[true]`.

Shootout tests need both posses seeded. Empty posses make `advanceShootoutResolutionAfterPlay` hop `'end'`.

Cheatin'-caster skip still `activeNextPlayer`s after restore, so a 2-player table lands on the opponent. Same trap as Point Blank.

Suite 1328/0. States integrity green. No live Studio table this turn — picker row and pay/ace buttons are wired, not clicked in a browser.

## Leftovers

- Skill fold done later; see the 2026-12-30-16 note.
- Coachwhip still skips `setUsed`; 24240 does not copy that gap.
- 3+ Gamblin with two cheatin' opponents still auto-picks the first, matching Coachwhip.

## Bug: picker cards not clickable

User reported no card could be selected in cheatinResolution24240. Root cause: the row sits inside `.starting-hand-wrapper`, which is `pointer-events: none` when floating on desktop. Siblings opt back in (`.starting-hand-container`, `.gambling-hand-row .bga-cards_card`); this row never did. Mobile worked by accident because the parked wrapper is `auto`.

Plan: keep the row in the wrapper (that stacking context is already above the shootout overlay) and opt into pointer events. Move it above `#gambling-hand-row` because that row's negative bottom margin (-52 desktop, -140 mobile) pulled the picker underneath it. Also open `#starting-hand-placeholder` if hidden: leaving gamblinResolution hides the Lowball row and closes the placeholder when the play hand is empty, which would hide the picker entirely.

Done as planned. Both steps share `mount24240Panel` / `unmount24240Panel`, which add a labeled backing panel and tooltips. Selectability is painted in `refreshCheatinResolution24240Buttons` so a late active flag still enables the cards. Node ids are `dt-24240-card-{id}` to stay clear of board `card-{id}` lookups. Rejected a modal like the upkeep overlay: that one sits at z-index 10000 over the status bar, where this card's confirm button lives.

Verified in a throwaway local page loading the real Game module (removed afterwards). With pointer-events forced back to none, no card was hit-testable. Chrome MCP wanted pairing, so no live Studio check. No PHP changed, and the repo has no JS test runner.

Lesson: any new child of `#starting-hand-wrapper` needs its own `pointer-events: auto`.

Left alone: `cardsDiscarded` is log-only, so the discard pile count stays stale until the next sync, and acing from discard doesn't refresh that count either. Also, if the deck is empty the just-discarded card can be reshuffled and redrawn, and a later ace would pull it out of the draw hand. Rare.

## Follow-up: discard pile sync + reshuffle edge

User said yes to both.

Sync: `cardsDiscarded` stays log-only (documented contract, other callers already sync elsewhere). Ride the final piles on `drawHandCardsReplaced` as `discards`, same shape as `gamblingHandsDiscarded`, keyed by card owner. Snapshot after the draws so a reshuffle is reflected. `aceCardFromPlay` adds `discard` only when the card came out of a discard pile, so Mugging's payload is unchanged.

Reshuffle is a rules question, not a plain bug. DT2e: resolve sentence by sentence; an empty deck reshuffles the whole discard pile. So the discarded cards legitimately go back in. DT2e and floor rules v1.5 don't say whether "ace the card" still follows them. The only specific ruling is AEG FAQ / compendium 1.9.2: pay or ace as cards are discarded, then redraw. User rejected 1.9.2 as authority on 2026-12-28, and that order contradicts DT2e's sentence order. Asking the user. Sync is done: suite 1330/0, client handlers checked headless.

### Ruling (user, 2026-12-30)
Keep printed order. If a discarded card left the discard pile in a reshuffle, the opponent must pay 1 GR if they can and cannot ace. Applies whether the card sits in the deck or was redrawn. With 0 stash neither option exists, so that card is skipped.

Implementation: auto-pay with a log line, since a one-button prompt adds nothing. Both cards are now discarded before any draw (sentence by sentence); interleaving let the first card be reshuffled without the second. The discard log also moved ahead of the draws so it precedes the reshuffle line. Suite 1335/0.

Separate loose end, not touched: a revealed Joker discarded by 24240 goes to discard, while `discardGamblingHand` aces Jokers after use.

## Follow-up: explain the pay-or-ace choice in the log

User: the log needs to detail what is going on when a choice is made in cheatinResolution24240Pay. Before, paying only showed the generic stash lines (no card named) and acing showed the generic "aces X".

Plan: replace the text on the existing stash / cardAced notifies through optional message + extra-args params on the two shared helpers. _24093 and _24257 add a separate 'message' line instead, which reads as the same ace twice. I prefer one line per choice. Defaults stay untouched for every other caller.

Done. Zero-stash ace gets its own wording because "instead of paying" would imply a choice that didn't exist. The receiver's stash line stays as is. Reshuffle auto-pay keeps the default stash line since its own explanation precedes it and "stays in the discard pile" would be false there. Left out the poker face (5♠): Jokers have none, so it would double every string. Suite 1338/0.
