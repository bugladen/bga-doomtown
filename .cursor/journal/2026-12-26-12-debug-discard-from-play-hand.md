# `debug_DiscardFromPlayHand`

User: add a `debug_` helper that discards the first X cards from the play hand.

Last note today was Circle M Ranch (`_24125`), which gates on play-hand size ≤ 3. A shrink-hand cheat is the obvious Studio companion. Play hand is `Hand-{pid}`; GamblingHand is the draw/poker hand and must stay untouched.

## Order of "first"

Play-hand `location_arg` is the player id (`moveCard(..., $playerId)`), not a pile index. MemoryDeck reindexes args, live BGA does not, so sorting by location_arg would disagree between tests and Studio.

The client HandStock *does* have a stable order: non-deeds before deeds, then by card id (`createStartingHandStock`). "First X" should mean the leftmost cards the Studio player sees. Replicate that sort server-side.

## Behavior

- Signature: `debug_DiscardFromPlayHand(int $count, int $playerId)` — count first, same shape as `debug_SetStash`.
- Invalid player / count ≤ 0 / empty hand → UserException.
- Count larger than the hand discards the rest (Studio "empty this hand" via a big X) rather than throwing.
- Per-card `cardDiscardedFromHand` like Nightfall `discardPlayHandCards`, with a DEBUG log prefix. Reusing the protected Nightfall method would skip the DEBUG prefix and couple DebugTrait to NightfallTrait for no gain.
- Do not advance the state machine.

## Outcome

Shipped `debug_DiscardFromPlayHand(int $count, int $playerId)`. Tests cover HandStock order (deed seeded first, dudes discard first), overflow count empties the hand, GamblingHand / other player untouched, and the three reject paths. Full suite 1077 / 0.

Felt right: matching the on-screen sort. The location_arg trap would have made Studio and MemoryDeck disagree.

## Not doing

- GamblingHand discard
- handCostsChanged (remaining overlays are still valid; discarding does not change other cards' prices)
