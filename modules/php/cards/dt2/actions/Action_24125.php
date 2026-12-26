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
 * Circle M Ranch (_24125) — Controller Noon, Boot: If you have 3 or fewer cards in your hand, draw a card.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\SystemException;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24125;

class Action_24125 extends CardAction
{
    /** Printed gate: "If you have 3 or fewer cards in your hand". */
    public const MAX_HAND_TO_DRAW = 3;

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Circle M Ranch: Boot to draw a card');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24125 || $owner->Booted) {
            return false;
        }

        // WHY play-hand count (Hand-{pid}): rulebook "your hand" is the play hand, not a draw/poker hand.
        if ($this->getPlayHandCount($game, $playerId) > self::MAX_HAND_TO_DRAW) {
            return false;
        }

        return $this->canDrawACard($game, $playerId);
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $owner = $this->getOwningCard($game);
        return [
            'deedId' => $owner instanceof _24125 ? $owner->Id : 0,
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
        if (!$owner instanceof _24125) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // WHY: Boot cost goes through EventCardBooted only — EventHub logs the boots line.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        $usedAction = $this;
        if ($owner instanceof _24125) {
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

        try {
            $drawn = $game->playerDrawCard($playerId);
        } catch (SystemException) {
            throw new UserException(clienttranslate('You cannot draw a card'));
        }

        $game->notifyPlayer(
            $playerId,
            'drawCard',
            clienttranslate('Private: You drew ${card_inject_code} because of ${source_inject_code}.'),
            [
                'card_inject_code' => $drawn->getInjectCode(),
                'source_inject_code' => $owner instanceof _24125 ? $owner->getInjectCode() : '',
                'card' => $drawn->getHandPropertyArray($game, $playerId),
            ]
        );
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} drew a card because of ${deed_inject_code}.'),
            [
                'player_id' => $playerId,
                'player_name' => $game->getPlayerNameById($playerId),
                'deed_inject_code' => $owner instanceof _24125 ? $owner->getInjectCode() : '',
            ]
        );
        $game->notifyPlayerDeckCount($playerId);

        $game->advanceHighNoonAfterPlay();
    }

    private function getPlayHandCount(Game $game, int $playerId): int
    {
        return (int) $game->cards->countCardsInLocation($game->getPlayerHandName($playerId));
    }

    /**
     * Empty deck reshuffles discard first (DT2e). Both piles empty means the draw cannot happen.
     */
    private function canDrawACard(Game $game, int $playerId): bool
    {
        $deckCount = (int) $game->cards->countCardsInLocation($game->getPlayerDeckName($playerId));
        $discardCount = (int) $game->cards->countCardsInLocation($game->getPlayerDiscardName($playerId));
        return $deckCount > 0 || $discardCount > 0;
    }
}
