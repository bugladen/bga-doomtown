<?php

namespace Bga\Games\doomtown\Tests\Harness;

use Bga\Games\doomtown\ArgumentsTrait;
use Bga\Games\doomtown\DeckTrait;
use Bga\Games\doomtown\DebugTrait;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\JobTrait;
use Bga\Games\doomtown\LocationTrait;
use Bga\Games\doomtown\NightfallTrait;
use Bga\Games\doomtown\ShootoutTrait;
use Bga\Games\doomtown\StatesTrait;

/**
 * FakeGame + real DebugTrait for studio debug helper coverage.
 * ShootoutTrait: force-cheatin' / force-legal helpers live next to evaluateGamblingHand.
 * StatesTrait: debug_SetControl needs getTotalControlForPlayer / getTotalInfluenceForPlayer.
 */
class DebugTraitHost extends Game
{
    use DeckTrait;
    use LocationTrait;
    use ShootoutTrait;
    use JobTrait;
    use NightfallTrait;
    use ArgumentsTrait;
    use StatesTrait;
    use DebugTrait;

    public function __construct()
    {
        parent::__construct();
        $this->cards = new MemoryDeck($this);
    }
}
