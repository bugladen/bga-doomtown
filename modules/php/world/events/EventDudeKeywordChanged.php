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
 * A Dude's effective keyword changed (gained, lost, or rating changed).
 *
 * WHY a change event rather than gain/lose edges only: Bobo (_24045) keys off the
 * highest Huckster rating. Huckster 1 → Huckster 3 is not a "gained the keyword"
 * edge, but the bonus must still move. Null rating means the keyword is absent.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world\events;

class EventDudeKeywordChanged extends Event
{
    public int $dudeId = 0;
    /** Controller (not owner) when the keyword changed. */
    public int $controllerId = 0;
    /** Base keyword name, e.g. "Huckster" (no rating). */
    public string $keyword = '';
    /** Rating before the change, or null when the Dude did not have the keyword. */
    public ?int $previousRating = null;
    /** Rating after the change, or null when the Dude no longer has the keyword. */
    public ?int $rating = null;
    /** Card that caused it, or 0 for a framework rule / Studio. */
    public int $sourceId = 0;

    public function __construct()
    {
        parent::__construct();
        // WHY: the grant is already persisted; cards react first, hub may sync later.
        $this->runEventHubAfterCards = true;
    }
}
