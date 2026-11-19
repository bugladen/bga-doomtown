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
 * Board locations (home, Town Square, deeds) and DT2e adjacency / Noon-move boot rules.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;

trait LocationTrait
{
    public function getDeedLocationName(int $deedId): string
    {
        return 'Deed-' . $deedId;
    }

    public function getDudeAttachmentLocationName(int $dudeId): string
    {
        return 'Dude-' . $dudeId;
    }

    public function parseDudeIdFromAttachmentLocation(string $location): ?int
    {
        if (preg_match('/^Dude-(\d+)$/', $location, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * DT2e: you always control your home; never Town Square or an opponent's home;
     * deeds are controlled by their current ControllerId.
     */
    public function playerControlsLocation(int $playerId, string $location): bool
    {
        if ($this->isTownSquareLocation($location)) {
            return false;
        }

        $homeOwner = $this->parseHomePlayerId($location);
        if ($homeOwner !== null) {
            return $homeOwner === $playerId;
        }

        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId !== null) {
            $deed = $this->getCardObjectFromDb($deedId);
            return $deed instanceof Deed && (int) $deed->ControllerId === $playerId;
        }

        return false;
    }

    /**
     * Unbooted Dudes this player controls that sit at a location they control
     * (eligible to attach bought goods / learned spells).
     *
     * @return list<Dude>
     */
    public function getGoodsAttachableDudesForPlayer(int $playerId): array
    {
        $eligible = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if ($dude->Booted) {
                continue;
            }
            if (!$this->isValidPlayLocation($dude->Location)) {
                continue;
            }
            if (!$this->playerControlsLocation($playerId, $dude->Location)) {
                continue;
            }
            $eligible[] = $dude;
        }

        return $eligible;
    }

    /**
     * Goods currently attached to a Dude (location Dude-{id}).
     *
     * @return list<Goods>
     */
    public function getGoodsAttachedToDude(int $dudeId): array
    {
        $goods = [];
        $location = $this->getDudeAttachmentLocationName($dudeId);
        foreach ($this->cards->getCardsInLocation($location) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Goods) {
                $goods[] = $card;
            }
        }

        return $goods;
    }

    public function parseDeedIdFromLocation(string $location): ?int
    {
        if (preg_match('/^Deed-(\d+)$/', $location, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    public function isHomeLocation(string $location): bool
    {
        return str_starts_with($location, 'Home-');
    }

    public function parseHomePlayerId(string $location): ?int
    {
        if (preg_match('/^Home-(\d+)$/', $location, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    public function isTownSquareLocation(string $location): bool
    {
        return $location === Game::LOCATION_TOWN_SQUARE;
    }

    /**
     * Whether $location is an in-play deed seat (Deed-{id}) whose deed is Out of Town.
     */
    public function isOutOfTownDeedLocation(string $location): bool
    {
        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId === null) {
            return false;
        }
        $deed = $this->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            return false;
        }

        return str_starts_with($deed->Location, 'OutOfTown-');
    }

    public function isInTownDeedLocation(string $location): bool
    {
        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId === null) {
            return false;
        }
        $deed = $this->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            return false;
        }

        return !str_starts_with($deed->Location, 'OutOfTown-');
    }

    /**
     * Every legal Noon-move destination / dude seat currently in play.
     *
     * @return list<string>
     */
    public function getAllPlayLocations(): array
    {
        $locations = [Game::LOCATION_TOWN_SQUARE];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $locations[] = $this->getPlayerHomeName((int) $playerId);
        }
        foreach ($this->getAllInPlayDeeds() as $deed) {
            $locations[] = $this->getDeedLocationName($deed->Id);
        }

        return $locations;
    }

    /**
     * @return list<Deed>
     */
    public function getAllInPlayDeeds(): array
    {
        $deeds = [];
        $players = $this->loadPlayersBasicInfos();
        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            foreach (
                [
                    $this->getPlayerStreetLeftName($playerId),
                    $this->getPlayerStreetRightName($playerId),
                    $this->getPlayerOutOfTownName($playerId),
                ] as $location
            ) {
                foreach ($this->cards->getCardsInLocation($location) as $row) {
                    $card = $this->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof Deed) {
                        $deeds[] = $card;
                    }
                }
            }
        }

        return $deeds;
    }

    /**
     * All Dudes currently at a play location (any controller).
     *
     * @return list<Dude>
     */
    public function getAllInPlayDudes(): array
    {
        $dudes = [];
        foreach ($this->getAllPlayLocations() as $location) {
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if ($card instanceof Dude) {
                    $dudes[] = $card;
                }
            }
        }

        return $dudes;
    }

    /**
     * Unbooted Dudes this player controls that can take a Noon Move Your Dude play
     * (must also have at least one other play location to move to).
     *
     * @return list<Dude>
     */
    public function getMovableDudesForPlayer(int $playerId): array
    {
        $movable = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if ($dude->Booted) {
                continue;
            }
            if (!$this->isValidPlayLocation($dude->Location)) {
                continue;
            }
            // WHY: No destination ⇒ not a legal Noon move (button must stay hidden).
            if ($this->getNoonMoveDestinations($dude, $playerId) === []) {
                continue;
            }
            $movable[] = $dude;
        }

        return $movable;
    }

    /**
     * DT2e adjacency (p.10–11): street neighbors; Town Square ↔ all homes and
     * in-town deeds; Out of Town ↔ nothing.
     */
    public function areLocationsAdjacent(string $a, string $b): bool
    {
        if ($a === $b || $a === '' || $b === '') {
            return false;
        }
        if ($this->isOutOfTownDeedLocation($a) || $this->isOutOfTownDeedLocation($b)) {
            return false;
        }

        if ($this->isTownSquareLocation($a)) {
            return $this->isHomeLocation($b) || $this->isInTownDeedLocation($b);
        }
        if ($this->isTownSquareLocation($b)) {
            return $this->isHomeLocation($a) || $this->isInTownDeedLocation($a);
        }

        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $sequence = $this->getStreetLocationSequence((int) $playerId);
            $indexA = array_search($a, $sequence, true);
            $indexB = array_search($b, $sequence, true);
            if ($indexA === false || $indexB === false) {
                continue;
            }
            if (abs((int) $indexA - (int) $indexB) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Leftmost deed → … → Home → … → rightmost deed for one player's street.
     * Order-1 deeds sit next to Home (built first / innermost).
     *
     * @return list<string>
     */
    public function getStreetLocationSequence(int $playerId): array
    {
        $left = $this->getOrderedDeedLocationsOnStreet(
            $this->getPlayerStreetLeftName($playerId),
            true
        );
        $right = $this->getOrderedDeedLocationsOnStreet(
            $this->getPlayerStreetRightName($playerId),
            false
        );

        return array_merge($left, [$this->getPlayerHomeName($playerId)], $right);
    }

    /**
     * @return list<string> Deed-{id} keys ordered along the street
     */
    protected function getOrderedDeedLocationsOnStreet(string $streetLocation, bool $outerFirst): array
    {
        $byOrder = [];
        foreach ($this->cards->getCardsInLocation($streetLocation) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if (!$card instanceof Deed) {
                continue;
            }
            $order = (int) ($row['location_arg'] ?? 0);
            $byOrder[$order] = $this->getDeedLocationName($card->Id);
        }
        ksort($byOrder, SORT_NUMERIC);
        $ordered = array_values($byOrder);
        // Left side: higher order is farther from home (outer). Right: lower is inner.
        if ($outerFirst) {
            return array_reverse($ordered);
        }

        return $ordered;
    }

    /**
     * DT2e 4.6: Noon Move Your Dude boots by default; free (no boot) only when
     * leaving your home to an adjacent location, or leaving Town Square to an
     * adjacent location that is not your own home. Exceptions never un-require
     * an already-booted dude (caller must reject booted movers).
     */
    public function doesNoonMoveBoot(string $from, string $to, int $playerId): bool
    {
        $home = $this->getPlayerHomeName($playerId);

        if ($from === $home && $this->areLocationsAdjacent($from, $to)) {
            return false;
        }

        if (
            $from === Game::LOCATION_TOWN_SQUARE
            && $to !== $home
            && $this->areLocationsAdjacent($from, $to)
        ) {
            return false;
        }

        return true;
    }

    /**
     * Destinations for a Noon Move Your Dude (any other play location).
     *
     * @return list<array{location: string, willBoot: bool, deedId: int|null, label: string}>
     */
    public function getNoonMoveDestinations(Dude $dude, int $playerId): array
    {
        $from = $dude->Location;
        $destinations = [];
        foreach ($this->getAllPlayLocations() as $location) {
            if ($location === $from) {
                continue;
            }
            $destinations[] = [
                'location' => $location,
                'willBoot' => $this->doesNoonMoveBoot($from, $location, $playerId),
                'deedId' => $this->parseDeedIdFromLocation($location),
                'label' => $this->getPlayLocationLabel($location, $playerId),
            ];
        }

        return $destinations;
    }

    /**
     * Player-facing location label (translated string for notify / args i18n).
     */
    public function getPlayLocationLabel(string $location, int $viewerPlayerId): string
    {
        if ($this->isTownSquareLocation($location)) {
            return clienttranslate('Town Square');
        }

        $homeOwner = $this->parseHomePlayerId($location);
        if ($homeOwner !== null) {
            if ($homeOwner === $viewerPlayerId) {
                return clienttranslate('your home');
            }

            return clienttranslate("an opponent's home");
        }

        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId !== null) {
            $deed = $this->getCardObjectFromDb($deedId);
            if ($deed instanceof Deed) {
                return $deed->Title;
            }
        }

        return $location;
    }

    public function isValidPlayLocation(string $location): bool
    {
        return in_array($location, $this->getAllPlayLocations(), true);
    }

    /**
     * Sum of ModifiedInfluence on each player's Dudes at a deed seat.
     *
     * @return array<int, int> playerId => influence
     */
    public function getInfluenceTotalsAtDeed(int $deedId): array
    {
        $totals = [];
        $location = $this->getDeedLocationName($deedId);
        foreach ($this->cards->getCardsInLocation($location) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if (!$card instanceof Dude) {
                continue;
            }
            $playerId = (int) $card->ControllerId;
            if ($playerId <= 0) {
                continue;
            }
            $totals[$playerId] = ($totals[$playerId] ?? 0) + $card->ModifiedInfluence;
        }

        return $totals;
    }

    /**
     * DT2e: highest influence at a deed controls it. Tie or zero influence → owner.
     */
    public function resolveDeedControllerId(Deed $deed): int
    {
        $ownerId = (int) $deed->OwnerId;
        $totals = $this->getInfluenceTotalsAtDeed($deed->Id);
        $max = $totals === [] ? 0 : max($totals);
        // WHY: Zero influence (empty or all-zero) always leaves control with the owner.
        if ($max <= 0) {
            return $ownerId;
        }

        $leaders = [];
        foreach ($totals as $playerId => $influence) {
            if ($influence === $max) {
                $leaders[] = (int) $playerId;
            }
        }
        if (count($leaders) !== 1) {
            return $ownerId;
        }

        return $leaders[0];
    }

    /**
     * Recompute controller for a deed; notify + panel Control when it changes.
     *
     * @return bool true when ControllerId changed
     */
    public function applyDeedControlCheck(int $deedId): bool
    {
        $deed = $this->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            return false;
        }

        $previousControllerId = (int) $deed->ControllerId;
        $newControllerId = $this->resolveDeedControllerId($deed);
        if ($newControllerId === $previousControllerId) {
            return false;
        }

        $deed->ControllerId = $newControllerId;
        $deed->IsUpdated = true;
        $this->updateCardObjectInDb($deed);

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$newControllerId]['player_name'] ?? '';
        $props = $deed->getPropertyArray($this);
        if (str_starts_with($deed->Location, 'OutOfTown-')) {
            $props['streetSide'] = 'outOfTown';
        } elseif (str_starts_with($deed->Location, 'StreetLeft-')) {
            $props['streetSide'] = 'left';
        } elseif (str_starts_with($deed->Location, 'StreetRight-')) {
            $props['streetSide'] = 'right';
        }

        $controlByPlayer = [];
        foreach (array_unique([$previousControllerId, $newControllerId]) as $pid) {
            if ($pid > 0) {
                $controlByPlayer[(string) $pid] = $this->getTotalControlForPlayer($pid);
            }
        }

        $this->notifyAllPlayers(
            'deedControlChanged',
            clienttranslate('${player_name} takes control of ${deed_inject_code}'),
            [
                'player_id' => $newControllerId,
                'player_name' => $playerName,
                'deed_id' => $deed->Id,
                'deed_inject_code' => $deed->getInjectCode(),
                'previous_controller_id' => $previousControllerId,
                'controller_id' => $newControllerId,
                'deed' => $props,
                'control_by_player' => $controlByPlayer,
            ]
        );

        return true;
    }

    /**
     * After a Dude leaves/enters locations, refresh control on any involved deeds.
     */
    public function refreshDeedControlAfterMove(string $fromLocation, string $toLocation): void
    {
        $deedIds = [];
        foreach ([$fromLocation, $toLocation] as $location) {
            $deedId = $this->parseDeedIdFromLocation($location);
            if ($deedId !== null) {
                $deedIds[$deedId] = $deedId;
            }
        }
        foreach ($deedIds as $deedId) {
            $this->applyDeedControlCheck($deedId);
        }
    }
}
