# bga-doomtown

Doomtown Reloaded on Board Game Arena.

## Regression tests

Local PHP harness (no PHPUnit), patterned after the sibling `7s5s` project:

```
php tests/run.php
php tests/run.php tests/regression/framework/DeckTrait_Test.php
```

When changing game PHP under `modules/php/`, add or extend a suite under `tests/regression/` and run the runner before finishing. See `.cursor/rules/regression-tests.mdc`.
