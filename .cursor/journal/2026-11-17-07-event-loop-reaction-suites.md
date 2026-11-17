# Reaction suites on every event loop

## WHY

7s5s attaches a reaction / pay / choose-next ability suite to every `stRunEvents` hub so a card can interrupt the drain with a player choice, then resume. Doomtown event loops already queue typed events and `createReactionTransitionEvent('reaction')`, but had nowhere to land until these states existed.

## What landed

- For each `*_EVENTS` hub: `*_REACTIONS`, `*_PAY_FOR_REACTION`, `*_CHOOSE_NEXT_ABILITY`
- Shared state names: `playerReaction`, `playerPayForReaction`, `chooseNextReaction` (zombie + client switch once)
- Scaffold `actReactionForState` / `actPayForReaction` / `actBack` / `actChooseNextReaction` + args
- Integrity test: every `stRunEvents` state must expose `chooseNext` / `reaction` / `pay` / `endOfEvents` / `endOfGame`

## Not yet

- Real React option lists / payment / simultaneous-order logic
- Client `onEnteringState` / buttons for the shared reaction names
