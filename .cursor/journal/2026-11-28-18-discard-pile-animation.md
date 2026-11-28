# Discard pile: fly card into the icon

## Ask

After shootout-attach discard sync, discarded cards just vanished. Animate them into the discard-pile glyph.

## Approach

Reusable `Utilities.animateCardToDiscardPile(card, fromRect, playerId)` — WAAPI flyer (same family as `animateDudeMove` / GR chips), shrinks+fades into `{playerId}-discard`. Caller removes the source node first and passes the pre-remove rect.

### Origins by notif

| Notif | From |
|---|---|
| `cardDiscardedFromPlay` | Prefer `#dt-shootout-attach-{id}` when on-screen (Dave Hex / sidekick); else board `#card-{id}` |
| `cardDiscardedFromDeck` | `{id}-deck-count` (mill face into pile) |
| `cardDiscardedFromHand` | HandStock `slideTo: discardEl` (bga-cards owns the element — don't clone) |

All three notifs are dynamic-duration (`null` + `releaseNotifQueue`) so the queue waits for the flight.

## WHY shrink (unlike dude-move)

Discard chrome is a small count badge, not a card seat. Full-size landing would look wrong; scale-to-pile + fade reads as "received by the pile."

## WHY shootout origin first

Mid-shootout the player is staring at the panel, not the board goods tuck. Flying from the panel clone matches attention (same reason Soul Blast bolts panel→panel).

## Not doing

- Ace → Boot Hill flight (different pile; separate ask).
- Gambling-hand discard already slides via draw-bonus `exchangeGamblingHandCards`.
- PHP changes — `card` payload already on the discard notifs.

## Feel

Natural follow-up to attach-clone peel: remove + fly, not remove + blink.
