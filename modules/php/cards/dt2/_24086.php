<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Spell;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventHexCastResolved;

class _24086 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24086';
        $this->Title = clienttranslate('Dave "Slim" Gorman');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 86;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>React:</b> After Dave casts a Shootout Hex, you may discard the Hex to have all dudes currently in the shootout become a draw for this round.');
        $this->Flavor = clienttranslate('"I run Gomorra\'s streets now."');
        $this->Keywords = [
            clienttranslate('Huckster 1'),
        ];
        $this->Illustrator = 'David Hammond';
        $this->Image = '24086.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 7;
        $this->Value = 'Spades7';
        $this->Cost = 5;
        $this->Bullets = 1;
        $this->Influence = 2;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if (!($event instanceof EventHexCastResolved)) {
            return;
        }
        // WHY: Printed "After Dave casts" — identity gate on the caster Dude.
        if ((int) $event->dudeId !== $this->Id) {
            return;
        }
        if ((int) $this->ControllerId <= 0) {
            return;
        }

        $game = $event->world->game;
        $hex = $game->getCardObjectFromDb((int) $event->hexId);
        if (!$hex instanceof Spell || !$hex->hasKeyword('Hex')) {
            return;
        }
        // Hex must still be attached to Dave so the React can discard it.
        if ($hex->Location !== $game->getDudeAttachmentLocationName($this->Id)) {
            return;
        }

        $game->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, $this->Id);
        $game->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_HEX_ID, $hex->Id);
    }

    /**
     * Confirm React: discard the Hex; all shootout dudes count as Draw this round.
     */
    public function resolveReactConfirm(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }
        if ((int) $this->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ((int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0) !== $this->Id) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $hexId = (int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_HEX_ID, 0);
        $hex = $hexId > 0 ? $game->getCardObjectFromDb($hexId) : null;
        if (!$hex instanceof Spell
            || $hex->Location !== $game->getDudeAttachmentLocationName($this->Id)
        ) {
            throw new UserException(clienttranslate('That Hex is no longer attached'));
        }

        $game->world->queueEvent(
            EventFactory::createCardDiscardedFromPlayEvent(
                (int) ($hex->OwnerId ?: $hex->ControllerId ?: $playerId),
                $hex->Id,
                $hex->Location,
                $this->Id,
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

        $game->advanceShootoutPlaysAfterPlay(false);
    }

    /**
     * Decline the optional React; resume Shootout Plays.
     */
    public function resolveReactDecline(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }
        if ((int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0) !== $this->Id) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $game->clearHexCastReactPending();
        $game->advanceShootoutPlaysAfterPlay(false);
    }
}
