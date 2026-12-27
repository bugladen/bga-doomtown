> Part of **create-dude**. Open from [SKILL.md](SKILL.md) when Text has player-choice Noon / Shootout / Resolution **hub** plays.

## Pattern B — Player-choice Actions on a Dude

Canonical Dude Actin': **Allie Hensman `_24078`** (`Action_24078` + confirm-only `State_highNoon24078`). Deed-target Noon + timed Condition: **Ike Clanton `_24079`**. Temporary location-bounded control: **Lawrence Blackwood `_24081`**. Confirm-only Shootout Stud: **Rattler Young 'Un `_24094`**. Confirm-only **Shootout Repeat (once per shootout) + shootout bullet bonus**: **"Thunder Boy" Nabbe `_24071`**. **Shootout pick of an opposing wanted dude + −3 bullets**: **Hattie DeLorre `_24076`**. Outfit Actin' (`_24009` / `_24012`) remains the multi-dude / Nightfall exemplar. Reuse that stack's habits — do not invent a parallel framework.

### Classify the timing word

| Printed timing | Rough home |
|---|---|
| `<b>Noon…</b>` | High Noon Actin'-like choose → card GameState (mirror create-outfit Pattern B) |
| `<b>Shootout…</b>` | Shootout Plays hub — `isShootoutAction()` (confirm-only Dude: `_24094`; **pick opposing wanted dude**: `_24076`; **spell** Shootout Hexes → [`create-spell`](../create-spell/SKILL.md) `_24181`; Resolutions use the Resolution hub) |
| `<b>React…</b> After … casts a Shootout Hex` | **Not Pattern B** — Pattern A + `IHasReacts` + `React_NNNNN` + `EventHexCastResolved` + confirm/decline GameState. Canonical: `_24086` / `React_24086`. See [pattern-a.md](pattern-a.md). |
| `<b>React…</b>` other windows | Shared `playerReaction` hub ([`create-deed` pattern-react](../create-deed/pattern-react.md)). Do **not** invent a parallel hub or clone Dave `_24086` unless the trigger is shootout-Hex-only. |
| `<b>Resolution…</b>` | Shootout Resolution hub (`shootoutResolution`) → card GameState. Canonical: `_24085` Baker. Not Cheatin' Resolution (opponent punish). |

### React vs Pattern B (WHY)

Dave-style Reacts are **optional responses to an event**, not plays chosen from Shootout/Noon/Resolution hubs. Putting them on `IHasActions` would show fake Actions on hover and force hub scanners to filter them out. Put them on **`IHasReacts` + `React_NNNNN`** (7s `Reaction_*`); use Decline (not Back) when the preceding play already paid costs.

### Shared habits (from create-outfit)

Read [`../create-outfit/pattern-b.md`](../create-outfit/pattern-b.md) and [`../create-outfit/wiring.md`](../create-outfit/wiring.md) when implementing the first Dude Noon Action. Reuse:

- `IHasActions` + `ActionTrait` + `Action_NNNNN`
- Availability on a **real legal set** (not "always show then reject")
- Actin' choose list → `transitionToChosenNoonAction` `instanceof` branch
- GameState under `States/<expansion>/`; unique state ids (`.cursor/rules/unique-state-ids.mdc`)
- Boot cost via `EventCardBooted`; **permanent** CP via `BonusControl`; **temporary** CP via `TurnControl` (see below)
- JS `.dt2` layers: enter owns highlights; button updates **only** refresh buttons

### Pick the right Noon UX

| Printed shape | Exemplar | JS |
|---|---|---|
| Self-boot / confirm only (no pick) | `_24078` Allie; `_24081` Lawrence | Pre-select dude; Confirm / Back |
| Pick a **Dude** | Outfit `_24012` / `_24009` | `actinDudeIds` + `applyActinDudeHighlights` / `actSelectActinDude` |
| Pick a **Deed** | `_24079` Ike | `actinDeedIds` + `#card-{deedId}` + `actSelectActinDeed` (do **not** reuse dude-seat helpers) |
| Pick **Hand card + Dude + Destination** | `_24015` Asakichi | Single GameState (`State_highNoon24015`): `startingHand.setSelectionMode('single')` (`_private.hand` in args) + `applyActinDudeHighlights` (auto-select if 1) + `dt-move-selectable` destinations → single `actConfirm24015(discardCardId, dudeId, location)` |
| Pick a **Dude** with **multiple modes** (e.g. call out or boot) | `_24077` Bass Reeves | Single GameState (`State_highNoon24077`): `actinDudeIds` = union of mode lists + separate `callOutDudeIds` / `bootDudeIds` → button refresh shows only legal mode button(s) for the selected dude → `actConfirm24077(dudeId, mode)` |

### Noon card-effect call-out & deferred adjacent move (`_24077` Bass Reeves)

Printed: *`<b>Noon:</b> If Bass is unbooted, call out or boot a nearby wanted dude. If a call out is accepted by a dude at an adjacent location, boot Bass and move him to that location.`*

| Piece | Habit |
|---|---|
| "If unbooted" without `, Boot:` | Gate `isAvailableToPlayer` and `resolve*` on `!$owner->Booted`, but do **not** boot the dude to activate. |
| "Nearby" | Same location **or** `areLocationsAdjacent($from, $to)` (excluding self). Card-effect call-outs may ignore the Noon same-location rule (rulebook 4.9). |
| Opposing vs unrestricted | "Call out" requires an opponent (`ControllerId !== owner->ControllerId`); "boot a nearby wanted dude" has no "opposing", so any controller's unbooted nearby wanted dude is legal (`.cursor/rules/opposing-keyword.mdc`). |
| Reuse call-out states | Stage `CALL_OUT_LEADER_ID` + `CALL_OUT_MARK_ID` + `CALL_OUT_MOVE_LEADER_SOURCE_ID` (owner id if adjacent, `0` if same location), call `ShootoutTrait::announceCallOutIssued($owner, $mark, $playerId)`, then `nextState('callOutAccept')` → `SHOOTOUT_BEGIN` if mark is booted, or `changeActivePlayer($markController)` + `giveExtraTime` + `nextState('callOutRespond')` → `HIGH_NOON_CALL_OUT_RESPOND`. |
| Move only on accept | Never boot/move the leader at `resolveCallOut` time (mark may refuse). `stShootoutBegin` consumes `CALL_OUT_MOVE_LEADER_SOURCE_ID` via `applyCardEffectCallOutLeaderMove($leader, $mark)` right before posse seeding and reloads `$leader`; `clearCallOutStaging()` resets the flag on refusal or shootout end. |
| Same-location accept | Flag stays `0` — leader is not booted or moved when the mark was already at the same location. |

### No-Boot Noon Actions & Discard-Card / Move-Without-Booting (`_24015` Asakichi Cooke)

Printed: *`<b>Noon:</b> Discard a card to move one of your other dudes from this location <i>(without booting, even if booted).</i>`*

| Piece | Habit |
|---|---|
| No `Boot` in timing | Do **not** gate on `!$owner->Booted` when timing is `Noon:` (not `Noon, Boot:`) — dude may activate while booted and does not boot on resolve. |
| Deck location scan | Use `$game->cards->getCardsInLocation($location)` (hand = `$game->getPlayerHandName($playerId)`). There is no `getCardIdsInPlayerHand` or `getCardObjectsAtLocation` helper. |
| Discard-a-card cost | Gate availability on ≥1 card in `Hand-{playerId}`. On resolve, `moveCard($discardCardId, $game->getPlayerDiscardName($playerId), $playerId, $discardCard)` + `cardDiscardedFromHand` notify (`card`, `discard` props — same as `NightfallTrait`). |
| Move without booting (even if booted) | `moveCard` preserves `$dude->Booted`; emit `moveDude` (same payload as Mustang `Action_24155`) + `refreshDeedControlAfterMove($from, $location)`. |
| Single-state multi-region pick | When picks live in distinct UI regions (play hand, board dudes, board locations), keep them in **one** GameState with a single `actConfirmNNNNN(...)` instead of chaining 3 states + globals. |
| World sync before `setUsed` | Without `EventCardBooted`, call `$game->world->buildWorld(); $game->world->addCardToWorld($owner);` before `setUsed($game, true)` + `runEvents(true)`. |

### Own vs control (deed eligibility)

Rulebook keeps **owner** and **controller** distinct (influence can flip who controls a deed; ownership does not change). When Text says **"a deed you do not own"** / **"a deed you own"**, gate on `Deed::OwnerId`, **not** `ControllerId`.

| Wording | Gate |
|---|---|
| "deed you do not own" | `(int) $deed->OwnerId !== $playerId` |
| "deed you own" | `(int) $deed->OwnerId === $playerId` |
| "deed you control" / "a deed you control" | `(int) $deed->ControllerId === $playerId` (or `playerControlsLocation`) |

Canonical: Lawrence `_24081` is available at an opponent-owned deed even when you control it, and **unavailable** at a deed you own even when an opponent controls it. Town Square / homes are not deeds — reject via `parseDeedIdFromLocation === null`.

### Timed Conditions ("until after the next Production")

Ike `_24079`: **Noon, Boot:** Give a deed Rowdy until after the next Production phase.

| Piece | Habit |
|---|---|
| Stamp | `Card::addCondition(Game::ROWDY_CONDITION)` — Condition **display string** may equal the keyword word (`'Rowdy'`); duration is lifecycle, not the string |
| Hover | Tippy `conditions` row (same as Sloane `_24012`) |
| Board cue | When players must see the stamp without hover (Rowdy control metric), add a badge + `conditionNNNNNStarted` / `Ended` notifs that call `updateDeedRowdyBadge` (or equivalent) |
| Effect | Rules code keys off `hasKeyword('…') \|\| hasCondition(…)` — printed keyword deeds and temporary stamps share one helper (`isDeedRowdy`) |
| Expiry | **`EventHub` on `EventProductionPhaseEnd`** sweeps all in-play cards with the Condition. WHY: the Dude that applied it may have left play; card-local `handleEvent` on Ike would orphan the stamp |
| Clear | Remove Condition only — never strip printed `Keywords[]` |
| Recheck | After place/clear, call `applyDeedControlCheck` (or the relevant recompute) — metric flips can change controller immediately |

Same "until after next Production" wording appears on other cards (e.g. `_24111` stub) — reuse the EventHub sweep pattern rather than inventing per-card timers.

### Temporary control ("until he leaves … / until end of the turn")

Lawrence `_24081`: **Noon, Boot:** If at a deed you do not own, give him 1 control point until he leaves that deed or the end of the turn (whichever first).

| Piece | Habit |
|---|---|
| Storage | `Dude::TurnControl` (+ optional `TurnControlLocation` when bounded to a seat). **Not** `BonusControl` (permanent; survives Nightfall). |
| Grant | Increment `TurnControl`, set `TurnControlLocation` to the current play seat (e.g. `Deed-{id}`), then `refreshDudeAttachmentBonuses` so `ModifiedControl` includes it. |
| Rebuild | `refreshDudeAttachmentBonuses` and `resetCard` both know about `TurnControl`. WHY: an attachment refresh mid-turn that only rebuilt from printed + BonusControl would silently drop the temporary CP. |
| Clear helper | `Dude::clearTurnControl()` subtracts exactly what was granted from `ModifiedControl` (preserves attached-goods control) and zeros the fields. |
| Leave-location expiry | **`DeckTrait::moveCard`** — every Noon move, call-out, job/shootout go-home, discard and ace funnels through the single `cards->moveCard` call site. Mutate the live object **before** the DB write + World sync (same trick as `clearUsedAbilities`). Do **not** put leave-detection only on the source Dude's `handleEvent` or only in `refreshDeedControlAfterMove` (that helper has location strings, not the dude object — a stale World copy can write the CP back). |
| Leave notify | `notifyDudeTurnControlEnded` **only when the dude stays in play**. Discard/ace notifs already carry the refreshed `control` total; a mid-flight `dudeControlChanged` for a leaving seat is noise. |
| End-of-turn expiry | **`EventHub` on `EventNightfallRefresh`** → `endTurnControlForPlayer($playerId)`. WHY same as Ike: expiry must not depend on the source still being in play; Nightfall is the rulebook's "ends until-EOT effects" step (DT2e §6). Sundown scores **before** Nightfall, so the CP still counts for that day's victory check. |
| UI | Reuse `dudeControlChanged` → `updateDudeInPlayStats` (CP badge + panel Control). No hover Condition / board icon required — the badge already shows `modifiedControl`. Add a Condition only if players need to see *why* the CP exists. |
| UX | Confirm-only Actin' like Allie (`State_highNoon24081`); eligibility = unbooted + at a foreign-owned deed seat. |

Do **not** invent a second temporary-CP field, or clear TurnControl only from the card class — future "until he leaves X / end of turn" CP cards reuse `TurnControl` + the existing moveCard / Nightfall hooks.

### Shootout pick: opposing wanted dude + −N bullets (canonical — Hattie `_24076`)

Printed: *`<b>Shootout:</b> Give one opposing wanted dude -3 bullets.`*

This is a **hub play with a target**, not confirm-only and not a While. Mirror Soul Blast `_24181` for the panel pick and Nabbe/Pinned Down for shootout-duration bullets.

| Piece | Habit |
|---|---|
| Timing word | `<b>Shootout:</b>` = hub play (`isShootoutAction`). No `Boot` on the timing line → do **not** gate on `!$owner->Booted`. |
| Presence | Owner must be in **your** posse (`isDudeInPlayerPosse`). Target must be in the **opposing posse** (rulebook: a dude must be present in the shootout to be targeted). A wanted opposing dude sitting at home / another street is illegal. |
| Wanted | `$dude->Bounty > 0`. Own wanted dudes never count — "opposing" in a shootout = opposing posse (`.cursor/rules/opposing-keyword.mdc`). |
| Protection | This ability **targets and affects** the dude → filter every candidate through `canOpposingShootoutAbilityAffectDude()` in **both** `getOpposingTargetIds` and the `act*` / `resolveConfirm` re-check. Contrast Nabbe `_24071`, which only **counts** wanted opposing dudes and skips the protection check. |
| Availability | In posse + `getOpposingTargetIds() !== []` (+ `!Used`). If every wanted opposing dude is protected, the Action is unavailable. |
| Duration | Until end of shootout → `addShootoutBulletsToDude($target, -3, $owner->Id)`. Refresh clamps `ModifiedBullets` at 0; keep the raw `ShootoutBullets` negative so a later +bonus still stacks. **Not** `TurnBullets`. |
| UX | Panel-only: `opposingDudeIds` + `applyShootout24181Highlights`. Confirm appears after a panel dude is selected; Back returns to the hub. Do **not** auto-resolve when only one legal target (Soul Blast still Confirms). |
| JS | `showShootout24076` / `refreshShootout24076Buttons` / `actConfirm24076(dude_id)` — card number, never the title. |
| Advance | `advanceShootoutPlaysAfterPlay` |
| Used wipe | `buildWorld` + `addCardToWorld($owner)` before `setUsed` (no boot on this card). |
| Log | `message` notify with both inject codes; hub already sends `dudeBulletsChanged` — do not emit a second one. |
| Tests | Wanted opposing happy path; unwanted opposing ignored; own wanted ignored; wanted-but-not-in-shootout ignored; booted owner still legal; protection excludes + Nightfall restore; −3 with clamp at 0; shootout-end restore; reject unwanted / own / bogus id **before** `getCardObjectFromDb`. |

Do **not** treat this as confirm-only just because the text is short. Do **not** skip the protection filter because Nabbe's wanted scan skipped it.

### Confirm-only Shootout Action (canonical — Rattler `_24094`)

Printed: *`<b>Shootout:</b> If there is only one dude in the opposing posse, Rattler Young 'Un becomes a stud`*

| Piece | Habit |
|---|---|
| Timing word | `<b>Shootout:</b>` = hub play (`isShootoutAction`), **not** a continuous "While opposing posse has one dude" |
| Availability | In own posse + `count(getOpposingPosseDudeIds) === 1` (+ `!Used`) |
| Gate timing | Opposing size checked at **use** — after Confirm he stays Stud even if backups join later |
| Duration | Rulebook § Shootout Plays → until end of shootout → `markDudeStudUntilShootoutEnd` (Jacqueline). **Not** Dave's `SHOOTOUT_ALL_DRAW_ROUND` |
| Condition / board icon | **Skip** — ability resolves during Shootout Plays; panel already exists. Jacqueline's Condition was only for job-form-before-panel |
| UX | Confirm / Back only; no board actin seats / no posse pick highlights |
| Advance | `advanceShootoutPlaysAfterPlay` |
| Used wipe | `world->addCardToWorld($owner)` before `setUsed` even with no boot (Baker dodges via bounty helpers that sync World; confirm-only paths need the explicit add — Allie/Baker trap) |

Passive half of the same card (bullets for deed control) is Pattern A — [pattern-a.md](pattern-a.md) § Rattler. Panel pulse must filter to **changed** dudes only ([wiring.md](wiring.md) § bullet-type) — Dave-era "pulse every panel badge" false-pulses the lone opposing dude on Rattler Confirm.

### `Repeat` & "once per shootout" (canonical — "Thunder Boy" Nabbe `_24071`)

Printed: *`<b>Shootout Repeat:</b> If there is a wanted dude in the opposing posse, Nabbe gets a bullet bonus equal to his influence and becomes a stud. You may use this ability once per shootout.`*

DT2e rulebook § Abilities: `Repeat` means the ability can be used more than once per turn — the base `CardAction::isAvailableToPlayer()` skips the `!$this->Used` turn gate whenever `isRepeat()` returns `true`. Any narrower cap is declared by the card.

| Piece | Habit |
|---|---|
| Timing override | Override `CardAction::isRepeat(): bool => true`. Add `isOncePerShootout(): bool => true` when text says *"You may use this ability once per shootout."* |
| Resolve helper | Call `$action->markResolvedAbilityUsed($game)` instead of raw `$action->setUsed($game, true)` (after `buildWorld` + `addCardToWorld($owner)`). |
| Behavior matrix | Non-Repeat → `setUsed(true)` (until Nightfall); unlimited Repeat → no spend recorded, `Used` stays `false` (hover stays live); once-per-shootout Repeat → `markShootoutRepeatSpent($this->Id)` + `setUsed(true)` for hover strikethrough only. |
| Spend storage | `Game::SHOOTOUT_REPEAT_SPENT` (JSON list of ability ids `"{ownerId}_{ClassId}"`, mirrored in `FakeGame`). **WHY not `Used` alone:** `Used` refreshes at Nightfall and drives hover; a once-per-shootout limit must end exactly at `clearShootoutState()`, not Nightfall, and must survive any turn-level `Used` flag. |
| Shootout-end reset | `ShootoutTrait::clearShootoutState()` calls `clearShootoutRepeatSpent()`, which empties the global, parses `ownerId` from each ability id (guarded with `try/catch` in case the card left DB), resets `Used = false`, syncs DB + World, and emits empty-log `actionUsed` (`used: false`) so hover un-strikes immediately for the next shootout. |
| Opposing check | Checking `getOpposingPosseDudeIds($playerId)` for any dude with `$dude->Bounty > 0` is a read-only count — nothing is targeted or affected, so do **not** gate on `canOpposingShootoutAbilityAffectDude()` (see `.cursor/rules/opposing-keyword.mdc`). |
| Reacts note | Repeat hooks currently live on `CardAction` only; a printed `Repeat React` (e.g. Emre `_24019`) will need the matching hooks added to `CardReact`. |

### Shootout-duration bullet bonuses (`Dude::$ShootoutBullets`)

For Shootout abilities that change a dude's bullets until the end of the shootout (Nabbe `_24071` `+ModifiedInfluence`, Hattie `_24076` `-3` on an opposing wanted dude, Pinned Down `_24236` `-3`, Pistol Whip `_24228` `-1`):

| Piece | Habit |
|---|---|
| Mutator | `LocationTrait::addShootoutBulletsToDude($dude, $amount, $sourceId)` — folds into `ModifiedBullets` via `refreshDudeAttachmentBonuses`, syncs World RAM, and rechecks deed control. **Not** `TurnBullets` (wrong lifetime) or raw `$dude->ModifiedBullets +=` (wiped on refresh). Negative amounts: leave `ShootoutBullets` negative; `refreshDudeAttachmentBonuses` clamps `ModifiedBullets` at 0 (rulebook default minimum). |
| Client notify | `refreshDudeAttachmentBonuses` drains `EventCardBulletsChanged`; EventHub sends `dudeBulletsChanged` with full `dude` props so board and panel badges update and pulse. Caller keeps the play log as a `message` notify. Do **not** also emit `dudeBulletsChanged`. |
| Snapshot vs live | *"gets a bullet bonus equal to his influence"* snapshots `max(0, $owner->ModifiedInfluence)` at resolve (includes attached goods/buffs at that moment; does not retroactively change if influence changes later in the shootout). |
| Expiry | `ShootoutTrait::clearShootoutState()` calls `clearAllShootoutBullets()` automatically, restoring `ModifiedBullets` and notifying `dudeBulletsChanged`. |

### Dude-specific traps

- **Location** — eligibility must use Deck-synced Location (`getCardObjectFromDb`); dudes move.
- **Booted** — many Noon/Shootout abilities require unbooted **only when the timing line says Boot** (or the text says "If unbooted"). A plain `<b>Shootout:</b>` / `<b>Noon:</b>` may be used while booted (`_24076`, `_24015`). "Does not boot to join" React text does **not** let a booted dude join.
- **In posse / nearby** — shootout abilities usually require the dude (or attachment) to be in the posse or at the shootout location; gate in `isAvailableToPlayer`. Rulebook § Shootout Plays: a dude/goods/spell must be **present in the shootout** to use its Shootout ability, and a dude/goods must be present to be **targeted**, unless the ability moves them in / attaches to a dude already in. Deeds and outfits ignore location. Hand Action cards are not "in the shootout."
- **Shootout dude picks (JS)** — if the target is already in a posse, highlight **`#dt-shootout-overlay .dt-shootout-dude` only** — never board `#card-{id}` actin seats. Same rule for Resolution / Shootout plays / own or opposing posse. Exemplars: `applyShooterHighlights`, `applyShootout24181Highlights`. See `.cursor/rules/shootout-panel-select.mdc`.
- **Confirm-only Shootout** — no pick → Confirm/Back only; still gate "in posse" + printed prerequisites in `isAvailableToPlayer` (`_24094`).
- **Shootout dude pick** — a real target (Hattie `_24076`, Soul Blast `_24181`) is **not** confirm-only. Args carry the legal id list; Confirm waits for a panel selection.
- **`addCardToWorld` before `setUsed`** — `setUsed` loads the owner from World RAM and writes it back. After boot events **or** any resolve that only holds a fresh `getOwningCard` instance, `addCardToWorld($owner)` before `setUsed`, or Used / BonusControl / TurnControl / pending fields get wiped (Allie `_24078`, Ike `_24079`, Lawrence `_24081`, Rattler `_24094`).
- **Validate eligible ids before `getCardObjectFromDb`** — bogus target ids must fail against the legal set first; otherwise unserialize(null) warns and soft-fails.
- **`__wakeup`** — **skip in pre-production / Studio testing.** Only needed later for live-table deploys that must revive Actions on already-serialized cards (same as outfits).
- **Regression after `advanceHighNoonAfterPlay`** — that helper hands the active player to the next seat. Tests that resolve an Action and then act again as the same player must reset `activePlayerId` / `currentPlayerId`, or failures look like production "not yours" / "Action not available" bugs (`_24081_Test`).

### Do not

- Port 7s CharacterAction / City Action recipes wholesale.
- Short-circuit Actin' into the card state without the choose-action list (outfit WHYs apply).
- Claim Shootout card-Actions are "just Actin' with a different phase" without reading shootout play rules and existing `ShootoutTrait` pass loop.
- Reuse `applyActinDudeHighlights()` for posse targets during a shootout (board seats light up; wrong UX).
- Reuse dude-highlight helpers for **deed** picks — deeds are `#card-{id}` faces / stacks, not actin dude seats (`_24079`).
- Clear temporary Conditions from the source Dude's `handleEvent` only — prefer framework phase-end sweeps when text says "until after next Production / Nightfall" and the stamp lives on another card.
- Treat Rowdy (or similar) as a shootout combat modifier — it only changes **deed control** contest metric; moves onto/off the deed already recheck via `refreshDeedControlAfterMove`.
- Put temporary CP on **`BonusControl`** — that field is permanent and survives Nightfall (`_24081` uses `TurnControl`).
- Gate "deed you own / do not own" on **`ControllerId`** — ownership is `OwnerId` (rulebook keeps them distinct).
- Implement leave-location expiry only on the source Dude, or only in `refreshDeedControlAfterMove` — use `DeckTrait::moveCard` so every leave path (move / discard / ace / go-home) is covered and World RAM cannot resurrect the bonus.
- Add a hover Condition for temporary dude CP when the existing CP badge already shows `modifiedControl` — Condition only if players need the *why*.
- Implement **"React: After … casts a Shootout Hex"** as a Shootout Action — that belongs in [pattern-a.md](pattern-a.md).
- Treat `<b>Shootout:</b> If opposing posse has exactly one…` as a continuous While — it is a hub Action gated at use (`_24094`).
- Stamp Jacqueline's Stud Condition for a Shootout-play grant — panel already exists; Condition was only for job-form-before-panel.
- Pulse every shootout-panel bullet badge on per-dude Stud/Draw changes — filter via `getShootoutPanelBulletTypeChanges`.
- Gate a `Repeat` ability on turn `Used` (or implement once-per-shootout with `Used` alone) — use `isRepeat()` + `isOncePerShootout()` + `markResolvedAbilityUsed()` backed by `Game::SHOOTOUT_REPEAT_SPENT`.
- Use `TurnBullets` or raw `ModifiedBullets +=` for shootout-duration bullet bonuses, or emit a second `dudeBulletsChanged` after `addShootoutBulletsToDude` (hub already sends it).
- Skip `canOpposingShootoutAbilityAffectDude` on a Shootout ability that **gives** an opposing dude −N bullets — that **affects** them (`_24076`). Nabbe's wanted **count** is the read-only exception.
- Target a wanted opposing dude who is not in the shootout — presence is required unless the ability brings them in.
- Treat `<b>Shootout:</b> Give one opposing…` as confirm-only — there is a pick (`_24076`).
- Trust a stub or a first full-card JPG glance for bullets / suit / flavor (`_24076`: stub Spades 12; first read said 0 bullets).
