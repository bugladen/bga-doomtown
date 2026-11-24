# Journal discipline ported from 7s5s

## Why this instead of a CLAUDE.md

User asked for journal entries "the same way 7s does them." 7s puts the full REQUIRED: Journal block in `CLAUDE.md` (Claude Code). This repo already had `.cursor/journal/` + a one-liner in the doomtown-bga skill, but agents were writing thin What/Why/Notes changelogs (e.g. Nightfall, Call Out) without the 7s session-start summary, mid-decision logging, opinionated voice, or "work isn't finished until journaled" gate.

dt agents live on Cursor rules (`alwaysApply`), not Claude Code's CLAUDE.md. Putting the discipline in `.cursor/rules/journal.mdc` is the structural mirror — same text/intent as 7s § REQUIRED: Journal, wired where this project's agents actually load instructions.

Considered alternatives:
- Drop a root `CLAUDE.md` copy: would work for Claude Code only; Cursor wouldn't always-apply it the same way.
- Only expand the skill one-liner: skills aren't always loaded; easy to skip.
- Always-apply rule + skill pointer: agents see it every turn; skill still points new feature work at it.

## What changed

- Added `.cursor/rules/journal.mdc` (alwaysApply) — full 7s journal protocol adapted for `.cursor/journal/`
- Updated doomtown-bga skill journal bullet to require the rule, not "if folder exists"

## Gotcha for next agents

Older dt journals through 2026-11-21 are often WHAT-heavy section templates. Don't treat that format as the standard going forward — prefer WHY, alternatives considered, unfinished work, honest opinions. Updating an old note is fine when continuing the same topic; don't rewrite history just for style.
