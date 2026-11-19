# Sundown victory check + Sundown end

## Why

After `SUNDOWN_BEGIN` “during sundown” events drain, DT2e §5 requires a victory check (control vs influence). Without a winner, Sundown ends (“after sundown”) before the next day. Nightfall is still skipped — drained end events go straight to `NEW_DAY`.

## What

- Flow: `SUNDOWN_BEGIN_EVENTS` → `SUNDOWN` → (`END_GAME` | `SUNDOWN_END` → events → `NEW_DAY`)
- 2p: CP > opponent influence; mutual beat → most CP; equal CP → continue
- Multiplayer: permanent VP via `bga->playerScore`; win at VP ≥ opponents; tie-break total VP then this-turn VP
- `EventSundownEnd` + reaction suite on `SUNDOWN_END_EVENTS`
- Regression coverage in `StatesTrait_Test` / `EventFactory_Test` / states integrity
