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
 * A card's bullet type (Stud / Draw) changed — Dudes today.
 *
 * Permanent / board: printed Shooter plus attached Goods such as Pearl-Handled
 * Revolver _24156 (`shootoutOnly` false; previous/new are ModifiedShooter).
 * Shootout override: Jacqueline / Rattler / Nabbe / Winchester Stud-until-end,
 * Dave all-Draw this round (`shootoutOnly` true; previous/new are
 * getEffectiveBulletType). Board seats follow getDudeCurrentBulletType().
 *
 * WHY Card (not Dude-only): matches EventCardBulletsChanged / EventCardInfluenceChanged
 * naming.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventCardBulletTypeChanged extends Event
{
    public int $cardId = 0;
    /** Controller (not owner) at the moment bullet type changed. */
    public int $controllerId = 0;
    /** Effective bullet type before the change ('Stud' or 'Draw'). */
    public string $previousBulletType = '';
    /** Effective bullet type after the change ('Stud' or 'Draw'). */
    public string $bulletType = '';
    /** Card that caused it, or 0 for a framework rule / Studio. */
    public int $sourceId = 0;
    /**
     * True when only shootout math changed (Stud-until-end, all-Draw round).
     * Board ModifiedShooter is unchanged. False for a permanent attachment /
     * ability type change.
     */
    public bool $shootoutOnly = false;

    public function __construct()
    {
        parent::__construct();
        // WHY: ModifiedShooter is already persisted by refresh; cards react first, hub may sync.
        $this->runEventHubAfterCards = true;
    }
}
