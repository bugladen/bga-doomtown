<?php

namespace Bga\Games\doomtown\Tests\Harness;

use Bga\Games\doomtown\cards\Action;
use Bga\Games\doomtown\world\events\Event;

/** Fixture card that vetoes every event. */
class VetoCard extends Action
{
    public function __construct()
    {
        parent::__construct();
        $this->Code = 'veto';
        $this->Title = 'Veto';
    }

    public function eventCheck(Event $event): void
    {
        unset($event);
        throw new \Exception('blocked by card');
    }
}
