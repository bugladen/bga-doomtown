> Part of **create-action**. Open from [SKILL.md](SKILL.md) when Text has **`<b>Noon Job…</b>`**.

## Pattern — Noon Job (canonical: Mugging `_24216`)

Rulebook § Jobs. Jobs are Noon abilities. Full sequence (A from the 24216 group):

1. **Announce** (Actin' → leader → pay+trigger)
2. **Mark** (+ any printed pre-job effects, e.g. boot attachments)
3. **Form leader's posse** (fixed 4 windows — not shootout join rules)
4. **Form mark's posse** (oppose; shootout-adjacency rules; mark need not join)
5. **Check opposition** — unopposed → success; both posses → shootout at mark location → Shootout Plays (posses already filled)
6. **Resolve** — on success: leader posse home booted (framework) + printed “If successful…”; on fail: ability ends
7. **Discard** the Action card (if from hand) and dissolve posse / clear job globals

### Card Action responsibilities vs JobTrait

| Belongs on `Action_NNNNN` | Belongs in `JobTrait` |
|---|---|
| `isJob(): true`, `bootsLeaderToStart(): true` (for `Noon Job, Boot:`), availability (marks exist) | Leaders / opposing dudes helpers |
| `handleEvent(EventActionTriggered)` → transition to mark state | `beginJobAfterMarkEffects`, form steps, oppose, check opposition |
| Mark select + pre-job effects (boot attachments) | `finishLeaderJobPosseFormation` (validates `isJobLeaderPosseValid` before oppose) |
| Posse requirements & join/leave side effects (`isJobLeaderPosseValid`, `onDudeJoinedLeaderJobPosse`, `onDudeLeftLeaderJobPosse`) | `fireDudeJoinedPosse` / `actLeaveJobPosse` dispatch via `getActiveJobAction()` |
| `resolveJobSuccess` / optional post-success UI (ace attachments / `discardDudeFromPlayByEffect`) | Shootout branch from job; `resolveJobFromShootout`; leader posse home booted; `discardPlayedHandAction`; `failJobAndAdvance` |

WHY split: every Job shares posse form / oppose / shootout / cleanup. Card-specific mark targeting, posse requirements, join/leave side effects, and “if successful” text stay on the Action.

### Job hooks on `CardAction` (shipped with `_24235` Kidnappin')

| Hook | When it runs / WHY |
|---|---|
| `bootsLeaderToStart(): bool` | `payAndTriggerInHandAction()` (hand Jobs) and `startInPlayJob()` (in-play Jobs) boot the leader as the `Noon Job, Boot:` cost. |
| `isJobLeaderPosseValid(Game): bool` | Checked by `finishLeaderJobPosseFormation()` before offering opposition; fails cleanly via `failJobAndAdvance()` if unmet (and blocks premature Done at step 4 if positive-bullet joiners remain). Mark-select states + `JOB_FORM_LEADER_POSSE` need `'next' => States::HIGH_NOON`. |
| `onDudeJoinedLeaderJobPosse(Game, Dude)` | Called from `ShootoutTrait::fireDudeJoinedPosse()` when `JOB_ACTIVE === 1 && $side === 'leader'`. Dispatched via `getActiveJobAction()` (DB lookup by `JOB_CARD_ID`) so it works even though hand Actions are discarded on announce — covers leader join, steps 1–4 joins, and mid-shootout joins. |
| `onDudeLeftLeaderJobPosse(Game, Dude)` | Called from `JobTrait::actLeaveJobPosse()` on leader-side undo so join side effects (e.g. +1 bounty) are refunded cleanly. |
| `JobTrait::discardDudeFromPlayByEffect()` | Sibling to `aceDudeFromPlayByEffect()` for “If successful, discard the mark” — awards bounty, discards attachments, raises `EventDudeDiscarded`. |

### Printed order matters

Mugging: **Mark → boot up to two attachments → (job sequence) → if successful: send mark home booted → may ace up to two booted attachments.**

Do not move boot-attachments into success text. Call `beginJobAfterMarkEffects()` only after pre-job effects finish.

### Leader posse — four windows (rulebook)

| Step | Who may join |
|---|---|
| 1 | Unbooted at **leader's** location (boot to join). Exclude dudes already at the **mark** location — they join at step 4 without boot. |
| 2 | Unbooted **adjacent to leader** (boot + move toward mark). |
| 3 | Unbooted **adjacent to mark** (boot + move). |
| 4 | At **mark** location — join **without boot**, even if booted. |

**UX (shipped with 24216):**

- Always show **Join Posse** (disabled until a dude is selected) — same WHY as shootout form.
- Auto-advance empty windows via `settleJobLeaderFormStep()`; begin may skip straight to mark oppose when all windows empty.
- Status copy: plain location wording — **no `(n/4)` counters**. Steps 1–3 Done button label → **Next**; step 4 → **Done**.
- WHY keep four states instead of one mega-Done: rulebook windows are real; skip empties + distinct prompts instead of lying about the sequence.

### Mark oppose

Reuse shootout adjacency (`getPosseJoinInfo`). Mark need not join. Unopposed → `JOB_SUCCESS` and resolve. Opposed → copy posses into shootout globals, jump to **Shootout Plays** (skip form/shooter setup that assume empty posses).

Private location bounty still applies when the shootout starts.

### Success / fail

- Unopposed or leader wins shootout → success path → card `resolveJobSuccess` (if any) → `finishJobAfterSuccessEffects`.
- Mark wins shootout → `failJobAndAdvance` (no success text).
- Framework sends **leader's posse home booted** on success (rulebook) — card text that also “sends the mark home” is extra and stays on the card Action.

### Shootout panel when the shootout is a Job

- Title: **Job Shootout** (not plain Shootout) — visible even when the panel is collapsed.
- Subtitle: job card Title; Tippy via `jobCard` property array (hand cards are not on board seats — hydrate like log inject).
- `getShootoutClientState` / job `shootoutStarted`: `job`, `jobTitle`, `jobCard`. Call-out path: `job: false`, `jobCard: null`.
- Location line: **public** home labels (`describePublicPlayLocation`) — never viewer-relative “an opponent's home”.

### In-play Jobs (Dude / Deed / Outfit)

Same `JobTrait` after mark. Differences:

- Ability may be `CardAction` (not `HandAction`); Actin' in-play path (no hand pay).
- If the Job is printed on a Dude, that Dude **must** be the leader (rulebook).
- “Noon Job, Boot:” — the **leader** boots for the cost, even if the ability is on goods/spell/outfit.

Do not invent a second posse pipeline for in-play Jobs.

### Do not

- Invent a separate High Noon “Play Action” / “Start Job” hub button — Actin' already covers 4.7 + 4.8.
- Use shootout join windows for the **leader's** job posse (fixed 4-step sequence).
- Discard the Action card at announce — rulebook: discard once the job has resolved (success or fail).
- Hardcode `gamestate->nextState('24216')` inside Framework for every Job — prefer `EventActionTriggered` → card `handleEvent` → `EventTransition`.
- Put “prevent job” third-party flows in 2p until product asks (rulebook allows it when mark uncontrolled).
