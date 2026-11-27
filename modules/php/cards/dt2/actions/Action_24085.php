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
 * Baker Andrews — Resolution: if your hand is cheatin', give Baker 1 bounty
 * to raise your hand rank by 1.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\PokerHand;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24085;

class Action_24085 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Raise hand rank (cheatin\')');
    }

    public function isResolutionAction(): bool
    {
        return true;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24085) {
            return false;
        }
        // WHY: Resolutions affect dudes in the shootout unless bringing one in —
        // Baker targets himself, so he must already be in the controller's posse.
        if (!$game->isDudeInPlayerPosse($owner->Id, $playerId)) {
            return false;
        }

        $hand = $game->evaluateGamblingHand($playerId);
        if ($hand === null || !$hand->isCheatin()) {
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

        if ($state === States::SHOOTOUT_RESOLUTION_24085) {
            $owner = $this->getOwningCard($game);
            $args['dudeId'] = $owner instanceof _24085 ? $owner->Id : 0;
            $args['shootout'] = $game->getShootoutClientState();
        }

        return $args;
    }

    /**
     * Give Baker 1 bounty and raise the active player's hand rank by 1.
     */
    public function resolveResolution(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24085 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if (!$game->isDudeInPlayerPosse($owner->Id, $playerId)) {
            throw new UserException(clienttranslate('Baker Andrews must be in your posse'));
        }

        $hand = $game->evaluateGamblingHand($playerId);
        if ($hand === null || !$hand->isCheatin()) {
            throw new UserException(clienttranslate('Your hand must be cheatin\''));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        // WHY: buildWorld first — otherwise setUsed→getCardById rebuilds RAM and
        // wipes this addCardToWorld (Allie avoids that because boot events already built World).
        $game->world->buildWorld();

        // Rulebook: while a dude has bounty they are wanted; +1 from bank onto the dude.
        $owner->Bounty += 1;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        // WHY: setUsed reads World RAM and writes it back — keep bounty on the World card.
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
        if (!$owner instanceof _24085) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $game->notifyAllPlayers(
            'dudeBountyChanged',
            clienttranslate('${dude_inject_code} gains 1 bounty (bounty: ${bounty})'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'dude_inject_code' => $owner->getInjectCode(),
                'card_id' => $owner->Id,
                'bounty' => $owner->Bounty,
                'dude' => $owner->getPropertyArray($game),
            ]
        );

        $raised = $game->raiseShootoutHandRank($playerId, 1);
        $game->notifyAllPlayers(
            'shootoutHandRankChanged',
            clienttranslate('${player_name} raises their hand rank with ${dude_inject_code} (${hand_rank})'),
            [
                'i18n' => ['hand_rank'],
                'player_id' => $playerId,
                'player_name' => $playerName,
                'dude_inject_code' => $owner->getInjectCode(),
                'hand_rank' => PokerHand::rankLabelFor($raised),
                'handRank' => $raised,
                'delta' => 1,
            ]
        );

        $game->advanceShootoutResolutionAfterPlay();
    }
}
