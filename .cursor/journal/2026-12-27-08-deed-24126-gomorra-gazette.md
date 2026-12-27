# _24126 The Gomorra Gazette — first playerReaction React

User: `/create-deed 24126`. "This is the first React ability. Use 7s as exemplars."

Last work: Railroad Station `_24141` + skill fold-in. Nothing leftover.

Dave `_24086` already shipped a printed React, but that was a shootout-only confirm GameState. The journal on 2026-11-28 said the shared `playerReaction` hub was still a scaffold. 24126 is the first React that can fire from any phase (Noon bounty, Private join, Resolution Baker, Kidnappin job join). Dave's one-off state cannot host that. User asked for 7s exemplars, so this turn fills the scaffold rather than cloning Dave.

## Art / stub / DTDB

JPG + DTDB + stub agree. Private. Diamonds 8. Cost 3 / Control 1 / Production 1. Illustrator Charles Daugherty. Quantity 2.

Printed: *Controller React, Boot: After an opposing dude's bounty increases, gain ghost rock equal to their influence.*

## Ability shape

Not Pattern A `handleEvent` on the Deed. Not `Action_24126`. `IHasReacts` + `React_24126` (7s `Reaction_*`).

Trigger: `EventDudeBountyChanged` with `$event->bounty > $event->previousBounty`. Decrease and no-op sets do not fire. 0→1 and 1→2 both count (amount event, not Wanted edge).

"Opposing dude" = `ControllerId` of the dude ≠ Gazette controller. Any location. Default opposing ruling. Do not invent nearby.

"After" = bounty already persisted. Influence read at resolve (`ModifiedInfluence`, floor 0). Snapshot at trigger only if the dude left play.

Boot is the React cost. Unbooted + unused + in play + controller. Influence 0 still legal (gain 0).

Pass / Decline does not Boot or `setUsed`.

## Framework (7s)

`states.inc.php` already had reaction suites on phase event hubs. High Noon / shootout / job plays never drain through those hubs — they `runEvents(true)`. skipTransitions used to consume `EventTransition` without leaving the play state.

Do:
- skipTransitions peeks and **leaves** `EventTransition` queued (do not deliver twice).
- React queues `createReactionTransitionEvent` like 7s.
- After the play's own drain/logs, `openPendingReactWindow($resume)` `jumpToState`s `PLAY_REACT_EVENTS` (2280). WHY jump: play states lack a `reactEvents` transition; adding that key to every Noon/shootout/job state is the later 7s-shaped cleanup.
- `stRunEvents` on that hub opens `playerReaction`. `actReactionForState` dispatches like 7s `actReactionForState`.
- Resume token in `REACT_RESUME` so High Noon can still `advanceHighNoonAfterPlay`, shootout begin can still open form-posse, join can stay on the form window.

Clockwise-from-Dealer ordering when two Gazettes trigger: not this turn. 7s drain already offers one queued reaction at a time. Unique-per-owner means 2p has at most one Gazette. 3p FIFO is acceptable until a second bounty React lands.

Dave stays on `State_shootout24086`. Migrating him onto this hub is a follow-up, not a silent rewrite.

## Resume chokes

- `advanceHighNoonAfterPlay`
- `advanceShootoutPlaysAfterPlay` / `advanceShootoutResolutionAfterPlay`
- `stShootoutBegin` / job opposed shootout begin
- shootout / job posse join (Private bounty + Kidnappin join bounty)

`fireDudeJoinedPosse` did not drain Kidnappin `addBountyToDude`. Drain after that callback so Gazette sees the event before the form window continues.

## Resume transitions (caught before ship)

`stReactPlayResume` reuses `advanceHighNoonAfterPlay` / shootout advance helpers. Those helpers `nextState('next')` or `'end'`. `PLAY_REACT_RESUME` only lists named destinations (`highNoon`, `shootoutPlaysCheck`, …). A live table would have died on an illegal transition after the first Gazette window. Fix: `$fromReactResume` picks the resume-state key. Also stash `REACT_RESUME_SHOOTOUT_ENDED` because the first plays-advance returns before reading `endedByAbility`.

## skipTransitions: reaction only

Leaving *every* `EventTransition` queued would strand hand-Job hops (`24216`) that still drain with `runEvents(true)` in some boot paths, then surprise-hop from the React hub. Only `transition === 'reaction'` stays queued. Non-reaction transitions keep the old skip consume-without-hop.

Wanted / bounty events sit at MEDIUM (3); reaction transitions at REACTION_PRIORITY (6). skip drain still delivers BecameWanted before peeking the React. Good.

## Tests / leftover

Full suite 1156 passed. Influence payout uses live `ModifiedInfluence` after `addBountyToDude` refresh — `_24070` printed Influence is 1, so stash is 5+1.

Clockwise-from-Dealer when two Gazettes trigger is still FIFO. 3p test only asserts both queue. Migrating Dave `_24086` onto this hub is still a follow-up.

No live BGA table this session. JS buttons exist; Studio play is the remaining smoke.

## Empty playerReaction bar (Studio)

User hit playerReaction with a blank status bar and no buttons. PHP args were fine in tests (`_private.active.args.buttons`). The client only looked under `_private`. Doomtown calls `notify->alwaysMergePrivate()`, so BGA flattens `active` onto the state args. Live payload is `{ buttons, descriptionmyturn }`; enter wraps that as `args.args`. Actin' already handled both `args._private.actions` and `args.actions`. React UI copied 7s `_private` paths and missed the merge. Fix: `resolvePlayerReactionArgs` walks merged and unmerged shapes.

`create-deed` checklist Pattern B Actin' items do not apply — this is a React, not Noon. Hover `reacts[]` is on Deed when `IHasReacts`.

## Message bar breadcrumb (this follow-up)

User: populate the React message bar from 7s exemplars. Example they named: hand plays start `"Play Hand > "` then the card name.

7s is not one prefix. `CardReaction::getReactionDescription` is `$owner->Name . " > Reaction: "`. `RiskReaction` overrides to `"Faction Hand > %s > Reaction: "`. Subclasses only append the prompt (`parent . '${you} may …:'`). Current Gazette skipped the parent and wrote `Title: You may boot…` — that is why the bar looks unlike 7s.

Doomtown mapping:
- In play: `The Gomorra Gazette > React:`
- Play hand (`Hand-{pid}` or `hand`): `Play Hand > {Title} > React:` — Doomtown's UI label is Play Hand, not Faction Hand.
- GamblingHand is the shootout/Lowball fan, not Play Hand; do not prefix it.

Put the breadcrumb on `CardReact`, not in React_24126, so the next printed React inherits it. Gazette then does `parent::getReactDescription` + `${you} may boot to gain N Ghost Rock:`. Keep `${you}` as a BGA client token (single-quoted / inside clienttranslate). Do not invent a street-location prefix for in-play deeds — 7s in-play reactions do not.

Shipped. Gazette live bar is `The Gomorra Gazette > React: ${you} may boot to gain N Ghost Rock:`. Play-hand prefix is on `CardReact` even though Gazette cannot React from hand — the next hand React should inherit it. GamblingHand stays unprefixed as Play Hand. Client already copies `descriptionmyturn` into the status bar; no JS change.

## All Reacts + Mugging (follow-up)

User: "All reacts need breadcrumbs. 24216, whose react does not come from the hand still needs a breadcrumb."

24216 is Mugging, a hand Noon Job, not a printed React. After pay+announce the Action is discarded (`discardPlayedHandAction`), so the mark / boot-att / ace-att bars are not "from the hand" anymore. They still used `Mugging: ${you}…` with a colon. User wants the `>` breadcrumb even when Play Hand does not apply.

Did:
- Dave `_24086` is the other printed React. His window is still `State_shootout24086`, not `playerReaction`, so CardReact's description never reached the bar. Put the prompt on `React_24086::getReactDescription` (parent breadcrumb + prompt) and point the GameState `descriptionMyTurn` at the same `Dave "Slim" Gorman > React: …` string.
- Mugging's three GameStates: `Mugging > ${you}…` — no Play Hand prefix, because the card is already in discard.

Did not sweep every Noon/Shootout Action state (`B & B Attorneys: …`). User said reacts, then named 24216. If they want every card ability bar, that is a later pass.

## Gazette bar still blank (Studio screenshot)

User attached the live React bar: Boot / Pass buttons, no title at all. Also: Mugging is not a React — revert those breadcrumbs.

PHP `descriptionmyturn` is fine in tests. Buttons prove `resolvePlayerReactionArgs` finds the args. The client then did 7s `updatePageTitle()`. Doomtown is the new BGA Game class (`this.bga.statusBar`); that method does not exist here. Enter throws (or no-ops), `states.inc.php` `descriptionmyturn` is `''`, so the prompt stays empty while buttons from `onUpdateActionButtons` still show. `onUpdateActionButtons` also runs *before* `onEnteringState` on ACTIVE_PLAYER, so the title has to be painted there too.

Fix: `this.bga.statusBar.setTitle(_(descriptionmyturn))` from enter and from the button refresh. Revert Mugging to `Mugging: ${you}…`. Dave stays on `> React:` — he is a real React, and his GameState description is not empty.

No Studio tab open this turn; user screenshot is the live proof. After SFTP, Gazette should read `The Gomorra Gazette > React: You may boot to gain N Ghost Rock:`.

## 0 Ghost Rock (Law Dogs + Miranda)

User live: Action_24009 put 1 bounty on Miranda `_24082` (influence 1). Gazette React opened, prompt said gain **0** Ghost Rock.

WHY tests missed it: React_24126 stashed `pendingDudeId` / `pendingInfluence` on the React composite. `handleEvent` then called `getOwningCard`, which **reloads the deed from DB**. `IsUpdated` was set on that discarded copy, not on the World RAM Gazette that actually held the pending fields. Tests keep one FakeGame + built World across calls, so RAM still had pendingInfluence 1. Live BGA is a new PHP request per state args: `buildWorld()` unserializes Gazette from DB, pendingDudeId is 0, `influenceForPayout` returns 0.

User steer: reaction triggers off an event; the card id belongs on that event; read influence from that id. That is 7s `EventTransition::$contextId` + `TRANSITION_CONTEXT_ID`. Do not persist trigger payload on the React. getOwningCard's DB-prefer is a separate trap; contextId sidesteps it.

Shipped. `EventTransition::$contextId` carries `$event->dudeId`. Drain writes `TRANSITION_CONTEXT_ID`. Description and payout load that dude and read live `ModifiedInfluence`. Pending* fields are gone. Miranda 24082 regression reloads Gazette from DB and still sees gain 1.

Tests keep one FakeGame World, so the old RAM stash still looked correct in suite. The new assertion reloads the deed from DB the way the next BGA request does. Full suite: 1163 passed.

Influence is read live at window/resolve, not snapshotted. After a 0→1 bounty Miranda is still 1 unless a later effect changes her. Studio smoke still needed after SFTP.

If a later React needs two ids, 7s still only has one contextId; don't invent a second stash on the composite.
