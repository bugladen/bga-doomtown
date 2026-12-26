# Debug: force a GamblingHand to NOT be cheatin'

User wants the inverse of `debug_ForceCheatinHand`: a Studio flag that makes a Lowball / shootout hand evaluate as legal even if it has duplicate suit+value. Plus a clear helper.

Last session finished Philip `_24066`. That trait cares about "yours is legal", so this flag is useful there too.

## Why a second list, not a ternary on the cheatin' list

`DEBUG_FORCE_CHEATIN_HANDS` is a JSON player-id list. I could encode "forced legal" as a second global rather than overloading that list. Clear/force stay independent of the existing pair; Studio can leave one player forced-legal and another forced-cheatin'.

## Why honor it on Lowball `fromCards`, not only `evaluateGamblingHand`

The 2026-12-23 note: Lowball resolution calls `PokerHand::fromCards` directly (fewer than 5 cards must still evaluate). Force-cheatin' was missed there once. Same trap for force-legal. Extract `applyDebugGamblingHandOverrides()` and call it from `evaluateGamblingHand` **and** both Lowball branches so a third flag later cannot miss Lowball again.

## Why mutual exclusion

If both flags were set, evaluation order would decide. Setting force-legal clears that player's force-cheatin' (and the reverse). Last Studio click wins.

## Why legal wins if both somehow remain

Defensive: if a leftover pair exists, `withCheatin(false)` first. The tester just asked to suppress Cheatin' Resolutions.

## Names

`debug_ForceLegalHand` / `debug_ClearForcedLegalHand` — mirrors `debug_ForceCheatinHand` / `debug_ClearForcedCheatinHand`. Rulebook opposite of cheatin' is "legal" (Philip: "yours is legal").

Rank / cards stay as dealt. Only `isCheatin` is overridden, same as force-cheatin'.

## Outcome

- `debug_ForceLegalHand(playerId)` / `debug_ClearForcedLegalHand(playerId)` (0 = all).
- Global `DEBUG_FORCE_LEGAL_HANDS`. `applyDebugGamblingHandOverrides` is the one place Lowball + shootout consult both flags.
- `setForcedCheatinHand` now also drops the player from the legal list, and the reverse. Without that, Studio could set both and the later click would look ignored.
- Tests: DebugTrait force/clear/mutex + Lowball `stGamblinResolution` honors forced legal. Full suite 1056 / 0.

Felt right to extract the override helper. The 2026-12-23 Lowball miss is why force-cheatin' alone on `evaluateGamblingHand` was not enough then, and I did not want to repeat it.

Studio still needs SFTP for PHP. No UI change.
