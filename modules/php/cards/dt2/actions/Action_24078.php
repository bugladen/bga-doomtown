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
 * Allie Hensman — Noon, Boot: if she is at Town Square, gain 1 permanent CP.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24078;

class Action_24078 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Gain a permanent control point');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24078) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }
        // WHY: Gate on Deck-synced Location — World RAM alone can be stale after moves.
        if (!$game->isTownSquareLocation($owner->Location)) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::HIGH_NOON_24078) {
            $owner = $this->getOwningCard($game);
            $args['dudeId'] = $owner instanceof _24078 ? $owner->Id : 0;
        }

        return $args;
    }

    /**
     * Boot Allie and give her +1 permanent control point (BonusControl).
     */
    public function resolveNoonBoot(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24078 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if (!$game->isTownSquareLocation($owner->Location)) {
            throw new UserException(clienttranslate('Allie Hensman must be in Town Square'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} boots ${dude_inject_code} in Town Square'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'dude_inject_code' => $owner->getInjectCode(),
            ]
        );

        // WHY: Boot cost via events so EventHub notifs stay consistent with outfit Actin'.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof _24078) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // WHY: Printed Control must survive attachment rebuild — permanent CP lives on BonusControl.
        // Text has no "if she does not already have" — stackable (unlike Sloane Nightfall CP).
        $owner->BonusControl += 1;
        $game->refreshDudeAttachmentBonuses($owner);
        // WHY: setUsed reads World RAM and writes it back — stale World would wipe BonusControl.
        $game->world->addCardToWorld($owner);

        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof _24078) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $control = $game->getTotalControlForPlayer($playerId);
        $game->notifyAllPlayers(
            'dudeControlChanged',
            clienttranslate('${dude_inject_code} gains a permanent control point'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'dude_inject_code' => $owner->getInjectCode(),
                'card_id' => $owner->Id,
                'dude' => $owner->getPropertyArray($game),
                'control' => $control,
                'influence' => $game->getTotalInfluenceForPlayer($playerId),
            ]
        );

        $game->advanceHighNoonAfterPlay();
    }
}
