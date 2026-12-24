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
 * Asakichi Cooke (_24015) — Noon: Discard a card to move one of your other
 * dudes from this location (without booting, even if booted).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24015;

class Action_24015 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Discard a card to move another dude from this location');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24015 || !$game->isValidPlayLocation($owner->Location)) {
            return false;
        }

        if (count($this->getHandCardIds($game, $playerId)) === 0) {
            return false;
        }

        if (count($this->getEligibleDudeIds($game, $owner, $playerId)) === 0) {
            return false;
        }

        return count($this->getDestinations($game, $owner, $playerId)) > 0;
    }

    /**
     * Card IDs currently in $playerId's play hand.
     *
     * @return list<int>
     */
    public function getHandCardIds(Game $game, int $playerId): array
    {
        $ids = [];
        foreach ($game->cards->getCardsInLocation($game->getPlayerHandName($playerId)) as $row) {
            $cardId = (int) ($row['id'] ?? $row['card_id'] ?? 0);
            if ($cardId > 0) {
                $ids[] = $cardId;
            }
        }
        return $ids;
    }

    /**
     * Other dudes controlled by $playerId at Asakichi Cooke's current location.
     *
     * @return list<int>
     */
    public function getEligibleDudeIds(Game $game, _24015 $owner, int $playerId): array
    {
        $location = (string) $owner->Location;
        if (!$game->isValidPlayLocation($location)) {
            return [];
        }

        $eligible = [];
        foreach ($game->cards->getCardsInLocation($location) as $row) {
            $cardId = (int) ($row['id'] ?? $row['card_id'] ?? 0);
            if ($cardId <= 0 || $cardId === $owner->Id) {
                continue;
            }
            $card = $game->getCardObjectFromDb($cardId);
            if (
                $card instanceof Dude
                && (int) $card->ControllerId === $playerId
                && $card->isInPlay()
            ) {
                $eligible[] = (int) $card->Id;
            }
        }

        return $eligible;
    }

    /**
     * Any other play location in play; moving via Asakichi Cooke never boots the dude.
     *
     * @return list<array{location: string, willBoot: bool, deedId: int|null, label: string}>
     */
    public function getDestinations(Game $game, _24015 $owner, int $playerId): array
    {
        $from = (string) $owner->Location;
        $destinations = [];
        foreach ($game->getAllPlayLocations() as $location) {
            if ($location === $from) {
                continue;
            }
            $destinations[] = [
                'location' => $location,
                'willBoot' => false,
                'deedId' => $game->parseDeedIdFromLocation($location),
                'label' => $game->getPlayLocationLabel($location, $playerId),
            ];
        }

        return $destinations;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        if ($state !== States::HIGH_NOON_24015) {
            return $args;
        }

        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);

        $args['sourceId'] = $owner instanceof _24015 ? $owner->Id : 0;
        $args['actinDudeIds'] = $owner instanceof _24015
            ? $this->getEligibleDudeIds($game, $owner, $playerId)
            : [];
        $args['destinations'] = $owner instanceof _24015
            ? $this->getDestinations($game, $owner, $playerId)
            : [];
        $args['_private'] = [
            $playerId => [
                'hand' => $game->getCardPropertiesInPlayerHand($playerId),
            ],
        ];

        return $args;
    }

    /**
     * Discard a card from hand to move one of your other dudes from Asakichi's
     * location to $location without booting (even if booted).
     */
    public function resolveNoonMove(Game $game, int $discardCardId, int $dudeId, string $location): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24015 || (int) $owner->ControllerId !== $playerId || !$owner->isInPlay()) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $from = (string) $owner->Location;
        if (!$game->isValidPlayLocation($from)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // Validate discard card is in active player's play hand.
        $handIds = $this->getHandCardIds($game, $playerId);
        if (!in_array($discardCardId, $handIds, true)) {
            throw new UserException(clienttranslate('That card is not in your play hand'));
        }

        // Validate chosen dude is one of player's other dudes at Asakichi's location.
        $eligibleDudeIds = $this->getEligibleDudeIds($game, $owner, $playerId);
        if (!in_array($dudeId, $eligibleDudeIds, true)) {
            throw new UserException(clienttranslate('Choose one of your other dudes at this location'));
        }

        $location = trim($location);
        if ($location === '' || $location === $from || !$game->isValidPlayLocation($location)) {
            throw new UserException(clienttranslate('Choose a valid destination'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        // 1. Pay cost: discard the chosen card from play hand.
        $discardCard = $game->getCardObjectFromDb($discardCardId);
        $discardLocation = $game->getPlayerDiscardName($playerId);
        $game->moveCard($discardCardId, $discardLocation, $playerId, $discardCard);

        $game->notifyAllPlayers(
            'cardDiscardedFromHand',
            clienttranslate('${player_name} discards ${card_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $discardCard->Id,
                'card_inject_code' => $discardCard->getInjectCode(),
                'card' => $discardCard->getPropertyArray($game),
                'discard' => $game->getCardPropertiesInPlayerDiscard($playerId),
            ]
        );

        // 2. Move the chosen dude without booting (preserves booted state if already booted).
        $dude = $game->getCardObjectFromDb($dudeId);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $locationArg = $game->parseDeedIdFromLocation($location) ?? $playerId;
        $game->moveCard($dude->Id, $location, $locationArg, $dude);

        $props = $dude->getPropertyArray($game);
        $deedId = $game->parseDeedIdFromLocation($location);
        if ($deedId !== null) {
            $props['deedId'] = $deedId;
        }

        $destination = $game->getPlayLocationLabel($location, $playerId);
        $args = [
            'player_id' => $playerId,
            'player_name' => $playerName,
            'card_id' => $dude->Id,
            'card_inject_code' => $dude->getInjectCode(),
            'destination' => $destination,
            'from_location' => $from,
            'to_location' => $location,
            'booted' => $dude->Booted,
            'dude' => $props,
        ];
        if ($deedId !== null) {
            $destDeed = $game->getCardObjectFromDb($deedId);
            if ($destDeed instanceof Deed) {
                $args['destination'] = $destDeed->getInjectCode();
            } else {
                $args['i18n'] = ['destination'];
            }
        } else {
            $args['i18n'] = ['destination'];
        }

        $game->notifyAllPlayers(
            'moveDude',
            clienttranslate('${player_name} moves ${card_inject_code} to ${destination}'),
            $args
        );

        // DT2e: recheck deed control after dudes move to or from deeds.
        $game->refreshDeedControlAfterMove($from, $location);

        // 3. Mark Asakichi Cooke's Noon Action Used and notify clients.
        $owner = $game->getCardObjectFromDb($owner->Id);
        if ($owner instanceof _24015) {
            $game->world->buildWorld();
            $game->world->addCardToWorld($owner);
            $action = $owner->getActionById($this->Id);
            if ($action instanceof self) {
                $action->setUsed($game, true);
            }
            $game->world->runEvents(true);
        }

        $game->advanceHighNoonAfterPlay();
    }
}
