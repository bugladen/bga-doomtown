# Mahogany (_24095) — posse-join mill exploration

## Why this note

Parent asked for a concrete implementation plan for "Whenever Mahogany joins a posse, discard the top two cards of your deck." Exploration only — no code shipped this session.

## Key findings (WHY they matter)

1. **No `EventDudeJoinedPosse` yet.** Posse membership is a globals JSON list (`SHOOTOUT_*_POSSE`), mutated only in `ShootoutTrait` via `setPosseIds`. Joins today do *not* go through World events — so card `handleEvent` never sees them. Must add a new event and fire it at every add site.

2. **Add sites today = 2 real join paths only:**
   - `stShootoutBegin` auto-seeds leader + mark (`setPosseIds(..., [$id])`) — these *are* joins per rulebook.
   - `actJoinPosse` appends then `setPosseIds`.
   - `removeDudeFromPosse` / `clearShootoutState` empty the list — **do not** fire join.
   - **Jobs: not implemented.** Job posse formation exists only as printed card text + rulebook; no `JOB_*_POSSE` globals. Future job code must fire the same event or Mahogany will miss job joins.

3. **No deck-mill helper.** `DeckTrait` has `playerDrawCard` / `getCardOnTop` / `shufflePlayerDiscardIntoPlayerDeck` but nothing like "discard top N of deck." Need a new helper (7s5s exemplar: `_05Corncob` mills in `handleEvent` via `getCardsOnTopOfPlayerFactionDeck` + move to discard + notify). Prefer a reusable `discardTopCardsFromPlayerDeck(int $playerId, int $count): list<Card>` so Arnold (_24027) and others can reuse later.

4. **Kung Fu on _24095 is display-only for this ability.** `hasKeyword('Kung Fu')` already matches `"Kung Fu 1"` via prefix. No rating parser exists anywhere. Ability text does not care about KF rating — Keywords array as-is is enough.

5. **Pattern A for the card:** override `handleEvent` on `_24095` like `_24012` — listen for the new join event, if `$event->dudeId === $this->Id`, mill controller's deck. Fire sites queue + `runEvents(true)` (same as Action_24012 boots / casualty discard).

## Feeling

Cleanest force-trigger in the game once the join event exists — no Actin' state, no UI. Risk is incomplete fire coverage when jobs land later; journal this so jobs don't invent a second posse model without events.
