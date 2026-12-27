> Part of **create-spell**. Open from [SKILL.md](SKILL.md) when Text has player-choice Noon / Shootout / React cast abilities.

## Pattern B — Player-choice cast Actions on a Spell

Canonical Shootout Hex: **Soul Blast `_24181`** (`Action_24181` + `State_shootout24181` + optional `State_shootout24181Joker`).

### Classify the timing word

| Printed timing | Hub |
|---|---|
| `<b>Shootout… Hex/Miracle/Spirit…</b>` | Shootout plays — `isShootoutAction() === true`; choose via `actShootoutPlayChosen` |
| `<b>Noon… Hex/Miracle/Spirit…</b>` | High Noon Actin' — default CardAction (not shootout/resolution); mirror create-outfit / Allie |
| `<b>React…</b>` | **Not** a cast Action — own `React_NNNNN` (`IHasReacts`). After-cast confirm/decline → create-dude Pattern A. Any-phase → shared `playerReaction` hub ([create-deed pattern-react](../create-deed/pattern-react.md)). |
| `<b>Resolution…</b>` | Unusual on spells; if printed, `isResolutionAction()` + Baker hub |

### Spell card shell

```php
class _NNNNN extends Spell implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();
        // … printed fields …
        $this->Actions = [new Action_NNNNN()];
        $this->resetCard();
    }

    // Skip __wakeup in pre-production / Studio testing.
    // Add only for live-table Action revival after deploy (same as Dude/Outfit).
}
```

`Spell::getPropertyArray` already ships `addActionProperties` when `IHasActions`.

### Action gates (`isAvailableToPlayer`)

Always require a **real legal set** (do not show then reject):

1. Spell unbooted, Action not Used, controller match.
2. Host Dude from `Location` `Dude-{id}` (`getHostDude`).
3. Host has the school skill (`getKeywordRating !== null`).
4. Timing location: Shootout → host in controller's posse; Noon → follow printed nearby/control rules.
5. At least one legal target exists (e.g. `getOpposingPosseDudeIds`).

### Resolve skeleton (Shootout Hex)

1. Validate target ∈ opposing posse.
2. Stash target id; announce cast (inject codes).
3. **Boot spell** (`EventCardBooted`) → `runEvents`.
4. **Pull**; if Joker → `nextState('joker')` and return.
5. `resolveSkillTest` → success / margin / fail branches.
6. `finishPull`; mark Action Used; `advanceShootoutPlaysAfterPlay`.

### State ids

| Step | Constant pattern | Example |
|---|---|---|
| Choose target / confirm | `40` + card code → `4024181` | `SHOOTOUT_24181` |
| Joker value (or 2nd step) | `50` + card code → `5024181` | `SHOOTOUT_24181_JOKER` |

Grepp `States.php` for the literal before shipping (`.cursor/rules/unique-state-ids.mdc`). Wire `"NNNNN"` transition from `SHOOTOUT_PLAYS` (or Actin' choose) + `transitionToChosenShootoutAction` `instanceof` branch.

### JS habits

- `.dt2` layers: **enter owns highlights**; `onUpdateActionButtons` only **refreshes buttons**.
- **Any posse Dude pick during a shootout** (own or opposing; Shootout plays / Resolution / Hex targets): highlight **`#dt-shootout-overlay .dt-shootout-dude`** only — **not** board `#card-{id}` via `applyActinDudeHighlights`. Mirror shooter/casualty/flee / `applyShootout24181Highlights`. Workspace rule: `.cursor/rules/shootout-panel-select.mdc`.
- Reuse `dt-actin-selectable/selected` classes **on panel nodes** so Confirm/Back chrome stays shared.
- Joker: thirteen value buttons (A,2–10,J,Q,K).

### Do not

- Put cast logic inside `actShootoutPass` or hardcode one spell button on the hub.
- Boot the host as the Hex Boot cost (boot the **spell** unless text says otherwise).
- Allow Back after the spell is already Booted / pull revealed.
- Skip FakeGame when adding `Game::` globals — tests load FakeGame instead of `modules/php/Game.php`.
