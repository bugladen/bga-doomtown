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
 * LeMat Revolver (_24162) — Resolution, Boot: Only use this ability if this
 * dude is a stud and your shooter. While, by including the top card of your
 * discard pile with your draw hand, you have three pairs (of different values),
 * increase your hand rank by this dude's bullet rating.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\PokerHand;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Joker;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24162;
use Bga\Games\doomtown\EventFactory;

class Action_24162 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Resolution: raise hand rank (three pairs)');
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
        if (!$owner instanceof _24162 || $owner->Booted) {
            return false;
        }

        $host = $this->getHostDude($game, $owner);
        if ($host === null || !$game->isDudeInPlayerPosse($host->Id, $playerId)) {
            return false;
        }

        if ($game->getShootoutShooterIdForPlayer($playerId) !== $host->Id) {
            return false;
        }

        if ($game->getEffectiveBulletType($host) !== 'Stud') {
            return false;
        }

        return self::hasThreePairsWithTopDiscard($game, $playerId);
    }

    /**
     * Check whether the player's draw hand plus the top card of their discard
     * pile contains three pairs of different values.
     */
    public static function hasThreePairsWithTopDiscard(Game $game, int $playerId): bool
    {
        $hand = $game->evaluateGamblingHand($playerId);
        if ($hand === null) {
            return false;
        }

        $topDiscard = $game->getTopCardInPlayerDiscard($playerId);
        if ($topDiscard === null) {
            return false;
        }

        $ranks = [];
        foreach ($hand->faces as $face) {
            $rank = (int) ($face['rank'] ?? 0);
            if ($rank > 0) {
                $ranks[] = $rank;
            }
        }

        $wildCount = 0;
        if ($topDiscard instanceof Joker) {
            $wildCount = 1;
        } else {
            $discardRank = $topDiscard->ModifiedValue > 0
                ? (int) $topDiscard->ModifiedValue
                : (int) ($topDiscard->Rank ?? 0);
            if ($discardRank <= 0) {
                return false;
            }
            $ranks[] = $discardRank;
        }

        $counts = array_count_values($ranks);
        $naturalPairs = 0;
        $singletons = 0;
        foreach ($counts as $count) {
            if ($count >= 2) {
                $naturalPairs++;
            } elseif ($count === 1) {
                $singletons++;
            }
        }

        return ($naturalPairs + min($wildCount, $singletons)) >= 3;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::SHOOTOUT_RESOLUTION_24162) {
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
        if ($game->getShootoutShooterIdForPlayer($playerId) !== $host->Id) {
            throw new UserException(clienttranslate('That dude must be your shooter'));
        }
        if ($game->getEffectiveBulletType($host) !== 'Stud') {
            throw new UserException(clienttranslate('That dude must be a stud'));
        }
        if (!self::hasThreePairsWithTopDiscard($game, $playerId)) {
            throw new UserException(clienttranslate('You do not have three pairs of different values with the top card of your discard pile'));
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
