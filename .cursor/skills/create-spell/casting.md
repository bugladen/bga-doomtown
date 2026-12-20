> Part of **create-spell**. Open from [SKILL.md](SKILL.md) for any Hex/Miracle/Spirit ability that makes a skill test or pull.

## Rulebook order (DT2e Resolving Abilities + Spellcasters)

1. **Choose targets** named in the effect.
2. **Fulfill bolded costs** — Boot (spell), ghost rock, and **skill test** (casting: skill test is a cost).
3. **Resolve effects** sentence by sentence (success / fail / by-N branches).

If the spell cannot affect the game state when successful, it cannot be announced. On failure, the ability is still **Used** for the turn (unless Repeat).

## Skill test API

```
$total = $pullValue + ($caster->getKeywordRating($skill) ?? 0);
$success = $total >= $difficulty;
$margin = $total - $difficulty;
```

Helpers (already on Game via DeckTrait):

| Helper | Role |
|---|---|
| `startSkillPull($playerId, $caster, $skill, $difficulty)` | Logs skill test + needed pull value immediately before `cardPulled`, draws top card (reshuffle-if-empty), and stashes `Game::PULL_CARD_ID` (preferred for all skill tests) |
| `pullTopCardFromPlayerDeck($playerId)` | Low-level draw; only use via `startSkillPull` or `startPull` after logging description + target value |
| `finishPull($playerId, $card)` | Normal → discard (+ `cardDiscardedFromDeck`); **Joker → ace** to Boot Hill |
| `resolveSkillTest($caster, $skill, $difficulty, $pullValue)` | Returns `total` / `success` / `margin` / `rating` / `neededPull` |
| `Dude::getGrit()` | Clamped value (1–13) + max(0, bullets) + max(0, influence) |

School → skill string: Hex→`Huckster`, Miracle→`Blessed`, Spirit→`Shaman`.

### Variable difficulty (X)

Compute X **at confirm** from the chosen target (e.g. grit). Stash target id in `Game::SHOOTOUT_ABILITY_TARGET_ID` (or a Noon equivalent) before the pull so joker steps still know the difficulty.

### "Successful by N or more"

Use `$result['margin'] >= N` (e.g. Soul Blast ace when margin ≥ 6). Exact meet (`margin === 0`) is still success.

## Boot costs

- **`… Boot:`** on a spell → boot the **spell** via `EventCardBooted` **before** the pull.
- Fail text **"boot this Huckster/Blessed/Shaman"** → boot the **host Dude** after a failed test (separate event).
- Gate availability on spell **unbooted** + Action not Used + host has skill.

## Joker pulls

Rulebook: jokers on pulls have a chosen value. Printed jokers: ace after use.

1. After `pullTopCardFromPlayerDeck`, if `instanceof Joker` → stash `Game::PULL_CARD_ID`, transition to a **joker value** GameState (`50NNNNN`).
2. No **Back** after Hex/spell already Booted — costs are paid.
3. Player picks 1–13 → `finishCast` / resolve → `finishPull` aces the joker.
4. Zombie: pick 13 (max chance to succeed).

## Shootout mutations after success

| Effect | Helper |
|---|---|
| Send opposing dude home booted | `sendOpposingDudeHomeBootedByAbility($dude, $reasonPhrase)` |
| Ace opposing dude | `aceOpposingDudeByAbility($dude)` (awards bounty) |
| Advance / end | `advanceShootoutPlaysAfterPlay($ended)` — empty posse → `end` (**no flee**) |

Do not invent a second remove-from-posse path; reuse these wrappers.

## Action button labels

`CardAbilityTrait::getPropertyArray` prefixes `Title: Name` unless Title === shortName. When the Action `Name` is the spell Title (e.g. Soul Blast), leave Name = Title so the Shootout hub shows a single label — not `Soul Blast: Soul Blast`.
