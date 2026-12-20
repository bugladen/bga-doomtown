> Part of **create-good**. Mirror the closest exemplar instead of inventing new patterns.

| Card | File(s) | Demonstrates |
|---|---|---|
| **Faithful Hound** (`_24153`) | `cards/dt2/_24153.php`, `actions/Action_24153.php`, `States/dt2/State_shootout24153*.php`, `tests/regression/dt2/_24153_Test.php` | **Canonical Shootout Goods Action** (`IHasActions` + `Sidekick`): opposing posse Goods targeting (Spells excluded), Boot cost via `EventCardBooted`, pre-pull description + target value log before `startPull()`, Joker `5024153` (`zombie()` picks `1`), post-pull Boot-vs-Discard choice `6024153`, discarding both Goods + `refreshDudeAttachmentBonuses` + `notifyPosseSync`, multi-copy `CHOSEN_ACTION` lookup, shootout panel `#dt-shootout-attach-{id}` selection with auto-splay |
| **Pearl-Handled Revolver** (`_24156`) | `cards/dt2/_24156.php` | Pure stat/Shooter Good: `Weapon`, `Bullets = 0`, `Shooter = clienttranslate('Stud')` ("This dude is a stud" with no bullet bonus) |
| **Shotgun** (`_24151`) | `cards/dt2/_24151.php` | Brass bullet bonus (`Bullets = 1`, `Shooter = clienttranslate('Bonus')`) + `Weapon` stub |
| **Soul Blast** (`_24181`) | `cards/dt2/actions/Action_24181.php`, `States/dt2/State_shootout24181*.php` | Shootout attachment Action targeting opposing **Dudes** (`#dt-shootout-overlay .dt-shootout-dude`) + `startSkillPull()` pre-pull log + Joker `5024181` (`zombie()` picks `13`) |
| **Long Strides Ranch** (`_24117`) | `cards/dt2/actions/Action_24117.php` | `Horse` keyword counting, attaching Goods from hand via card effect, Gadget invention via `startSkillPull()` / `completeSkillPull()` |
| **Framework Goods lifecycle** | `cards/Goods.php`, `LocationTrait.php` (`getTradableGoodsOnDude`, `refreshDudeAttachmentBonuses`), `FrameworkActionsTrait.php` (4.2 Buy Goods, 4.3 Trade Goods, `actInventGadget`), `ShootoutTrait.php` (`getEffectiveBulletType`, `discardSidekickAsCasualty`) | Core Goods stats, trade rules, Gadget invention, and Sidekick casualty handling |
