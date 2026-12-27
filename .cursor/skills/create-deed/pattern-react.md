# Pattern React — printed React on a Deed

> Part of **create-deed**. Open from [SKILL.md](SKILL.md) when Text prints **React**. Keep WHYs intact.

Printed **`<b>Controller React…</b>`** / **`<b>React…</b>`** is an optional you-may window after a typed World event. It is **not** Pattern A `handleEvent` on the Deed, **not** `Action_NNNNN`, and **not** Actin'. Canonical: **The Gomorra Gazette `_24126`**.

Dave `_24086` is a printed React that still uses a shootout-only confirm GameState (`State_shootout24086`). Do **not** clone Dave for a React that can fire from Noon, Private join, Resolution, or a Job. Gazette is the first React that uses the shared 7s `playerReaction` hub.

7s analogue: `IHasReactions` + `Reaction_NNNNN` + `createReactionTransitionEvent` + `playerReaction` + `actReactionForState`. Doomtown names are `IHasReacts` / `React_NNNNN` / `React`. Copy the 7s **event hub**, not 7s theme.

## Card class

```php
class _NNNNN extends Deed implements IHasReacts
{
    use ReactTrait;

    public function __construct()
    {
        parent::__construct();
        // … stats / Text / Keywords …
        // WHY: Printed Reacts live in React_NNNNN, never on the Deed and never as Action_NNNNN.
        $this->Reacts = [
            new React_NNNNN(),
        ];
        $this->resetCard();
    }
}
```

`Deed::getPropertyArray` already calls `addReactProperties` when `IHasReacts`. Hover needs `reacts[]` + `available` for Used strikethrough. Do not bypass.

Skip `__wakeup` while pre-production. `DeckTrait` already calls `updateReactOwnerIds` on insert, and `getCardObjectFromDb` repairs `OwnerId <= 0`. Printed Reacts are in-play only (`.cursor/rules/actions-in-play.mdc`) — keep `parent::isAvailableToPlayer`. `CardReact` already gates in-play, `ControllerId`, and unused.

## React class

Path: `modules/php/cards/<expansion>/reacts/React_NNNNN.php`  
Extends `CardReact`. `$this->Name` is `clienttranslate(...)`.

Required:

1. **`handleEvent`** — `parent::handleEvent` first (Nightfall Used refresh). Gate the printed trigger. Queue `EventFactory::createReactionTransitionEvent($controllerId, $owner->Id, $this->Id, $contextId)`.
2. **`getReactDescription`** — `parent::getReactDescription($game)` then append the `${you} may …:` prompt. `${you}` is a BGA client token.
3. **`getReactButtonProperties`** — Use / Pass (or Decline). Button key is `react`, not 7s `reaction`.
4. **`performReact`** — Pass/Decline: `nextState('done')` only. Use: pay costs, apply effect, reload after Boot, `setUsed($game, true)`, `runEvents`, `nextState('done')`.
5. **Boot cost** (if printed) — `EventCardBooted` only. Gate unbooted in `handleEvent`, `isAvailableToPlayer`, and resolve.

Pass / Decline is **not** use: do not Boot, do not `setUsed`. After Pass, a later matching event the same turn may open the window again.

## Trigger payload: `contextId`, not React fields

The React window is a **later BGA request**. `getOwningCard` reloads the deed from DB. Fields stashed on the React composite (`pendingDudeId`, …) can vanish: `IsUpdated` may have been set on a discarded copy, World flush never sees the RAM card, the next request unserializes a fresh deed.

7s already has `EventTransition::$contextId`. Put the triggering card id from the event on that field. World drain writes `Game::TRANSITION_CONTEXT_ID`. Description and resolve read that id (Gazette also checks `TRANSITION_INTERNAL_ID === $this->Id` so a later React cannot inherit another window's context) and the **live** board (Gazette: `ModifiedInfluence`, floor 0).

Do **not** snapshot payout at trigger unless the card text requires the value at that moment. After Gazette's bounty increase, read current influence.

If a later React needs two ids, 7s still has one `contextId`. Do not invent a second stash on the composite.

Regression must reload the deed from DB the way the next request does (`getCardObjectFromDb` + `getReactDescription` / payout). A suite that keeps one FakeGame World can hide a 0-value prompt (Gazette + Miranda `_24082`: live table paid 0 Ghost Rock while tests still saw 1).

## Trigger rules (Gazette)

| Printed | Implementation |
|---|---|
| **After** an opposing dude's bounty increases | `EventDudeBountyChanged` with `$event->bounty > $event->previousBounty`. "After" = bounty already persisted. 0→1 and 1→2 both count (amount event, not the Wanted edge). Decrease / no-op silent. |
| **Opposing dude** | `ControllerId` ≠ Gazette controller, **any location**. Default opposing ruling. Do not invent nearby. |
| **Controller React** | Deed `ControllerId`. Control flip: new controller reacts to the former controller's dude. |
| Unbooted + unused + in play | Booted / Used / hand copy silent. |
| Influence 0 | Still legal (gain 0). |
| Own dude | Silent. |

Reuse an existing World event when the meaning matches (`.cursor/rules/world-events.mdc`). `setBountyOnDude` / `addBountyToDude` already queue `EventDudeBountyChanged`.

## Shared hub (do not add a card GameState)

High Noon / shootout / job plays drain with `runEvents(true)`. Those states have no `reactEvents` transition.

Framework already:

1. **skipTransitions** peeks and **leaves** only `EventTransition` whose `transition === 'reaction'`. Other transitions (hand Job `'24216'`) still drain silently.
2. After the play's own drain/logs, `openPendingReactWindow($resume)` `jumpToState`s `PLAY_REACT_EVENTS`.
3. Hub `stRunEvents` delivers the reaction transition → `playerReaction`.
4. `actReactionForState` dispatches to `reactFromCard` → `performReact`.
5. `'done'` returns to the events hub. Empty queue → `PLAY_REACT_RESUME` → `stReactPlayResume`.

A new React only queues the transition and implements `React_NNNNN`. Do **not** add `"NNNNN"` hub keys, `State_highNoonNNNNN`, or a Dave-style confirm state.

### Resume chokes (already wired for Gazette)

If a bounty (or other React trigger) can happen here, the caller must drain, then `openPendingReactWindow`:

- `advanceHighNoonAfterPlay`
- `advanceShootoutPlaysAfterPlay` / `advanceShootoutResolutionAfterPlay`
- `stShootoutBegin` / job opposed shootout begin
- shootout / job posse join (Private bounty + Kidnappin join bounty)

`fireDudeJoinedPosse` must drain Kidnappin `addBountyToDude` before the form window continues.

`stReactPlayResume` reuses the advance helpers with `$fromReactResume = true`. Those helpers normally `nextState('next')` / `'end'`. `PLAY_REACT_RESUME` only lists named destinations (`highNoon`, `shootoutPlaysCheck`, `shootoutEnd`, …). Shootout plays also stash `REACT_RESUME_SHOOTOUT_ENDED` because the first advance returns before reading `endedByAbility`.

Wanted / bounty events sit at MEDIUM priority; reaction transitions at `REACTION_PRIORITY`. skip drain still delivers BecameWanted before peeking the React.

Clockwise-from-Dealer when two copies trigger: still FIFO. Unique-per-owner means 2p has at most one Gazette. Do not invent a second ordering hub until a second any-phase React lands.

## Status bar + JS

`playerReaction` lives on the **core** `OnEnteringState.js` / `OnUpdateActionButtons.js`, not the `.dt2` card layer. Shared `actReactionForState` / `onReactForState`.

PHP `argsForStatePrivate` returns 7s shape `_private.active.args` (`buttons`, `descriptionmyturn`). `Game` calls `notify->alwaysMergePrivate()`, so the live client sees `{ buttons, descriptionmyturn }` flattened. `onEnteringState` wraps that as `args.args`. Use `resolvePlayerReactionArgs` — do not read only `_private` (empty bar, no buttons).

Paint the prompt with `applyPlayerReactionTitle` → `this.bga.statusBar.setTitle(_(descriptionmyturn))`. Do **not** call 7s `updatePageTitle()` — this project uses the new BGA Game class; that helper is missing, buttons still appear, the bar stays blank. `onUpdateActionButtons` runs **before** `onEnteringState` on ACTIVE_PLAYER, so paint the title there too.

`states.inc.php` `playerReaction` `descriptionmyturn` is empty on purpose; the React fills args.

### Breadcrumb (`CardReact::getReactDescription`)

7s: in play `{Name} > Reaction: `; hand `Faction Hand > {Name} > Reaction: `. Doomtown:

- In play: `{Title} > React: `
- Play hand (`Hand-{pid}` or `hand`): `Play Hand > {Title} > React: `
- GamblingHand is the shootout / Lowball fan — do **not** prefix it as Play Hand
- Do not invent a street-location prefix for in-play deeds

Subclass only appends the prompt. Do not rewrite Noon / Job GameState bars (`Mugging: ${you}…`) as React breadcrumbs — those are not Reacts.

## Ghost Rock

`addGhostRockToStash` + `stash` notify with `card_id` (deed id) so GR flies from `#card-{id}` to Stash. Same as Clanton Ranch `_24114`.

## Used

`setUsed($game, true)` after Boot reload (`$owner->getReactById($this->Id)` on the reloaded deed). `runEvents` so `actionUsed` strikes hover. Nightfall: `CardReact` already clears Used on `EventNightfallRefresh` — keep `parent::handleEvent`. See `.cursor/rules/ability-used.mdc`.

## Gazette recipe (`_24126`)

Printed: *Controller React, Boot: After an opposing dude's bounty increases, gain ghost rock equal to their influence.* Private. Diamonds 8. Cost 3 / Control 1 / Production 1.

| Clause | Hook |
|---|---|
| After opposing bounty increases | `React_24126::handleEvent(EventDudeBountyChanged)` + `createReactionTransitionEvent(..., $dude->Id)` |
| Boot | `EventCardBooted` on Use |
| Gain GR = influence | live `ModifiedInfluence` from `TRANSITION_CONTEXT_ID` |
| Optional | Pass leaves unbooted / unused |

## Regression (`_24126_Test.php`)

- Metadata, Private, hover `reacts[]` + `available`.
- Opposing bounty increase queues; own dude silent; decrease silent; booted / hand / Used silent.
- Use boots, pays live influence, marks Used, one `cardBooted`, `stash` + `card_id`; Pass leaves unbooted and unused. Pass then a later increase queues again.
- Prompt: in-play breadcrumb `The Gomorra Gazette > React:`; args ship Use + Pass. Reload the deed from DB and the prompt / payout still use `TRANSITION_CONTEXT_ID` (Miranda `_24082` influence 1, not 0).
- Hand-location description uses `Play Hand > {Title} > React:` even though Gazette cannot React from hand — CardReact owns that prefix.
- Control flip: new controller queues against the former controller's dude.
- Noon bounty play `advanceHighNoonAfterPlay` jumps `PLAY_REACT_EVENTS` instead of advancing High Noon. After Pass, `stReactPlayResume` uses named `highNoon`, not `'next'`.
- 3-player: two Gazettes from distinct owners both queue on one opposing increase (FIFO; clockwise-from-Dealer is still a later pass).
- Nightfall refresh clears Used.

Hub / skipTransitions / resume-key coverage also lives in `tests/regression/framework/World_Test.php` and `FrameworkActions_Test.php` — extend those if you add a new play choke that can raise a React trigger.

## Do not

- Put React resolve on the Deed or as `Action_NNNNN`
- Clone `State_shootout24086` for an any-phase React
- Stash trigger ids on the React composite
- Leave every `EventTransition` queued during skipTransitions
- Read only `args._private` on the client
- Call `updatePageTitle()` on the new BGA Game class
- Treat Pass as Used
- Invent nearby / opposing when Text omits them
