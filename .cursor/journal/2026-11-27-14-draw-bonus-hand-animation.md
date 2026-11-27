# Draw bonus: animate discard + redraw (not full hand refresh)

## Ask

When Use Draw Bonus fires, don't refresh the whole gambling hand — fly discarded cards to the discard pile, then fly new draws from the deck into the hand.

## Why the old path felt like a refresh

`actUseDrawBonus` already discarded + drew on the server, then sent private `gamblingHand` with the *final* hand (+ unused `drawn`). Client `notif_gamblingHand` → `showGamblingHand`, which diffs by full id-set and on mismatch **removeCards(all) + addCards(all)**. So every surviving card also left and came back.

## Approach

Keep one private `gamblingHand` notif (don't invent a second type) but enrich it:

- PHP: `discarded` (props before move), `drawn`, `discard` pile snapshot, plus existing `hand` / `deckCount`
- Client: if `discarded.length` and stock exists → `exchangeGamblingHandCards`:
  - `removeCards(..., { slideTo: #player-discard })`
  - `addCards(..., { fromElement: #player-deck-count }, true)` (chained pulls)
- `gamblingHand` notif duration → dynamic + await + `releaseNotifQueue` so the queue waits for the flights

WHY bga-cards slideTo/fromElement instead of a custom flyer: HandStock already owns the card elements; same API Studio docs recommend. WHY not FLIP-after-add like 7s5s drawCard: their issue was styling after create; our `setupFrontDiv` paints the image at create time, so fromElement should show the face.

## Fallback

No gamblingHand stock yet → still `showGamblingHand(final)` (full mount). Missing pile icons → fadeOut / plain add.

## Tests

`ShootoutRound_Test` — draw bonus discards then redraws; asserts discarded+drawn+hand+discard on the private notif.

## Studio check

Use draw bonus with 1–2 selected: cards should slide to discard icon, then replacements slide from deck count into the fan; survivors stay put.