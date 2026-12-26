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
 * Printed Action on a card in play (7s5s CardAction pattern).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\actions;

use Bga\Games\doomtown\cards\CardAbilityTrait;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventNightfallRefresh;

abstract class CardAction extends Action
{
    use CardAbilityTrait;

    public function __construct()
    {
        parent::__construct();
        $this->initializeAbility();
    }

    /**
     * Printed Resolution Actions (shootout Resolution window). Noon Actin'
     * scanners skip these so they never appear during High Noon.
     */
    public function isResolutionAction(): bool
    {
        return false;
    }

    /**
     * Printed Cheatin' Resolution Actions (special Resolution usable when an
     * opponent reveals a cheatin' hand; max one per cheatin' opponent per round).
     */
    public function isCheatinResolutionAction(): bool
    {
        return false;
    }

    /**
     * Printed Shootout Actions (shootout Plays window). Noon / Resolution
     * scanners skip these so they never appear outside Shootout plays.
     */
    public function isShootoutAction(): bool
    {
        return false;
    }

    /**
     * Printed "Repeat" in the timing line (e.g. "Shootout Repeat:"). DT2e rulebook § Abilities:
     * the ability may be used more than once per turn, so the once-per-turn Used flag does not
     * gate it. Any narrower limit is the card's own text (see isOncePerShootout()).
     *
     * WHY: without this, the Used gate in isAvailableToPlayer() blocks a Repeat ability for the
     * rest of the turn after its first use.
     */
    public function isRepeat(): bool
    {
        return false;
    }

    /**
     * Repeat abilities whose text says "You may use this ability once per shootout".
     *
     * WHY a shootout list and not Used: Used is refreshed by Nightfall and drives hover
     * strikethrough, but the limit must last exactly until shootout end. Game::markShootoutRepeatSpent
     * holds the spend; clearShootoutState() clears it and resets Used for hover.
     */
    public function isOncePerShootout(): bool
    {
        return false;
    }

    /**
     * Printed "Noon Job" (DT2e Jobs). Hand Jobs use HandAction; Jobs printed on a card
     * in play (e.g. a Dude) override this on a plain CardAction and are started by
     * FrameworkActionsTrait::startInPlayJob.
     */
    public function isJob(): bool
    {
        return false;
    }

    /**
     * "Noon Job, Boot:" — the leader boots to pay the cost (rulebook Jobs step 2).
     */
    public function bootsLeaderToStart(): bool
    {
        return false;
    }

    /**
     * Optional job-specific requirement on the leader's posse once formed
     * (e.g. Kidnappin' _24235: posse must have more total bullets than the mark).
     */
    public function isJobLeaderPosseValid(Game $game): bool
    {
        return true;
    }

    /**
     * Optional hook fired when a Dude joins the leader's posse during this job
     * (e.g. Kidnappin' _24235: give 1 bounty to each dude that joins your posse).
     */
    public function onDudeJoinedLeaderJobPosse(Game $game, \Bga\Games\doomtown\cards\Dude $dude): void
    {
    }

    /**
     * Optional hook fired when a Dude is removed from the leader's posse during
     * formation (undoing a join before confirming).
     */
    public function onDudeLeftLeaderJobPosse(Game $game, \Bga\Games\doomtown\cards\Dude $dude): void
    {
    }

    /**
     * In-play Job hook: runs after announce + cost payment. Must choose the mark and
     * either call Game::beginJobAfterMarkEffects() or hand off to a card GameState.
     */
    public function beginJob(Game $game): void
    {
        throw new \LogicException('Job Action must implement beginJob()');
    }

    /**
     * Optional hook after the leader's posse is seeded and before join windows run
     * (e.g. Harry _24073: a Gunslinger token joins the posse as the job starts).
     *
     * WHY here and not in applyMark: beginJobAfterMarkEffects resets JOB_LEADER_POSSE
     * to [leader], and empty join windows may immediately move that posse to the mark.
     */
    public function onJobLeaderPosseStarted(Game $game): void
    {
    }

    /**
     * "If this job is successful…" — runs after the leader's posse is sent home booted.
     * Default: no printed effect. Implementations must finish with
     * Game::finishJobAfterSuccessEffects() (or hand off to a GameState that does).
     */
    public function resolveJobSuccess(Game $game): void
    {
        $game->finishJobAfterSuccessEffects();
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if ($owner === null) {
            return false;
        }

        // WHY: Printed abilities on Dudes, Deeds, Goods, Spells, and Outfits are only
        // usable while the card is in play (DT2e). Action cards in hand use HandAction,
        // which overrides this method to check Hand-{playerId} instead.
        if (!$owner->isInPlay()) {
            return false;
        }

        if ((int) $owner->ControllerId !== $playerId) {
            return false;
        }

        if ($this->isRepeat()) {
            // WHY: Repeat ignores the turn Used flag. A once-per-shootout Repeat is gated by the
            // shootout spend list, which clearShootoutState() resets at shootout end.
            return !$this->isOncePerShootout() || !$game->isShootoutRepeatSpent($this->Id);
        }

        return !$this->Used;
    }

    /**
     * Record that this printed ability has resolved (ability-used.mdc). Call on the owner's
     * action instance so the World copy of the card is the one written back.
     *
     * - Non-Repeat: Used until Nightfall (hover strikethrough).
     * - Repeat, unlimited: nothing is spent; Used stays false so hover stays live.
     * - Repeat, once per shootout: record the spend for this shootout and set Used so hover
     *   strikes it; clearShootoutState() resets Used at shootout end.
     */
    public function markResolvedAbilityUsed(Game $game): void
    {
        if (!$this->isRepeat()) {
            $this->setUsed($game, true);
            return;
        }

        if ($this->isOncePerShootout()) {
            $game->markShootoutRepeatSpent($this->Id);
            $this->setUsed($game, true);
        }
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        // WHY: DT2e §6 Nightfall refreshes abilities so they can be used again.
        if ($event instanceof EventNightfallRefresh) {
            $owner = $this->getOwningCard($event->world->game);
            if ($owner === null || (int) $owner->ControllerId !== (int) $event->playerId) {
                return;
            }
            if ($this->Used) {
                $this->setUsed($event->world->game, false);
            }
        }
    }
}
