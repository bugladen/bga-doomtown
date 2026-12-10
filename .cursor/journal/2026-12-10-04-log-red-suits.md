# Red hearts/diamonds in game log

Ask: ♥/♦ in log hands should be red.

Done client-side only: `Utilities.logInject` wraps ♥/♦ in `.dt-log-suit-red` after badge replacement; CSS in doomtown.css (lighter red on dark theme for contrast).

WHY client-side: PHP `PokerHand::formatFace/formatCards` feed `${cards}` / `${card_face}` as plain strings, and tests assert plain glyphs ('5♠'). Sending HTML from PHP is against the log rules and would break those asserts. logInject already runs on every formatted log line, so one spot covers reveals + pulls.

No PHP changed, so no new regression test; no JS test harness exists. Not verified visually in Studio.
