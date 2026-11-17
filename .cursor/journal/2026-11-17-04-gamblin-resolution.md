# Gamblin' resolution → Dealer

## WHY

After everyone confirms Lowball, the table needs a deterministic reveal/compare using DT2e Poker Hand Ranks + Tied Hand Ranks (aces low, comparison table on ties). Lowest hand becomes Dealer for the day; coin-toss Dealer only mattered until this point.

## What landed

- `PokerHand` evaluator (ranks 1–11, Dead Man's Hand, ace-low straights, Tied Hand Ranks keys)
- State `GAMBLIN_RESOLUTION` after `GAMBLIN` confirm
- Log: each player’s faces + hand rank; identical lowest hands redraw; winner → `dealer` notif / chip
- Client: `lowballHandReveal` / `lowballTie` subscriptions (dealer chip already via `notif_dealer`)

## Not yet

- Pot payout (2p take-all / multiplayer 2+1 split)
- Cheatin’ Resolution window before final compare
- Explicit joker suit/value choice UI (Lowball auto-assigns for lowest hand)
