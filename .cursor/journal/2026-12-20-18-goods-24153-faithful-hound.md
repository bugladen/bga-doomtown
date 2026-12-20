# Goods `_24153` Faithful Hound (first `IHasActions` Goods card)

Implemented **Faithful Hound** (`_24153`):
> **Sidekick**
> **Shootout, Boot:** Target a goods in the opposing posse. Pull. If the pull is lower than the value of the goods, boot it. You may discard Faithful Hound to discard the goods instead.

## Architecture & WHY

- **First `IHasActions` Goods card:** `FrameworkActionsTrait::getInPlayCardsWithActionsForPlayer` already scanned `Dude-{id}` attachments (built for Spells like `_24181`), so Goods with `IHasActions` plug directly into `SHOOTOUT_PLAYS` via `isShootoutAction() => true` and `transitionToChosenShootoutAction`.
- **Three GameStates (`4024153`, `5024153`, `6024153`):**
  - `State_shootout24153`: pick target goods in opposing posse (`opposingGoodsIds` — Goods only, Spells excluded). Pays Boot cost via `EventCardBooted` before pulling.
  - `State_shootout24153Joker`: choose Joker pull value 1–13 (`zombie()` picks `1`, not `13`, because Faithful Hound wants a *lower* pull than the goods' value).
  - `State_shootout24153Choice`: only entered when `$pullValue < $targetValue` (strictly lower — "instead" replaces "boot it", so a failed pull skips the discard option, marks Used, and advances shootout plays).
- **Exact-copy lookup via `Game::CHOSEN_ACTION`:** All three GameStates check `Game::CHOSEN_ACTION` first in `findAction()` so two Faithful Hounds in the same posse always resolve the exact one the player clicked.
- **Discard-instead cleanup:** Discards both cards via `EventCardDiscardedFromPlay` (which resets them, updates discard piles, removes `#dt-shootout-attach-{id}`, and refreshes goods-dependent Deed production), then calls `refreshDudeAttachmentBonuses` on both former host Dudes and `notifyPosseSync()` (promoted to `public` on `ShootoutTrait`) so bullet/influence/Stud changes sync immediately in the shootout panel.
- **Shootout panel Goods selection (JS):** `applyShootout24153Highlights()` targets `#dt-shootout-overlay #dt-shootout-attach-${id}` only (board seats stay inert) and **auto-splays** each opposing host's `.dt-goods-stack` so attached goods are immediately visible and one-click selectable.

## Verification

- `tests/regression/dt2/_24153_Test.php` (9 tests: metadata/Sidekick, availability gates incl. hand/Spells/outside-posse, lower pull + boot, lower pull + discard-instead + stat refresh, equal/higher pull fail + Used, Joker pull + Boot Hill ace + range validation, Nightfall refresh, two Hounds in posse, already-booted target no-dup-boot + invalid target rejection).
- Full `php tests/run.php` passes (exit code 0), including `States_Integrity_Test.php`.

## Follow-up: Pre-pull description + target value log

User requested that **all pulls** log a description of what is happening and the target value **immediately before** `cardPulled` (so if a Joker is pulled, the player sees the target value in the log before choosing 1–13), and to make a note of it.
- Updated `Action_24153::resolveConfirmTarget()` to emit `${player_name} pulls for ${card_inject_code} against ${target_inject_code} (value ${target_value} — needs pull lower than ${target_value})` immediately before `$game->startPull($playerId)`.
- Migrated `Action_24181::resolveConfirmTarget()` (the last raw `pullTopCardFromPlayerDeck()` caller) to `$game->startSkillPull($playerId, $host, 'Huckster', $target->getGrit($game))`.
- Added always-applied workspace rule `.cursor/rules/pull-pre-log.mdc` and updated `.cursor/skills/create-spell/casting.md`.
- Added pre-pull ordering assertions (immediately before `cardPulled`) to both `_24153_Test.php` and `_24181_Test.php`.

## Follow-up: Created `create-good` skill

Created `.cursor/skills/create-good/` (`SKILL.md`, `keywords.md`, `pattern-a.md`, `pattern-b.md`, `wiring.md`, `references.md`, `checklist.md`) following the exact progressive-disclosure layout of `create-spell`, `create-deed`, and 7s5s's `create-faction-attachment`, capturing all `_24153` lessons (first `IHasActions` Goods card, `Goods::printedCombatStats` & `Shooter`, `canBeTraded()`, `CHOSEN_ACTION` multi-copy resolution, pre-pull target logging + Joker optimal zombie bound, shootout panel `#dt-shootout-attach-{id}` selection with auto-splay, and `EventCardDiscardedFromPlay` + `refreshDudeAttachmentBonuses` + `notifyPosseSync`).
