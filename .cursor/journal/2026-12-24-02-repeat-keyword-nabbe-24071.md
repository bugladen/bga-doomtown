# Repeat keyword + "Thunder Boy" Nabbe (_24071)

## Card text
> **Shootout Repeat:** If there is a wanted dude in the opposing posse, Nabbe gets a bullet bonus equal to his influence and becomes a stud. You may use this ability once per shootout.

Stats/art verified against `misc/Assets/jpg/image_store/24071.jpg`: Rank 6 Spades, cost 3, bullets 2, influence 1, upkeep 1, Draw. Keyword: Deputy (no rules text in the rulebook, so it stays a label only).

## What changed
- **Repeat is now a real mechanic, not Text.** `CardAction` gained `isRepeat()` (default false) and `isOncePerShootout()` (default false). `isAvailableToPlayer()` skips the `!Used` gate when `isRepeat()` is true. Non-Repeat actions are unchanged.
- `CardAction::markResolvedAbilityUsed(Game)` replaces ad-hoc `setUsed(true)` for resolves that may be Repeat: non-Repeat → `setUsed(true)`; Repeat unlimited → nothing spent, Used stays false (hover stays live); Repeat once-per-shootout → record the spend, then `setUsed(true)` only so hover strikes it.
- `ShootoutTrait::markShootoutRepeatSpent` / `isShootoutRepeatSpent` / `clearShootoutRepeatSpent` over `Game::SHOOTOUT_REPEAT_SPENT` (JSON list of ability ids). `clearShootoutState()` clears it and resets `Used` for each owner, notifying `actionUsed` with `used: false`.
- `Action_24071` (Shootout, Repeat, once per shootout): own posse + a wanted opposing dude (`Bounty > 0`). Resolve adds `ModifiedInfluence` as `ShootoutBullets`, marks stud until shootout end, notifies `dudeBulletsChanged`, then `markResolvedAbilityUsed`.
- `_24071.php` wires `IHasActions` / `ActionTrait`. `State_shootout24071` (`4024071`), `states.inc.php` `"24071"` on `SHOOTOUT_PLAYS`, `FrameworkActionsTrait` dispatch, and JS confirm/back wiring copied from `_24094`.

## WHY
- **Why not just skip Used for this card:** Repeat is a timing-line property, and the rulebook says it means "can be used more than once per turn". Putting that exception on the card would leave the next Repeat card to rediscover it. Base class owns the rule; card declares its narrower limit.
- **Why the once-per-shootout limit uses a shootout list and not Used:** Used is cleared by Nightfall and drives hover. The shootout limit must last exactly until shootout end, and must survive any Used refresh. So the list is the gate and Used is display-only. Cleared in `clearShootoutState()`, same place as Pinned Down / Stud-until-end.
- **Why store ability ids and parse the owner:** ids are `"{ownerId}_{ClassId}"` (`setOwnerId`), so the owner is recoverable without a second list that could drift. `clearShootoutRepeatSpent()` wraps the owner load in try/catch because a dude may have left the game (`getCardObjectFromDb` throws on missing rows).
- **Why bullets via `ShootoutBullets`, not `BonusControl`/`TurnBullets`:** shootout-scoped bullets go through `addShootoutBulletsToDude` (same as Pinned Down `-3`), which folds into `ModifiedBullets` and clears at shootout end. `BonusControl` is permanent and the wrong field.
- **Why `ModifiedInfluence` read once at resolve:** "gets a bullet bonus equal to his influence" is a one-shot amount. Later attachment changes should not retroactively change the bonus.
- **Why no protection check on the wanted scan:** it counts posse members and does not target or affect them (opposing-keyword.mdc, last row of the table).
- **Why Deputy has no code:** no rulebook text for Deputy. Leave it as a keyword label.

## Tests
- `tests/regression/dt2/_24071_Test.php`: availability (wanted opposing / none / own-posse wanted ignored / not in posse), resolve (bullets, stud, Used, notif payload), once-per-shootout block, Repeat ignores turn Used, reset at shootout end (spend + Used + `actionUsed(false)`), stud/bullets cleared, available again next shootout, unlimited Repeat records nothing, state wiring, state id uniqueness.
- Full suite: 921 passed, 0 failed.

## Do not regress
- Do not gate Repeat on `Used` again. The timing-line "Repeat" exception is the rule.
- Do not record once-per-shootout spends with `Used` alone. Nightfall clears it.
- Do not put the shootout-scoped bullets on `TurnBullets` or `BonusControl`.

## Open
- Only `CardAction` has Repeat. Repeat Reacts (e.g. Emre `_24019`, "Repeat React") still need the same treatment on `CardReact` when they are implemented.
- Repeat abilities on Noon/Job are not wired yet beyond the base gate.

## Skill update (`create-dude`)
- Updated `.cursor/skills/create-dude/` (`SKILL.md`, `pattern-b.md`, `keywords.md`, `wiring.md`, `references.md`, `checklist.md`) with `_24071` as the canonical exemplar for `Repeat` / once-per-shootout (`isRepeat`, `isOncePerShootout`, `markResolvedAbilityUsed`, `SHOOTOUT_REPEAT_SPENT` + `clearShootoutRepeatSpent`), `ShootoutBullets` + `dudeBulletsChanged` (including snapshotting `ModifiedInfluence` at resolve), read-only opposing wanted checks (no Hiding in the Shadows gate), and the `Deputy` trait keyword.
