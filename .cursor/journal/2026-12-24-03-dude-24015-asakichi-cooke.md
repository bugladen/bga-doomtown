# Asakichi Cooke (_24015)

## Card text
> **Noon:** Discard a card to move one of your other dudes from this location *(without booting, even if booted).*

Stats/art verified against `misc/Assets/jpg/image_store/24015.jpg`: Rank 3 Spades, Anarchists, Cost 3, Bullets 0 Draw, Influence 1, Upkeep 0, no keywords.

## What changed
- `modules/php/cards/dt2/actions/Action_24015.php`: Noon `CardAction` (no Boot cost; usable while Asakichi is booted or unbooted). Gates on in-play + valid play location + ≥1 card in play hand + ≥1 other dude controlled by player at Asakichi's location + ≥1 other play location. Resolves by discarding the chosen hand card (`moveCard` + `cardDiscardedFromHand`), moving the chosen dude without booting (`moveCard` + `moveDude` preserving `Booted` + `refreshDeedControlAfterMove`), marking `Action_24015` Used (`addCardToWorld` + `setUsed(true)` + `runEvents(true)`), and calling `advanceHighNoonAfterPlay()`.
- `modules/php/cards/dt2/_24015.php`: wired `IHasActions` + `ActionTrait` + `Action_24015`.
- `modules/php/States.php`: added `HIGH_NOON_24015 = 4024015`.
- `modules/php/States/dt2/State_highNoon24015.php`: single-state GameState accepting `actConfirm24015(int $discardCardId, int $dudeId, string $location)`, `actBack`, and `zombie`.
- `states.inc.php` & `FrameworkActionsTrait.php`: added `"24015" => States::HIGH_NOON_24015` transitions and `transitionToChosenNoonAction` dispatch.
- Client JS (`OnEnteringState.dt2.js`, `OnUpdateActionButtons.dt2.js`, `OnLeavingState.dt2.js`, `PlayerActions.js`): single-state UX combining `startingHand.setSelectionMode('single')`, `applyActinDudeHighlights()` (auto-selecting when only 1 eligible dude), and `dt-move-selectable` destination highlights.
- `tests/regression/dt2/_24015_Test.php`: metadata, availability gates, happy path, booted Asakichi + booted target dude, rejections, Nightfall refresh, and state wiring.

## WHY
- **Single GameState for all 3 picks (hand card, dude, destination):** Splitting into 3 states would require persisting intermediate picks in globals and extra Back transitions. Since all 3 selections live in distinct UI regions (play hand, board dude seats, board location seats), one state lets the player pick in any order and confirm once, with zero server round-trips before confirmation.
- **No Boot gate on Asakichi:** The printed timing is `Noon:` (not `Noon, Boot:`), so Asakichi can use the ability while booted and does not boot when resolving.
- **Mirrored `Action_24155` (Mustang) for move-without-booting and `NightfallTrait` for `cardDiscardedFromHand`:** Reuses the exact notification payloads and deed-control refresh path rather than inventing a new move or discard helper.
