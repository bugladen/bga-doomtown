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
 * Mustang (_24155) — Noon, Boot: Move this dude (without booting).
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
use Bga\Games\doomtown\cards\dt2\_24155;

class Action_24155 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Move this dude (without booting)');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24155 || $owner->Booted) {
            return false;
        }

        $host = $this->getHostDude($game, $owner);
        if ($host === null || (int) $host->ControllerId !== $playerId) {
            return false;
        }
        if (!$host->isInPlay() || !$game->isValidPlayLocation($host->Location)) {
            return false;
        }

        // WHY: DT2e p. 21 Example 1 — moving a dude via card effect works even if
        // the dude is already booted, and does not boot them if they are unbooted.
        return count($this->getDestinations($game, $host, $playerId)) > 0;
    }

    public function getHostDude(Game $game, _24155 $owner): ?Dude
    {
        if (!preg_match('/^Dude-(\d+)$/', (string) $owner->Location, $matches)) {
            return null;
        }
        $host = $game->getCardObjectFromDb((int) $matches[1]);
        return $host instanceof Dude ? $host : null;
    }

    /**
     * Any other play location in play; moving via Mustang never boots the dude.
     *
     * @return list<array{location: string, willBoot: bool, deedId: int|null, label: string}>
     */
    public function getDestinations(Game $game, Dude $host, int $playerId): array
    {
        $from = $host->Location;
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
        if ($state !== States::HIGH_NOON_24155) {
            return $args;
        }

        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);
        $host = $owner instanceof _24155 ? $this->getHostDude($game, $owner) : null;

        $args['goodsId'] = $owner instanceof _24155 ? $owner->Id : 0;
        $args['dudeId'] = $host instanceof Dude ? $host->Id : 0;
        $args['dude'] = $host instanceof Dude ? $host->getPropertyArray($game) : null;
        $args['destinations'] = $host instanceof Dude
            ? $this->getDestinations($game, $host, $playerId)
            : [];

        return $args;
    }

    /**
     * Boot Mustang and move its host Dude to $location without booting the Dude.
     */
    public function resolveNoonMove(Game $game, string $location): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24155 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $host = $this->getHostDude($game, $owner);
        if ($host === null || (int) $host->ControllerId !== $playerId || !$host->isInPlay()) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $location = trim($location);
        $from = $host->Location;
        if ($location === '' || $location === $from || !$game->isValidPlayLocation($location)) {
            throw new UserException(clienttranslate('Choose a valid destination'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        // Pay printed Boot cost on Mustang via world event.
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        // Move host Dude without booting (preserves booted state if already booted).
        $host = $game->getCardObjectFromDb($host->Id);
        if (!$host instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $locationArg = $game->parseDeedIdFromLocation($location) ?? $playerId;
        $game->moveCard($host->Id, $location, $locationArg, $host);

        $props = $host->getPropertyArray($game);
        $deedId = $game->parseDeedIdFromLocation($location);
        if ($deedId !== null) {
            $props['deedId'] = $deedId;
        }

        $destination = $game->getPlayLocationLabel($location, $playerId);
        $args = [
            'player_id' => $playerId,
            'player_name' => $playerName,
            'card_id' => $host->Id,
            'card_inject_code' => $host->getInjectCode(),
            'destination' => $destination,
            'from_location' => $from,
            'to_location' => $location,
            'booted' => $host->Booted,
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

        // Reload Mustang before marking Used so booted state & actionUsed notif stay in sync.
        $owner = $game->getCardObjectFromDb($owner->Id);
        if ($owner instanceof _24155) {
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
