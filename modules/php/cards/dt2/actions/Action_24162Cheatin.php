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
 * LeMat Revolver (_24162) — Cheatin' Resolution, Boot: Increase your hand rank
 * by this dude's bullet rating.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\PokerHand;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24162;
use Bga\Games\doomtown\EventFactory;

class Action_24162Cheatin extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Cheatin\' Resolution: raise hand rank by bullets');
    }

    public function isResolutionAction(): bool
    {
        return true;
    }

    public function isCheatinResolutionAction(): bool
    {
        return true;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24162 || $owner->Booted) {
            return false;
        }

        $host = $this->getHostDude($game, $owner);
        if ($host === null || !$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            return false;
        }

        $opponentId = $game->getShootoutOpponentId($playerId);
        if ($opponentId <= 0 || $game->hasCheatinResolutionBeenUsedAgainst($opponentId)) {
            return false;
        }

        $oppHand = $game->evaluateGamblingHand($opponentId);
        if ($oppHand === null || !$oppHand->isCheatin()) {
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

        if ($state === States::SHOOTOUT_RESOLUTION_24162_CHEATIN) {
            $owner = $this->getOwningCard($game);
            $host = $owner instanceof _24162 ? $this->getHostDude($game, $owner) : null;
            $args['cardId'] = $owner instanceof _24162 ? $owner->Id : 0;
            $args['dudeId'] = $host !== null ? $host->Id : 0;
            $args['bullets'] = $host !== null ? max(0, (int) $host->ModifiedBullets) : 0;
            $args['shootout'] = $game->getShootoutClientState();
        }

        return $args;
    }

    public function resolveResolution(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24162 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($this->Used || $owner->Booted) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $host = $this->getHostDude($game, $owner);
        if ($host === null || !$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            throw new UserException(clienttranslate('That dude must be in your posse'));
        }

        $opponentId = $game->getShootoutOpponentId($playerId);
        if ($opponentId <= 0 || $game->hasCheatinResolutionBeenUsedAgainst($opponentId)) {
            throw new UserException(clienttranslate('A Cheatin\' Resolution has already been used against that player'));
        }

        $oppHand = $game->evaluateGamblingHand($opponentId);
        if ($oppHand === null || !$oppHand->isCheatin()) {
            throw new UserException(clienttranslate('Your opponent\'s hand must be cheatin\''));
        }

        $delta = max(0, (int) $host->ModifiedBullets);

        $game->world->buildWorld();
        $bootEvent = EventFactory::createCardBootedEvent($playerId, $owner->Id);
        $game->world->queueEvent($bootEvent);
        $game->world->runEvents(true);

        // WHY: Reload after boot runEvents so setUsed writes against fresh Booted state.
        $freshOwner = $game->getCardObjectFromDb($owner->Id);
        if ($freshOwner instanceof _24162) {
            $game->world->addCardToWorld($freshOwner);
            $action = $freshOwner->getActionById($this->Id);
            if ($action instanceof self) {
                $action->setUsed($game, true);
                $game->world->runEvents(true);
            }
            $owner = $freshOwner;
        }

        $game->markCheatinResolutionUsedAgainst($opponentId);

        $raised = $game->raiseShootoutHandRank($playerId, $delta);
        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $game->notifyAllPlayers(
            'shootoutHandRankChanged',
            clienttranslate('${player_name} raises their hand rank by ${delta} with ${card_inject_code} (${hand_rank})'),
            [
                'i18n' => ['hand_rank'],
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_inject_code' => $owner->getInjectCode(),
                'hand_rank' => PokerHand::rankLabelFor($raised),
                'handRank' => $raised,
                'delta' => $delta,
            ]
        );

        $game->advanceShootoutResolutionAfterPlay();
    }

    private function getHostDude(Game $game, _24162 $owner): ?Dude
    {
        if (preg_match('/^Dude-(\d+)$/', $owner->Location, $m) !== 1) {
            return null;
        }
        $card = $game->getCardObjectFromDb((int) $m[1]);

        return $card instanceof Dude ? $card : null;
    }
}
