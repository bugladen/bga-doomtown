# create-action skill: fold in Faster on the Draw `_24231`

User: update the Create Action skill with anything learned implementing 24231.

Last 24231 note was the card itself (`2026-12-30-01`). Later today was unrelated (shootout undim, debug keyword). This is skill-only.

## What is actually new

Dual-pick Shootout was already in the skill via Pistol Whip. Copying 24228 onto 24231 without thought would have been the bug.

1. **"Your dude" without "in this posse"** still means your posse. Rulebook presence: a dude must be present in the shootout to be targeted. I checked the extract during the card work (`dudes … present in the shootout to be targeted`).
2. **Do not copy Pistol Whip's unbooted filter** unless the card boots that dude. 24231 has no boot, so booted own-posse dudes stay legal. Availability tests lock this.
3. **Do not copy Pistol Whip's send-home `'end'` hop** unless the card can empty a posse.
4. **"Become a stud"** on a hand Shootout Action uses `markDudeStudUntilShootoutEnd`. create-good already documents this for Winchester; the Action skill only mentioned `ShootoutBullets`. Next Action that says become a stud should not invent a Condition or write `ModifiedShooter`.
5. **`hasKeyword('Deputy')`** includes GrantedKeywords. Printed Deputy Draw (Philip) and granted Deputy on Erik both need regressions. Tin Star is still a stub, but Bobo / debug grant already exist.
6. **`+N` bullets** use the same `addShootoutBulletsToDude` as `-N`. Earlier Action exemplars were mostly penalties.

## What I will not change

- PHP / tests. User asked skill only.
- create-good / create-dude. Winchester already owns Stud-until-end for Goods; Dude Shootout Stud is already on Nabbe / Rattler.
- Do not rewrite the whole Shootout section as if 24231 were the first hand Shootout Action. 24236 stays the single-target canonical; 24228 stays the boot/send-home dual-pick.

## Also patched while here

Checklist regression + smoke were still Noon/Job-centric. Hand Shootout cards are not listed by Actin'. Wiring harness tips now say seed posse globals, not Actin'.

## Shipped

SKILL.md, pattern-hand.md, wiring.md, references.md, checklist.md. No PHP/tests.
