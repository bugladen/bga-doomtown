# 7s5s Risk hand-play exploration (for Doomtown port)

## Orientation

Parent asked how 7s5s plays Risk from hand in High Drama: pay Wealth → announce → resolve → discard-as-played.

## Pipeline (framework, not card-specific)

1. HD hub `HIGH_DRAMA_PLAYER_TURN` → `actHighDramaChooseInHandActionStart` if `playerHasInHandActions`
2. Choose Action (`47`) → optional performer (`471`) → events drain (`472`) → **pay** (`475`)
3. `EventEnteringPayState` + `PAY_STATE_IN_HAND_ACTION` computes discount into globals before pay UI
4. `actPayForInHandAction`: discard pay cards → Risk to PURGATORY → `announceAction` → `setUsed` → RiskPlayed + ActionTriggered + discard-as-played → `actionPaidFor` → player turn events
5. Card Action handles `EventActionTriggered` → card GameState (e.g. Pattern target pick)

## Key paths

- Base: `modules/php/cards/Risk.php` (thin; Wealth via traits)
- Action base: `modules/php/cards/actions/RiskAction.php` (must be in HAND)
- Framework: `FrameworkActionsTrait` actHighDrama*InHand* / actPayForInHandAction
- Args: `ArgumentsTrait` argsHighDramaInHandAction*
- States: 47 / 471–476 in States.php + states.inc.php
- JS: OnUpdateActionButtons (In-Hand Action button), OnEnteringState (hand highlight + pay mode), EventHandlers.payForCard, PlayerActions.onActionCardFromHandPaymentConfirmed
- Exemplar with Pattern B.5 target: Seek Each Devil `_04018` / `Action_04018` (RequiresPerformerSelected + IAbilityThatTargetsCharacters + EventCharacterTargeted gate)

## WHY note for Doomtown

7s5s Risk play is **not** click-Risk-in-hand-first: hub button → action list (cards highlighted) → performer → pay other hand cards (Risk itself unselectable) → ability GameState. Discard happens at pay time (asPlayed), before ability UI — ActionTriggered still resolves off discard-loaded buildCity.
