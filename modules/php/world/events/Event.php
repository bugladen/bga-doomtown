<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * Base class for queued World events. Lower priority numbers drain first.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

use Bga\Games\doomtown\world\World;

abstract class Event
{
    public const CHANGE_ACTIVE_PLAYER_PRIORITY = 9;
    public const TRANSITION_PRIORITY = 9;
    public const ACTION_RESOLVED_PRIORITY = 8;
    public const DEFERRED_REACTION_PRIORITY = 7;
    public const REACTION_PRIORITY = 6;
    public const LOWEST_PRIORITY = 5;
    public const LOW_PRIORITY = 4;
    public const MEDIUM_PRIORITY = 3;
    public const HIGH_PRIORITY = 2;
    public const HIGHEST_PRIORITY = 1;

    public World $world;
    public int $priority;
    public bool $runEventHubAfterCards;
    public bool $canceled;
    public bool $wasStacked;
    public ?int $batchId;
    public bool $runImmediately;

    public function __construct()
    {
        $this->priority = self::MEDIUM_PRIORITY;
        $this->runEventHubAfterCards = false;
        $this->canceled = false;
        $this->wasStacked = false;
        $this->batchId = null;
        $this->runImmediately = false;
    }

    public function queueEvent(Event $event): void
    {
        $this->world->queueEvent($event);
    }
}
