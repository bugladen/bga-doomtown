# Base Joker class (`Joker.php`) + `_24258` & `_24259`

## Card text (`24258.jpg`, `24259.jpg`)
> This card can only be used for draw hands and pulls. You choose its suit and value. Ace the joker after use.

## What changed
- `modules/php/cards/Joker.php`: turned the thin abstract stub into the shared base class for all Jokers:
  - Shared printed defaults (`Type`, `TypeCode`, `Gang`, `GangCode`, `GangLetter`, `Text` matching the printed card text, `Flavor`, `Keywords`, `Suit = null`, `Rank = null`, `Value = ''`, `Cost = null`).
  - `MIN_VALUE = 1`, `MAX_VALUE = 13`, `SUITS = ['Spades', 'Hearts', 'Diams', 'Clubs']`, `isValidValue()`, `isValidSuit()`.
  - `isInPlay(): bool` always returns `false` ("This card can only be used for draw hands and pulls").
  - `aceAfterPull(Game $game, int $playerId)` and `aceAfterDrawHand(Game $game, int $playerId)` sharing `aceAfterUse()`, moving the Joker to `BootHill-{ownerId}` and emitting `cardAced` with `owner_id`, `card_inject_code`, `card`, and `bootHill`.
- `modules/php/cards/dt2/_24258.php` & `_24259.php`: trimmed down to inherit all shared properties/behavior from `Joker`, setting only per-card metadata (`Code`, `Title`, `Pack`, `PackCode`, `CycleNumber`, `Number`, `Quantity`, `Illustrator`, `Image`).
- `modules/php/DeckTrait.php`:
  - `finishPull()` delegates Jokers to `$card->aceAfterPull($this, $playerId)`.
  - `discardGamblingHand()` delegates Jokers to `$card->aceAfterDrawHand($this, $playerId)` so Jokers used in revealed Lowball and Shootout draw hands are aced to Boot Hill instead of sent to `Discard-{playerId}`.
- `tests/regression/dt2/Joker_Test.php`: added 5 regression tests covering inheritance, printed text/defaults, `isInPlay()`, value/suit validation, `finishPull`, and `discardGamblingHand`.

## WHY
- Previously `DeckTrait::finishPull()` hardcoded Joker acing for pulls, while `DeckTrait::discardGamblingHand()` sent Jokers from Lowball and Shootout draw hands to the discard pile — violating "Ace the joker after use."
- Keeping `actUseDrawBonus` and `actConfirmShootoutHand` on direct `moveCard(..., $discardPile)` is intentional: unrevealed cards discarded during draw-bonus exchange or trimming a Shootout hand down to 5 cards were NOT used in the draw hand, so they go to discard rather than Boot Hill.
- Centralizing the shared fields and `aceAfterPull`/`aceAfterDrawHand` on `Joker` means future expansion Jokers only need to extend `Joker` and set their card-specific metadata.
