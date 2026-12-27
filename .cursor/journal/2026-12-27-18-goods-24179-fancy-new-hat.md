# Goods `_24179` — Fancy New Hat

Last work was the dude value badge restack. User asked `/create-good 24179`, then: use the 7s eventCheck model.

## Printed (JPG)

Fancy New Hat, Neutral, Attire, Cost 1, K♥, +1 influence. Text: *This dude's influence cannot be reduced by other players' abilities.* Flavor matches the stub.

Stub already had stats/keywords. Missing piece is the immunity.

## Rules I am implementing

Rulebook: **abilities** are bold timing paragraphs; **traits** are plain text. Hustings is a trait.

AEG FAQ (DTR / Version 004):
- Only prevents reductions from the point the hat is equipped (not retroactive).
- Does not protect from traits (Hustings) or your own effects.

Printed DT2e text agrees: "other players' abilities". Pinebox compendium line "any subsequent influence reductions are ignored" is broader than the card and the FAQ — I am not following that generalization.

Nightfall expiry of a temporary +1 is the effect ending, not an ability reducing influence.

Losing a goods +influence because the goods left play is also not this event.

## Why eventCheck, not a silent floor in refresh

User explicitly asked for the 7s eventCheck model. The hat vetoes a typed *reducing* event by throwing, same as Shackles on `EventCardMoving`. `EventCardInfluenceChanged` is after the fact and would be the wrong place to undo a reduction.

Hustings stays on `getDeedInfluenceBonusForDude` and never raises the reducing event. Own Mayor's Office −1 still applies because the event's `playerId` is the ability controller.

## Framework traps

1. `World::queueEvent` swallows exceptions and logs them. A player click must `eventCheck` **before** boot/mutate so `UserException` reaches BGA. Mayor's Office currently boots then applies −1; check first.
2. `World::buildWorld()` skips `Dude-{id}`. Live BGA is a new request per action, so the hat would never see `eventCheck` unless attachments are loaded. Faithful Hound Nightfall tests already `addCardToWorld` for this. Loading attachments in `buildWorld` is the 7s `buildCity` equivalent and is required for the veto to work on the table.

## Choke points

- `addTurnInfluenceToDude` / `addNextNoonInfluenceToDude` when amount < 0
- Mayor's Office `resolveInfluenceMode` before boot
- Future Farnum / Blood Curse should hit the same helpers

Do not eventCheck inside `handleEvent` (7s shackles audit: `runEvents` does not catch `UserException`).

## Shipped

- `_24179::eventCheck` vetoes `EventCardInfluenceReducing` when the ability controller is not the host's controller.
- `EventCardInfluenceReducing` + factory + Events short name. Permission-only: callers `eventCheck` it; they do not `queueEvent` it (`queueEvent` swallows throws).
- `LocationTrait::eventCheckAbilityInfluenceReduction` resolves ability controller from the source card. `addTurnInfluenceToDude` / `addNextNoonInfluenceToDude` call it when amount < 0.
- Mayor's Office checks minus **before** boot so a veto does not leave the deed booted / Used.
- `World::buildWorld` now loads `Dude-{id}` stacks. Without that, a fresh BGA request never walks the hat's `eventCheck`. This also lets attached Actions see NightfallRefresh without the old `addCardToWorld` test crutch.
- Tests: `_24179_Test` (12), EventFactory, World buildWorld attachments. Full suite 1204 passed.

## What I did not do

- Did not follow the Pinebox "any subsequent influence reductions" wording.
- Did not treat discarding a +influence goods as an influence-reduction ability. The bonus leaves with the card.
- Farnum `_24038` and Blood Curse `_24189` are still stubs. When those Noon −influence abilities land, they must go through the Turn/NextNoon helpers (or call the same eventCheck before boot).
- Did not add a hover Condition badge. Printed text is enough; Hiding in the Shadows uses a Condition because the protection is timed and otherwise invisible.

I like the reducing-event split. Using `EventCardInfluenceChanged` would have been too late, and stuffing a helper-only gate would have ignored the user's 7s steer.
