# Doomtown BGA skill bootstrap

Created project skill `.cursor/skills/doomtown-bga/` so agents treat `../7s5s` as a BGA architecture exemplar while building weird-west Doomtown (not pirates).

## WHY

User wants this repo adapted “similar to” 7s5s on the BGA framework, but the product is Doomtown (wild west supernatural). Without an explicit skill, agents will clone Theah/city/renown/duel semantics and pirate flavor. The skill forces: Studio docs first, 7s5s for structure only, Doomtown domain vocabulary.

## Contents

- `SKILL.md` — triggers, workflow, anti-patterns; mandates https://doc.studio.boardgamearena.com/
- `reference-bga-from-7s5s.md` — file map of what to study in sibling repo
- `reference-domain.md` — phase/object mapping + shootout ≠ duel + theme checklist

## Naming convention (2026-11-14 follow-up)

User: Pascal Case for **class names and file names**. WHY: deliberate break from 7s5s `_01021.php` style — keep Doomtown modules readable and consistent. Captured in:

- `.cursor/rules/pascal-case-names.mdc` (`alwaysApply: true`)
- skill `SKILL.md` + `reference-bga-from-7s5s.md`

Studio-fixed root filenames stay as BGA requires.

## Open

- Studio scaffold is landing (`gameinfos.inc.php`, tpl, SFTP). Next: state graph for Gamblin'/Upkeep/High Noon/Sundown under Pascal Case module names.
- Confirm which Doomtown edition/ruleset is authoritative when implementing (Reloaded vs classic vs later packs).
