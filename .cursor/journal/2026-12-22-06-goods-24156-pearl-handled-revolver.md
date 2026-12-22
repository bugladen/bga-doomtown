# Goods `_24156` — Pearl-Handled Revolver

Verified Pearl-Handled Revolver (`_24156`, `Weapon`, Cost 1, 5♥, `+0` Stud): `This dude is a stud.`

## Bugs found & fixed

1. **Board-seat & hover `shooter` never reflected attached Goods**: `Dude::getPropertyArray()` always shipped printed `$this->Shooter`, even though the JS client (`Utilities.js` `updateDudeInPlayStats` / `refreshDudeStatBadges`) already expected `dude.shooter` to include printed + attached Goods shooter and already diffs `prev.shooter !== merged.shooter` to pulse `.dt-card-bullets`.
2. **Non-Stud Goods falsely promoted Draw dudes to Stud in `ShootoutTrait::getEffectiveBulletType()`**: `normalizeBulletType($goods->Shooter)` defaulted empty (`''`) and `'Bonus'` strings to `'Stud'`, so attaching Mustang (`''`) or Shotgun (`'Bonus'`) to a Draw dude returned `'Stud'` in shootouts.

## What changed

- `modules/php/LocationTrait.php`: added `getDudeAttachmentBulletType(Dude $dude): string` — starts from `$dude->Shooter` and only overrides when an attached Goods explicitly has `Stud` or `Draw` in `$goods->Shooter` (ignoring `Bonus` / empty). Returns printed `$dude->Shooter` immediately when out of play.
- `modules/php/cards/Dude.php`: `getPropertyArray()` now computes `$properties['shooter']` via `$game->getDudeAttachmentBulletType($this)` (guarded with `is_callable` for bare `FakeGame` unit tests). Temporary shootout-only overrides (Dave all-Draw, Jacqueline Stud-until-end) remain separate in `ShootoutTrait::getEffectiveBulletType()` / `panelBulletTypes`.
- `modules/php/ShootoutTrait.php`: `getEffectiveBulletType()` now delegates to `$this->normalizeBulletType($this->getDudeAttachmentBulletType($dude))`, fixing the `Bonus`/empty Goods false-Stud bug.
- `tests/regression/dt2/_24156_Test.php`: covers printed metadata/stats, Draw-to-Stud promotion in both `Dude::getPropertyArray()['shooter']` and `getEffectiveBulletType()` with `+0` bullets, non-Stud Goods (`_24155` Mustang + `_24151` Shotgun) leaving a Draw dude as Draw, Stud host preservation, trade/discard reverting both board props and shootout type, and `SHOOTOUT_ALL_DRAW_ROUND` precedence without leaking onto board props.

## Follow-up: `EventCardBulletTypeChanged` & `create-good` skill update
- Added `EventCardBulletTypeChanged` (`modules/php/world/events/EventCardBulletTypeChanged.php`), registered on `Events::CardBulletTypeChanged` and `EventFactory::createCardBulletTypeChangedEvent()`, tracked via `Dude::ModifiedShooter`, and queued in `LocationTrait::refreshDudeAttachmentBonuses()` on `Draw` ↔ `Stud` transitions.
- Updated `.cursor/skills/create-good/` (`SKILL.md`, `pattern-a.md`, `references.md`) with `getDudeAttachmentBulletType()`, `Dude::ModifiedShooter`, `EventCardBulletTypeChanged`, and `_24156` as the canonical Stud-granting Good exemplar.
