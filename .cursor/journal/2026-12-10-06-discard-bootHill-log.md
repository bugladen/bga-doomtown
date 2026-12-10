# Every discard / Boot Hill move gets a log line

## Ask
"Whenever a card is discarded or placed in Boot Hill, it needs to be announced in the game log."

## Audit (who moves cards into Discard-* / BootHill-*)
Already logged: EventHub (cardDiscardedFromPlay / cardAced for dudes + non-dude play cards), `aceCardFromPlay`, `finishPull` (joker ace / discard), `discardTopCardsFromPlayerDeck`, Nightfall `discardPlayHandCards`.

Silent before this change:
- `JobTrait::discardPlayedHandAction` — message was `''` (my own earlier decision in 2026-12-10-05: "plays X" covered it). User now explicitly wants every discard announced, so it is now `${player_name} discards ${card_inject_code}`. This reverses the silence on purpose; the discard-on-announce timing is unchanged.
- `DeckTrait::discardGamblingHand` (Lowball resolve + tie redraw, shootout draw start, shootout round end) — summary notifs said "Everyone discards their ... hands" with no cards.
- Shootout draw-bonus discard — public line was just "uses their draw bonus".
- `actConfirmShootoutHand` extras beyond five, and the Zombie `shootoutPrepareHand` equivalent.
- `discardAttachmentsToOwnersDiscard` (goods on a casualty dude) — no notif AT ALL, so client also never removed those faces / bumped discard count.

## Design
- `DeckTrait::notifyCardsDiscarded($playerId, $cards, ?$message)` — log-only notif type `cardsDiscarded` (no JS handler; unsubscribed notifs still hit the log, same as the existing `message` type). One arg `cards_inject_code` = inject tokens joined by ", " — the client `logInject` regex replaces every token in the final string, so N cards need no JS change. `cards` = property arrays so hover works for cards opponents never saw. Rule: no `i18n` for inject codes.
- `discardGamblingHand` now logs itself and returns the discarded cards. WHY inside: four callers, one place. Then the two "Everyone discards their ... hands" summaries became `''` (the `gamblingHandsDiscarded` notif still drives the UI) to avoid duplicates.
- Attachments use `cardDiscardedFromPlay` (same as sidekick casualty) rather than the log-only notif, because the client needed the removal anyway. The dude's own discard/ace still comes after via the event.
- Draw-bonus / confirm-hand discards are public names. Rulebook: discard pile is face-up and anyone can look through it, so no hidden-info leak. Kept cards stay hidden.

## Not done / watch
- `handleDudeDiscarded` / `handleDudeAced` in EventHub do NOT move attachments (only the shootout casualty path does, via discardAttachmentsToOwnersDiscard). A dude discarded/aced outside a casualty (e.g. a card effect) would leave goods attached to a dead dude. Rulebook says attached cards go to owner's discard. Separate bug; didn't expand scope.
- Hand Action: log reads "plays X" then "discards X" — slightly wordy, but that is what was asked.

## Tests
ShootoutRound (draw bonus log, confirm-hand extras, exactly-five no log, discardGamblingHand log/empty, casualty goods notif, compare per-player logs + silent summary), StatesTrait Lowball, ZombieTrait prepare-hand, _24216 discard message. Full suite 526 pass.
