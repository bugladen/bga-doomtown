# What determines shootout draw bonus (rules Q)

User asked rules: what determines draw bonus value in a shootout.

## Answer (rulebook p.24–25)

Draw bonus =
- **Shooter is draw**: their full bullet rating
- **plus** +1 per **backup draw** in the posse (bullet type only; rating ignored — even 0-draw or 4-draw backup adds 1)

Same structure for stud, mirrored. Stud shooter → 0 from shooter toward draw; their bullet rating goes to stud instead.

## Code

`ShootoutTrait::calculatePosseBulletBonuses` — matches. Effective bullet type includes goods that set/override `Shooter` type via `getEffectiveBulletType`.

## Context

Recent journal was draw-bonus *UI* bug (optimistic `_shootoutDrawBonusUsed`). This Q is rules, not that bug.
