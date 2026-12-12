> Part of **create-dude**. Open from [SKILL.md](SKILL.md) when the Dude prints a **Noon Job** (or any Job on a card already in play), a **cost modifier**, or reacts to **Wanted** status. Canonical: Jessica Patchett `_24090` (`Action_24090`, `State_highNoon24090`, `_24090_Test`).

## Pattern C — Dude-printed Job, cost modifiers, Wanted

Jessica's text: *Noon Job, Boot: Mark the opposing dude with the most bullets. If successful, ace the mark. Costs 1 less per Wanted dude you control (Outlaws).* It is the first Job printed on a card **in play** (Mugging `_24216` is a *hand* Job), so it needed an in-play Job entry point.

Hand Jobs → [`create-action`](../create-action/SKILL.md) (`pattern-job.md`). This file is only what differs when the Job lives on a Dude.

### 1. In-play Job entry (`startInPlayJob`)

| Piece | Habit |
|---|---|
| Hub | Actin' choose → `transitionToChosenNoonAction` → `FrameworkActionsTrait::startInPlayJob($action)` when `$action->isJob()` and the card is in play. |
| Action class | `Action_NNNNN extends CardAction`; override `isJob(): bool`, `bootsLeaderToStart(): bool`, `beginJob(Game)`, `resolveJobSuccess(Game)`. |
| Boot cost | `bootsLeaderToStart()` is a **method, not a property** — cards are serialized; a property would bloat every action. The framework boots through `EventCardBooted`, **reloads the card and `addCardToWorld` before `setUsed`** (Allie/Ike wipe trap). |
| Leader | Job printed on a Dude → **that Dude is the leader**, no leader pick (rulebook § Jobs). Jobs on deeds / goods / outfits throw "not available" until a leader-pick seat exists. |
| Mark | Compute candidates in `beginJob`. **One candidate → auto-mark** and call `$game->beginJobAfterMarkEffects()` directly. **Tie → `nextState('NNNNN')`** into a tiny pick GameState. |
| Why synchronous | Routing "Job started" through `EventActionTriggered → EventTransition` (Mugging's path) would always land in a pick state and cost a pointless Confirm click when the mark is forced. Do not "simplify" back without solving auto-mark. |
| Hub transitions | `HIGH_NOON_ACTIN_CHOOSE_ACTION` needs `NNNNN`, `formLeaderPosse`, `formMarkPosse`, `checkOpposition` because it is the seat that calls `nextState`. Run `States_Integrity_Test`. |
| Availability | Unbooted **and** at least one legal mark exists (real legal set — not show-then-reject). |
| Tie state | No **Back** — the Boot cost is already paid. Zombie picks the first candidate. Mirror Mugging's mark-pick JS (actin-dude chrome on board seats). |

"Highest bullets" uses `ModifiedBullets` (current, not printed).

### 2. Job success / resolve

- `stJobResolve` dispatches on **`isJob()`**, never `instanceof Action_24216`. `CardAction::resolveJobSuccess` default just finishes the job; override for card text ("If successful, …").
- Ordering when successful: `announceJobSuccess` → `EventJobSucceeded` (drained, sees the board *before* the posse moves) → **leader's posse goes home booted** → `resolveJobSuccess`. So the leader is already home when the mark is aced.
- **Posse goes home only on success** (rulebook § Jobs step 3). Failure: posse stays, mark's posse never moves. Only Dudes *still* in the leader posse go home — casualties/fleers already left it.
- **Aceing a mark by card effect:** `JobTrait::aceDudeFromPlayByEffect($dude, $actingPlayerId, $sourceCardId)` + `awardBountyToPlayer`. Do **not** reuse the shootout casualty path — it keys bounty off shootout globals and edits posse lists; after a Job the shootout is gone and the **actor** claims bounty (rulebook Bounty & Wanted). Guard "mark already left play" (no ace, no error).
- `discardAttachmentsToOwnersDiscard` discards **goods and spells**; an aced/discarded dude must not strand attachments in `Dude-{id}`.
- Client ace feedback is `notif_cardAced` → `removeCardNode` + stack metric refresh + `animateCardToBootHill` (same path as discard). If an ace shows no flight or leaves a ghost in a splayed location, the Dude branch of `notif_cardAced` regressed — fix the client, not PHP.

### 3. Cost modifiers ("costs N less …")

| Piece | Habit |
|---|---|
| Rules | Override **`Card::getEffectiveCost(Game, playerId): int`** on the card. Printed `Cost` is never mutated. Floor at 0. |
| Consumers | `canRecruitDude`, `actSelectRecruitDude` (affordability check, payment **and** notify) all call `getEffectiveCost` — keep it that way; recruitable ids are server-authoritative so the client follows. |
| Gate | Gang gates use the player's **outfit** gang (`getOutfitGangCode`), not the Dude's own gang icon. Count only **in-play, controlled** Dudes (the Dude is in hand and cannot count itself). |
| Hand overlay | `Card::getHandPropertyArray($game, $playerId)` adds `effectiveCost` **only when it differs from printed** (absent key → no overlay, so a vanished discount clears on next sync; other cards' payloads unchanged). Do NOT put it in `getPropertyArray` (public/in-play payloads, no playerId). |
| Client | `applyHandCostOverlay` (from `setupHandCardFront`) + `syncHandCostOverlays` (same-ids branch of `populateStartingHand`, which otherwise skips rebuilding fronts). CSS `.dt-hand-cost-overlay`, %-sized circle over the printed cost. |
| Live updates | Hub sends private `handCostsChanged` `[{id, effectiveCost|null}]` for **every** hand card (null clears stale overlays without diffing); register in the Notifications.js `notifs` list or the handler never fires. |
| Known gaps | Tooltip Cost row and starting-gang budget (`StatesTrait`) still use printed Cost. Hand cards drawn mid-turn lack `effectiveCost` until the next sync / Wanted edge. |

### 4. Wanted / bounty events

Anything that depends on "wanted dudes" (cost, Jobs, future cards) must be driven by events, not recount-on-open.

- **Gain:** `ShootoutTrait::addBountyToDude($dude, $amount, $sourceId)` is the **one** way to add bounty. It persists, `buildWorld()` + `addCardToWorld` (wipe trap), and queues `EventDudeBecameWanted` on the **0 → positive edge only**. Callers `runEvents(true)`. Never write `$dude->Bounty += n` directly (silently skips the event). Sites already converted: private shootout, Baker `_24085`, Sloane Gang `_24009`.
- **Lose:** bounty is never lowered in place; it vanishes because `resetCard()` zeroes it on ace/discard. EventHub captures bounty **before** `resetCard` (`captureWantedBeforeLeavingPlay`) and queues `EventDudeNoLongerWanted`. A future "remove bounty" effect must fire the event itself (promote `debug_SetBounty(..., 0)` to a `removeBountyFromDude` / `setBounty` helper).
- Both events use `runEventHubAfterCards = true` (bounty already persisted; cards react first, hub syncs UI). Two classes, not one with a flag, so cards `instanceof` like other events.
- Hub `handleDudeWantedChanged` → public `dudeWantedChanged` (empty log) + private `handCostsChanged` to the controller.
- Studio helper: `debug_SetBounty(cardId, amount)` — absolute set (0 clears); Became-wanted / No-longer-wanted only on 0↔positive edges; amount-only changes while already Wanted do not re-fire.
- Not covered: controller change of a Wanted Dude.

### 5. Tests (`_NNNNN_Test.php`)

Availability (unbooted, mark exists, wrong location); auto-mark vs tie (+ non-top candidate rejected); Boot cost + `Used` + `actionUsed`; success (mark aced, bounty to actor, attachments discarded, posse home first); failure (mark stays, posse stays); mark already gone; `EventJobSucceeded` ordering with a spy card; cost rules (per-wanted discount, opponent wanted not counted, wrong outfit, floor 0, boundary stash for recruit); `getHandPropertyArray` differs-only; wanted events (`framework/DudeWanted_Test`). Add `EventFactory_Test` for every new event.

### Do not

- Route a forced-mark Job through a pick state.
- Use `instanceof Action_24216` (or any one card) in shared Job code.
- Mutate printed `Cost` or `Bounty` outside the helpers above.
- Reuse the shootout casualty ace path for card-effect aces.
- Claim JS works without saying it was not browser-tested; at least `node --check`.
