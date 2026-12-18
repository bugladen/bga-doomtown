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
 * Clanton Ranch (_24114) — Controller Noon, Boot: If you are not the Dealer, gain 1 ghost rock.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24114;

class Action_24114 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Clanton Ranch: Boot to gain 1 Ghost Rock');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24114 || $owner->Booted) {
            return false;
        }

        $dealerId = (int) $game->globals->get(Game::DEALER, 0);
        return $dealerId !== $playerId;
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $owner = $this->getOwningCard($game);
        return [
            'deedId' => $owner instanceof _24114 ? $owner->Id : 0,
        ];
    }

    public function resolveNoonBoot(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if (!$this->isAvailableToPlayer($playerId, $game)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24114) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // WHY: Boot cost goes through EventCardBooted only — EventHub logs the boots line.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        $usedAction = $this;
        if ($owner instanceof _24114) {
            $game->world->addCardToWorld($owner);
            foreach ($owner->getActions() as $candidate) {
                if ($candidate->Id === $this->Id) {
                    $usedAction = $candidate;
                    break;
                }
            }
        }

        $usedAction->setUsed($game, true);
        $game->world->runEvents(true);

        $stash = $game->addGhostRockToStash($playerId, 1);
        // WHY: card_id lets the client fly Ghost Rock from Clanton Ranch into Stash.
        $game->notifyAllPlayers(
            'stash',
            clienttranslate('${deed_inject_code}: ${player_name} gains 1 Ghost Rock (Stash: ${stash})'),
            [
                'player_id' => $playerId,
                'player_name' => $game->getPlayerNameById($playerId),
                'deed_inject_code' => $owner instanceof _24114 ? $owner->getInjectCode() : '',
                'card_id' => $owner instanceof _24114 ? $owner->Id : 0,
                'amount' => 1,
                'stash' => $stash,
            ]
        );

        $game->advanceHighNoonAfterPlay();
    }
}
