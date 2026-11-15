<?php

namespace Bga\Games\doomtown\Tests\Harness;

use Bga\Games\doomtown\ZombieTrait;

/**
 * Exposes doZombieTurn for quit-player regression coverage.
 * Inherits FrameworkActionsTrait + ArgumentsTrait from FrameworkActionsGame.
 */
class ZombieTraitGame extends FrameworkActionsGame
{
    use ZombieTrait;

    public function runZombieTurn(array $state, int $playerId): void
    {
        $this->doZombieTurn($state, $playerId);
    }
}
