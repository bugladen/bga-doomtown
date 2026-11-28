# Card-number identifiers (no title-based methods)

## Why

User caught title-based JS/PHP action names (`actConfirmDaveGormanReact`, `onConfirmBakerAndrews`, …). Later expansions reprint titles with different numbers — name-keyed APIs collide or bind the wrong print.

## What changed

Renamed card-title identifiers to catalog numbers across JS + matching PHP `#[PossibleAction]` + notifs:

| Was | Now |
|---|---|
| DaveGorman React | `actConfirm24086` / `actDecline24086` |
| BakerAndrews | `actConfirm24085` |
| SoulBlast (+ joker / bolt / cast notif) | `actConfirm24181`, `actChoose24181JokerValue`, `animate24181Bolt`, `cast24181` |
| AllieHensman | `actConfirm24078` |
| LawDogsBoot (+ CSS target) | `actConfirm24009Boot`, `dt-24009-target`, `_24009*` fields |
| SloaneGang Gain* / condition notifs / place-clear helpers | `actGainGhostRock24012`, `condition24012Started`, `placeCondition24012` |

Left alone (intentionally): starter deck ids (`SDLawDogs`), Condition **display** string `SLOANE_GANG_CONDITION`, player-facing titles, comments that mention titles next to numbers, private test helpers like `attachSoulBlast`.

## Rule / skills

- New always-apply-ish rule: `.cursor/rules/card-number-identifiers.mdc`
- create-dude / create-outfit / create-spell SKILL + checklists point at it

## Tests

`php tests/run.php` on `_24009` `_24012` `_24078` `_24085` `_24086` `_24181` — all green.
