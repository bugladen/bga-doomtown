# Cheatin' hand detection + EventCheatinHand

## WHY

DT2e: a draw hand is cheatin' (illegal) when it needs duplicate suit+value cards from a second deck. Jokers are wild and never create cheatin' by themselves; a hand that was already cheatin' without the joker stays cheatin'. After Lowball, traits / Cheatin' Resolutions need a typed event per cheatin' reveal.

## What landed

- `PokerHand::isCheatin()` / `$isCheatin` — duplicate suit+value on non-joker cards (`fromCards`); on all faces for `fromFaces`
- `EventCheatinHand` (`playerId`, `handRank`) + `EventFactory::createCheatinHandEvent`
- `finishGamblinResolution` queues one `EventCheatinHand` per cheatin' player in Dealer order, then `EventGamblinResolution`
- Lowball reveal log announces Cheatin' when applicable

## Not yet

- Interactive Cheatin' Resolution play window (pass / play ability)
- Card React handlers for traits that fire on cheatin' reveals
