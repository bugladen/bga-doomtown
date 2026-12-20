# Deed _24118 — Shane & Graves Security & Gunslinger Token Lifecycle

## What was implemented
Implemented **Shane & Graves Security** (`_24118`: 5♦, Cost 2, Control 1, Production 1, Private):
> **Controller Shootout, Boot:** A 2-stud Gunslinger token joins your posse at a nearby deed.

Also introduced the reusable Gunslinger token (`_24261`) shootout spawn and cleanup lifecycle:
- `ShootoutTrait::spawnGunslingerTokenInPosse(int $playerId, string $shootoutLocation): Dude`
- `ShootoutTrait::removeGunslingerTokensAfterShootout(): array` (invoked in `stShootoutEnd()`)
- `EventHub::handleDudeDiscarded` & `handleDudeAced` route `Token` cards to `'removed'` instead of Discard/Boot Hill.

## WHY decisions
1. **"Nearby deed" filter**: `"Nearby"` = this location or an adjacent location. Checked `str_starts_with($shootoutLocation, 'Deed-')` AND (`$shootoutLocation === 'Deed-' . $owner->Id || $game->areLocationsAdjacent('Deed-' . $owner->Id, $shootoutLocation)`). Town Square and Homes are adjacent to in-town deeds but are not deeds, so `str_starts_with(..., 'Deed-')` excludes them cleanly.
2. **Confirm-only Shootout state (`SHOOTOUT_24118 = 4024118`)**: Mirrored `State_shootout24094` (`Action_24094`). No target picker is needed because the shootout is already at one location and the controller has one posse.
3. **Token removal timing in `stShootoutEnd()`**: `_24261` says "Remove this token from the game after this shootout." We compute `$leaderWon` for Jobs before removing tokens, then remove any `_24261` in play (even if it fled to Home during the shootout) and strip removed IDs from `$leaderPosse`/`$markPosse` before syncing job posse lists.
4. **Token casualties in `EventHub`**: Tokens cannot live in Discard or Boot Hill. Routing `hasKeyword('Token')` to `'removed'` in `handleDudeDiscarded` and `handleDudeAced` ensures casualty-discarded or casualty-aced Gunslinger tokens disappear cleanly without polluting Discard/Boot Hill piles.
5. **Client notifications**: Added `tokenEnteredPlay` (`placeDudeAtLocation`) and `tokenRemovedFromGame` (`removeCardNode`) in `Notifications.js`, paired with `notifyPosseSync()` so both the board seat and the shootout panel update immediately.
