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
 * Dave "Slim" Gorman — React: After Dave casts a Shootout Hex, you may discard
 * the Hex so all shootout dudes become a draw this round.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\reacts;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Spell;
use Bga\Games\doomtown\cards\dt2\_24086;
use Bga\Games\doomtown\cards\reacts\CardReact;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventHexCastResolved;

class React_24086 extends CardReact
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Discard Hex — all Draw this round');
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if (!($event instanceof EventHexCastResolved)) {
            return;
        }

        // WHY: DT2e once-per-turn — Used Reacts do not open another window until Nightfall.
        if ($this->Used) {
            return;
        }

        $game = $event->world->game;
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24086) {
            return;
        }
        // WHY: Printed "After Dave casts" — identity gate on the caster Dude.
        if ((int) $event->dudeId !== $owner->Id) {
            return;
        }
        if ((int) $owner->ControllerId <= 0) {
            return;
        }

        $hex = $game->getCardObjectFromDb((int) $event->hexId);
        if (!$hex instanceof Spell || !$hex->hasKeyword('Hex')) {
            return;
        }
        // Hex must still be attached to Dave so the React can discard it.
        if ($hex->Location !== $game->getDudeAttachmentLocationName($owner->Id)) {
            return;
        }

        $game->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, $owner->Id);
        $game->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_HEX_ID, $hex->Id);
    }

    public function getReactDescription(Game $game): string
    {
        // WHY parent first: CardReact owns "{Title} > React: ". Dave's window is
        // still State_shootout24086, so the GameState copies this same breadcrumb.
        return parent::getReactDescription($game) . clienttranslate(
            '${you} may discard the Hex so all shootout dudes become a draw this round'
        );
    }

    /**
     * Confirm React: discard the Hex; all shootout dudes count as Draw this round.
     */
    public function resolveConfirm(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24086 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ((int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0) !== $owner->Id) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $hexId = (int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_HEX_ID, 0);
        $hex = $hexId > 0 ? $game->getCardObjectFromDb($hexId) : null;
        if (!$hex instanceof Spell
            || $hex->Location !== $game->getDudeAttachmentLocationName($owner->Id)
        ) {
            throw new UserException(clienttranslate('That Hex is no longer attached'));
        }

        $game->world->queueEvent(
            EventFactory::createCardDiscardedFromPlayEvent(
                (int) ($hex->OwnerId ?: $hex->ControllerId ?: $playerId),
                $hex->Id,
                $hex->Location,
                $owner->Id,
                true
            )
        );
        $game->world->runEvents(true);

        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 1);
        $game->clearHexCastReactPending();

        // WHY: Discard notif already logged the Hex; this announces the round effect.
        $game->notifyAllPlayers(
            'message',
            clienttranslate('All dudes in the shootout become a draw this round'),
            []
        );
        // WHY: Panel badges only — board seats keep printed Stud/Draw.
        $game->notifyShootoutPanelBulletTypes();

        // WHY: Once-per-turn (DT2e §6) — setUsed queues actionUsed so hover strikethrough
        // updates; Nightfall EventNightfallRefresh clears it (CardReact::handleEvent).
        $owner = $game->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof _24086) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $game->world->addCardToWorld($owner);
        $react = $owner->getReactById($this->Id);
        if ($react instanceof self) {
            $react->setUsed($game, true);
        } else {
            $this->setUsed($game, true);
        }
        $game->world->runEvents(true);

        $game->advanceShootoutPlaysAfterPlay(false);
    }

    /**
     * Decline the optional React; resume Shootout Plays.
     */
    public function resolveDecline(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24086) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ((int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0) !== $owner->Id) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $game->clearHexCastReactPending();
        $game->advanceShootoutPlaysAfterPlay(false);
    }
}
