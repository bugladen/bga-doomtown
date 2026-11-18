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
 * ArgumentsTrait.php
 *
 * Game-state argument providers (arg* from states.inc.php).
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;

trait ArgumentsTrait
{
    /**
     * @return array{
     *   availableDecks: list<array{id: string, name: string, gang: string, outfit: string}>
     * }
     */
    public function argDeckPicker(): array
    {
        $available = [];
        foreach ($this->getStarterDeckCatalog() as $deck) {
            $available[] = [
                'id' => $deck->id,
                'name' => $deck->name,
                'gang' => $deck->gang,
                'outfit' => $deck->outfit,
            ];
        }

        return [
            'availableDecks' => $available,
        ];
    }

    /**
     * Private per player: Ghost Rock budget (+ hand on refresh via Deck query).
     * Live hand delivery is notifyPlayer(startingChoiceHand); deck icon counts
     * come from that notif / playerDeckCount (not state args).
     *
     * @return array{
     *   _private: array<int, array{stash: int, hand: list<array<string, mixed>>}>
     * }
     */
    public function argChooseStartingDudes(): array
    {
        $private = [];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $playerId = (int) $playerId;
            $stash = (int) $this->getUniqueValueFromDB(
                "SELECT player_stash FROM player WHERE player_id = {$playerId}"
            );
            $private[$playerId] = [
                'stash' => $stash,
                'hand' => $this->getCardPropertiesInPlayerHand($playerId),
            ];
        }

        return [
            '_private' => $private,
        ];
    }

    /**
     * Private per player: pending Core deed + Ghost Rock.
     *
     * @return array{
     *   _private: array<int, array{deed: ?array<string, mixed>, stash: int}>
     * }
     */
    public function argChooseCoreDeedSide(): array
    {
        $pending = $this->getPendingCoreDeeds();
        $private = [];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $playerId = (int) $playerId;
            $deed = null;
            if (isset($pending[$playerId])) {
                $deed = $this->getCardObjectFromDb($pending[$playerId])->getPropertyArray($this);
            }
            $stash = (int) $this->getUniqueValueFromDB(
                "SELECT player_stash FROM player WHERE player_id = {$playerId}"
            );
            $private[$playerId] = [
                'deed' => $deed,
                'stash' => $stash,
            ];
        }

        return [
            '_private' => $private,
        ];
    }

    /**
     * Public ante pot + private Lowball hand (and play hand for refresh).
     *
     * @return array{
     *   ante: int,
     *   _private: array<int, array{
     *     gamblingHand: list<array<string, mixed>>,
     *     hand: list<array<string, mixed>>
     *   }>
     * }
     */
    public function argGamblin(): array
    {
        $private = [];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $playerId = (int) $playerId;
            $private[$playerId] = [
                'gamblingHand' => $this->getCardPropertiesInGamblingHand($playerId),
                'hand' => $this->getCardPropertiesInPlayerHand($playerId),
            ];
        }

        return [
            'ante' => (int) $this->globals->get(Game::ANTE, 0),
            '_private' => $private,
        ];
    }

    /**
     * Public list of in-play Dudes + Stash for the upkeep discard panel.
     *
     * @return array{
     *   playerId: int,
     *   stash: int,
     *   bankDebt: int,
     *   totalUpkeep: int,
     *   dudes: list<array<string, mixed>>
     * }
     */
    public function argUpkeepDiscardDudes(): array
    {
        $playerId = (int) $this->getActivePlayerId();
        $row = $this->getObjectFromDB(
            "SELECT player_stash, player_bank_debt " .
            "FROM player WHERE player_id = {$playerId}"
        );
        $stash = (int) ($row['player_stash'] ?? 0);
        $bankDebt = (int) ($row['player_bank_debt'] ?? 0);
        $dudes = [];
        $totalUpkeep = 0;
        foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
            if (!$dude instanceof Dude) {
                continue;
            }
            $surcharge = $this->getOtherFactionUpkeepSurcharge($dude, $playerId);
            $payable = $this->getPayableUpkeepForDude($dude, $playerId);
            $totalUpkeep += $payable;
            $props = $dude->getPropertyArray($this);
            // DT2e: panel must show payable upkeep (other-faction + influence).
            $props['factionUpkeepSurcharge'] = $surcharge;
            $props['payableUpkeep'] = $payable;
            // Prefer payable for clients that only read modifiedUpkeep.
            $props['modifiedUpkeep'] = $payable;
            $dudes[] = $props;
        }

        return [
            'playerId' => $playerId,
            'stash' => $stash,
            'bankDebt' => $bankDebt,
            'totalUpkeep' => $totalUpkeep,
            'dudes' => $dudes,
        ];
    }

    /**
     * High Noon: private play hand + stash, plus deed ids that can be built now.
     * Public canPlayDeed is true only when the active player has at least one
     * deed in hand they can afford (and otherwise legally build).
     *
     * @return array{
     *   passCount: int,
     *   canPlayDeed: bool,
     *   _private: array<int, array{
     *     stash: int,
     *     hand: list<array<string, mixed>>,
     *     buildableDeedIds: list<int>
     *   }>
     * }
     */
    public function argHighNoon(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $private = [];
        $activeBuildable = [];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $playerId = (int) $playerId;
            $stash = (int) $this->getUniqueValueFromDB(
                "SELECT player_stash FROM player WHERE player_id = {$playerId}"
            );
            $hand = $this->getCardPropertiesInPlayerHand($playerId);
            $buildable = [];
            foreach ($this->cards->getCardsInLocation($this->getPlayerHandName($playerId)) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if ($card instanceof Deed && $this->canBuildDeed($card, $playerId, $stash)) {
                    $buildable[] = $card->Id;
                }
            }
            if ($playerId === $activeId) {
                $activeBuildable = $buildable;
            }
            $private[$playerId] = [
                'stash' => $stash,
                'hand' => $hand,
                'buildableDeedIds' => $buildable,
            ];
        }

        return [
            'passCount' => (int) $this->globals->get(Game::PASS_COUNT, 0),
            // WHY: Button visibility — deed in hand AND enough Stash for at least one.
            'canPlayDeed' => $activeBuildable !== [],
            '_private' => $private,
        ];
    }

    /**
     * Same private hand / buildable list as High Noon while choosing a deed.
     *
     * @return array{
     *   passCount: int,
     *   canPlayDeed: bool,
     *   _private: array<int, array{
     *     stash: int,
     *     hand: list<array<string, mixed>>,
     *     buildableDeedIds: list<int>
     *   }>
     * }
     */
    public function argHighNoonBuildDeed(): array
    {
        return $this->argHighNoon();
    }

    /**
     * Private args for playerReaction / playerPayForReaction states.
     * Full React option lists land with card React handlers.
     *
     * @return array{_private: array{active: array{args: array<string, mixed>}}}
     */
    public function argsForStatePrivate(): array
    {
        return [
            '_private' => [
                'active' => [
                    'args' => [],
                ],
            ],
        ];
    }

    /**
     * Args for chooseNextReaction (Dealer orders simultaneous Reacts).
     *
     * @return array{reactions: list<array<string, mixed>>}
     */
    public function argsChooseNextReaction(): array
    {
        return [
            'reactions' => [],
        ];
    }
}
