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
 * Railroad Station (_24141) — Controller Noon, Boot: Move your dude from this
 * location to another location (without booting).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24141;

class Action_24141 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Move your dude from this location (without booting)');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24141 || $owner->Booted) {
            return false;
        }

        if ($this->getEligibleDudeIds($game, $owner, $playerId) === []) {
            return false;
        }

        return $this->getDestinations($game, $owner, $playerId) !== [];
    }

    /**
     * Dudes controlled by $playerId standing at this deed's seat.
     *
     * WHY include booted dudes: DT2e p. 21 Example 1 — "Noon, Boot: Move your
     * dude" may choose a dude even if they are already booted.
     *
     * @return list<int>
     */
    public function getEligibleDudeIds(Game $game, _24141 $owner, int $playerId): array
    {
        $seat = $game->getDeedLocationName($owner->Id);
        $eligible = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if (
                $dude->Location === $seat
                && (int) $dude->ControllerId === $playerId
            ) {
                $eligible[] = (int) $dude->Id;
            }
        }

        return $eligible;
    }

    /**
     * Any other play location in play; moving via Railroad Station never boots the dude.
     *
     * @return list<array{location: string, willBoot: bool, deedId: int|null, label: string}>
     */
    public function getDestinations(Game $game, _24141 $owner, int $playerId): array
    {
        $from = $game->getDeedLocationName($owner->Id);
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
        if ($state !== States::HIGH_NOON_24141) {
            return $args;
        }

        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);

        $args['deedId'] = $owner instanceof _24141 ? $owner->Id : 0;
        $args['actinDudeIds'] = $owner instanceof _24141
            ? $this->getEligibleDudeIds($game, $owner, $playerId)
            : [];
        $args['destinations'] = $owner instanceof _24141
            ? $this->getDestinations($game, $owner, $playerId)
            : [];

        return $args;
    }

    /**
     * Boot the deed and move $dudeId from this seat to $location without booting.
     */
    public function resolveNoonMove(Game $game, int $dudeId, string $location): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24141 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $eligibleDudeIds = $this->getEligibleDudeIds($game, $owner, $playerId);
        if (!in_array($dudeId, $eligibleDudeIds, true)) {
            throw new UserException(clienttranslate('Choose one of your dudes at this location'));
        }

        $from = $game->getDeedLocationName($owner->Id);
        $location = trim($location);
        if ($location === '' || $location === $from || !$game->isValidPlayLocation($location)) {
            throw new UserException(clienttranslate('Choose a valid destination'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        // WHY: Boot cost goes through EventCardBooted so EventHub logs the generic
        // boots line. Do not also notify a duplicate "boots" message.
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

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

        // WHY reload after the event drain + find this Action on the reloaded owner: the
        // stale $this would be mutated while World/DB keeps a fresh Action with Used=false
        // (same trap as Clanton Ranch _24114).
        $owner = $game->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof _24141) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $game->world->addCardToWorld($owner);
        $usedAction = $this;
        foreach ($owner->getActions() as $candidate) {
            if ($candidate->Id === $this->Id) {
                $usedAction = $candidate;
                break;
            }
        }
        $usedAction->setUsed($game, true);
        $game->world->runEvents(true);

        $game->advanceHighNoonAfterPlay();
    }
}
