# Remove deprecated getGameName

## What

Deleted `getGameName()` from `Game.php`, `FakeGame.php`, the matching `Game_Test` case, and the abstract stub in `_ide_helper.php`.

## WHY

User: BGA deprecated it; unused now. Game name comes from elsewhere (Studio / gameinfos), so keeping our override only satisfied an obsolete abstract and a harness test that asserted the literal `'doomtown'`.

Left `_ide_helper` in sync so static analysis doesn't still require a subclass implementation. Did not touch 7s5s — their helper still has the abstract; their Game may still override.

## Feel

Pure cleanup. Suite green after dropping the test case.
