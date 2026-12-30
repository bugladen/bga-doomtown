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
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventDudeJoinedPosse;

class _24093 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24093';
        $this->Title = clienttranslate('Ramiro Mendoza');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 93;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Whenever Ramiro joins a posse, pay 1 ghost rock or discard him.');
        $this->Flavor = clienttranslate('"\'You get what you pay for\' was a compliment in his case, not an insult." -Jessica Patchett');
        $this->Keywords = [];
        $this->Illustrator = 'Jonathan Moore';
        $this->Image = '24093.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 3;
        $this->Value = 'Spades3';
        $this->Cost = 3;
        $this->Bullets = 3;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Stud');

        $this->resetCard();
    }

    /**
     * Forced trait: whenever Ramiro joins a posse, pay 1 GR or discard him.
     *
     * WHY enqueue when the stash can pay: join drains with skipTransitions, which
     * would swallow a Nightfall-style EventTransition. Callers hop after the drain.
     * WHY auto-discard at 0 GR: paying is impossible, so the "or" collapses.
     */
    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if (!($event instanceof EventDudeJoinedPosse)
            || (int) $event->dudeId !== $this->Id
            || $this->ControllerId <= 0
            || !$this->isInPlay()
        ) {
            return;
        }

        $game = $event->world->game;
        $playerId = (int) $this->ControllerId;
        $players = $game->loadPlayersBasicInfos();

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${card_inject_code} joins a posse: ${player_name} must pay 1 Ghost Rock or discard him'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? $game->getPlayerNameById($playerId),
                'card_inject_code' => $this->getInjectCode(),
            ]
        );

        if ($game->getPlayerStash($playerId) < 1) {
            $this->resolveDiscard($game);
            return;
        }

        $game->queueJoinPossePay24093($this->Id, $playerId);
    }

    public function resolvePay(Game $game): void
    {
        $playerId = $this->assertPendingChoice($game);
        if ($game->getPlayerStash($playerId) < 1) {
            throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
        }

        $game->removeGhostRockFromPlayerStash($playerId, 1);
        $players = $game->loadPlayersBasicInfos();
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} pays 1 Ghost Rock to keep ${card_inject_code} in the posse'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? $game->getPlayerNameById($playerId),
                'card_inject_code' => $this->getInjectCode(),
            ]
        );
        $game->clearJoinPossePay24093();
        $game->gamestate->nextState('resume');
    }

    public function resolveDiscard(Game $game): void
    {
        $playerId = (int) $this->ControllerId;
        $offer = $game->peekJoinPossePay24093();
        if ($offer !== null) {
            $playerId = $this->assertPendingChoice($game);
        } elseif ($playerId <= 0 || !$this->isInPlay()) {
            $game->clearJoinPossePay24093();
            return;
        }

        $game->removeDudeFromShootoutPosseIfPresent($this->Id);
        $game->removeDudeFromJobPosseIfPresent($this->Id);
        if ((int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0) === 1) {
            $game->notifyPosseSync();
        }
        if ((int) $game->globals->get(Game::JOB_ACTIVE, 0) === 1) {
            $game->notifyAllPlayers(
                'jobPosseUpdated',
                '',
                [
                    'side' => (string) $game->globals->get(Game::JOB_FORMING_SIDE, ''),
                    'leader_posse' => $game->getJobPosseIds(Game::JOB_LEADER_POSSE),
                    'mark_posse' => $game->getJobPosseIds(Game::JOB_MARK_POSSE),
                ]
            );
        }

        $players = $game->loadPlayersBasicInfos();
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} discards ${card_inject_code} rather than pay 1 Ghost Rock'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? $game->getPlayerNameById($playerId),
                'card_inject_code' => $this->getInjectCode(),
            ]
        );

        $game->discardDudeFromPlayByEffect($this, $playerId, $this->Id);
        $game->clearJoinPossePay24093();
        if ($offer !== null) {
            $game->gamestate->nextState('resume');
        }
    }

    private function assertPendingChoice(Game $game): int
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $offer = $game->peekJoinPossePay24093();
        if ($offer === null
            || (int) $offer['dudeId'] !== $this->Id
            || (int) $offer['playerId'] !== $playerId
            || (int) $this->ControllerId !== $playerId
            || !$this->isInPlay()
        ) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        return $playerId;
    }
}
