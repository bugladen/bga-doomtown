<?php

namespace Bga\Games\doomtown\Tests\Harness;

use Bga\Games\doomtown\ArgumentsTrait;
use Bga\Games\doomtown\DeckTrait;
use Bga\Games\doomtown\FrameworkActionsTrait;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\JobTrait;
use Bga\Games\doomtown\LocationTrait;
use Bga\Games\doomtown\NightfallTrait;
use Bga\Games\doomtown\ShootoutTrait;
use Bga\Games\doomtown\StatesTrait;

/**
 * FakeGame + real FrameworkActionsTrait / ArgumentsTrait for act* / arg* coverage.
 * StatesTrait included so after-choice reveal flows can be exercised end-to-end.
 */
class FrameworkActionsGame extends Game
{
    use DeckTrait;
    use LocationTrait;
    use ShootoutTrait;
    use JobTrait;
    use NightfallTrait;
    use FrameworkActionsTrait;
    use ArgumentsTrait;
    use StatesTrait;

    public function __construct()
    {
        parent::__construct();
        $this->cards = new MemoryDeck($this);
    }
}
