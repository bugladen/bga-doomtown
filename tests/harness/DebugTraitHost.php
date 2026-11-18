<?php

namespace Bga\Games\doomtown\Tests\Harness;

use Bga\Games\doomtown\DeckTrait;
use Bga\Games\doomtown\DebugTrait;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\LocationTrait;

/**
 * FakeGame + real DebugTrait for studio debug helper coverage.
 */
class DebugTraitHost extends Game
{
    use DeckTrait;
    use LocationTrait;
    use DebugTrait;

    public function __construct()
    {
        parent::__construct();
        $this->cards = new MemoryDeck($this);
    }
}
