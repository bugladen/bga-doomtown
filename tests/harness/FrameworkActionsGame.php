<?php

namespace Bga\Games\doomtown\Tests\Harness;

use Bga\Games\doomtown\ArgumentsTrait;
use Bga\Games\doomtown\DeckTrait;
use Bga\Games\doomtown\FrameworkActionsTrait;
use Bga\Games\doomtown\Game;

/**
 * FakeGame + real FrameworkActionsTrait / ArgumentsTrait for act* / arg* coverage.
 */
class FrameworkActionsGame extends Game
{
    use DeckTrait;
    use FrameworkActionsTrait;
    use ArgumentsTrait;

    public function __construct()
    {
        parent::__construct();
        $this->cards = new MemoryDeck($this);
    }
}
