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
use Bga\Games\doomtown\cards\Goods;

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
     * High Noon: private play hand + stash, plus deed/goods/dude ids that can be played now.
     * Public canPlayDeed / canBuyGoods / canRecruitDude require an affordable legal card
     * (and for goods, an eligible Dude to attach to).
     *
     * @return array{
     *   passCount: int,
     *   canPlayDeed: bool,
     *   canBuyGoods: bool,
     *   canRecruitDude: bool,
     *   canMoveDude: bool,
     *   canTradeGoods: bool,
     *   movableDudeIds: list<int>,
     *   tradeDudeIds: list<int>,
     *   _private: array<int, array{
     *     stash: int,
     *     hand: list<array<string, mixed>>,
     *     buildableDeedIds: list<int>,
     *     buyableGoodsIds: list<int>,
     *     recruitableDudeIds: list<int>
     *   }>
     * }
     */
    public function argHighNoon(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $private = [];
        $activeBuildable = [];
        $activeBuyable = [];
        $activeRecruitable = [];
        $attachableDudes = $this->getGoodsAttachableDudesForPlayer($activeId);
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $playerId = (int) $playerId;
            $stash = (int) $this->getUniqueValueFromDB(
                "SELECT player_stash FROM player WHERE player_id = {$playerId}"
            );
            $hand = $this->getCardPropertiesInPlayerHand($playerId);
            $buildable = [];
            $buyable = [];
            $recruitable = [];
            foreach ($this->cards->getCardsInLocation($this->getPlayerHandName($playerId)) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if ($card instanceof Deed && $this->canBuildDeed($card, $playerId, $stash)) {
                    $buildable[] = $card->Id;
                }
                if ($card instanceof Goods && $this->canBuyGoods($card, $playerId, $stash)) {
                    $buyable[] = $card->Id;
                }
                if ($card instanceof Dude && $this->canRecruitDude($card, $playerId, $stash)) {
                    $recruitable[] = $card->Id;
                }
            }
            if ($playerId === $activeId) {
                $activeBuildable = $buildable;
                $activeBuyable = $buyable;
                $activeRecruitable = $recruitable;
            }
            $private[$playerId] = [
                'stash' => $stash,
                'hand' => $hand,
                'buildableDeedIds' => $buildable,
                'buyableGoodsIds' => $buyable,
                'recruitableDudeIds' => $recruitable,
            ];
        }

        $movableIds = array_map(
            static fn($dude) => $dude->Id,
            $this->getMovableDudesForPlayer($activeId)
        );
        $tradeDudeIds = array_map(
            static fn($dude) => $dude->Id,
            $this->getTradeFirstDudesForPlayer($activeId)
        );

        return [
            'passCount' => (int) $this->globals->get(Game::PASS_COUNT, 0),
            // WHY: Button visibility — deed in hand AND enough Stash for at least one.
            'canPlayDeed' => $activeBuildable !== [],
            // WHY: DT2e 4.2 — affordable goods in hand AND an eligible Dude to attach to.
            'canBuyGoods' => $activeBuyable !== [] && $attachableDudes !== [],
            // WHY: DT2e 4.1 — affordable (non-Gadget) Dude in the play hand.
            'canRecruitDude' => $activeRecruitable !== [],
            // WHY: DT2e 4.6 — Noon Move requires an unbooted controlled Dude.
            'canMoveDude' => $movableIds !== [],
            // WHY: DT2e 4.3 — two Dudes at a controlled location with a legal transfer.
            'canTradeGoods' => $tradeDudeIds !== [],
            'movableDudeIds' => $movableIds,
            'tradeDudeIds' => $tradeDudeIds,
            '_private' => $private,
        ];
    }

    /**
     * Same private hand / buildable list as High Noon while choosing a deed.
     */
    public function argHighNoonBuildDeed(): array
    {
        return $this->argHighNoon();
    }

    /**
     * Same as High Noon while choosing which goods to buy.
     */
    public function argHighNoonBuyGoodsSelectGoods(): array
    {
        return $this->argHighNoon();
    }

    /**
     * Same as High Noon while choosing which Dude to recruit.
     */
    public function argHighNoonRecruitDude(): array
    {
        return $this->argHighNoon();
    }

    /**
     * DT2e 4.3 — Dudes that can start a Trade Goods play.
     *
     * @return array{tradeDudeIds: list<int>}
     */
    public function argHighNoonTradeSelectFirstDude(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $tradeDudeIds = array_map(
            static fn($dude) => $dude->Id,
            $this->getTradeFirstDudesForPlayer($activeId)
        );

        return [
            'tradeDudeIds' => $tradeDudeIds,
        ];
    }

    /**
     * DT2e 4.3 — staged first Dude plus legal partners at the same location.
     *
     * @return array{
     *   dudeId: int,
     *   dude: array<string, mixed>|null,
     *   partnerDudeIds: list<int>
     * }
     */
    public function argHighNoonTradeSelectSecondDude(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $dudeId = (int) $this->globals->get(Game::TRADE_DUDE_A_ID, 0);
        $dude = null;
        $partnerIds = [];
        if ($dudeId > 0) {
            $card = $this->getCardObjectFromDb($dudeId);
            if ($card instanceof Dude && (int) $card->ControllerId === $activeId) {
                $dude = $card->getPropertyArray($this);
                $partnerIds = array_map(
                    static fn($partner) => $partner->Id,
                    $this->getTradePartnerDudes($card, $activeId)
                );
            }
        }

        return [
            'dudeId' => $dudeId,
            'dude' => $dude,
            'partnerDudeIds' => $partnerIds,
        ];
    }

    /**
     * DT2e 4.3 — both Dudes, movable goods per Dude, and receivers.
     *
     * @return array{
     *   dudeAId: int,
     *   dudeBId: int,
     *   dudeA: array<string, mixed>|null,
     *   dudeB: array<string, mixed>|null,
     *   movableGoods: list<array{goodsId: int, fromDudeId: int, toDudeId: int}>,
     *   movedGoodsIds: list<int>,
     *   canConfirm: bool
     * }
     */
    public function argHighNoonTradeMoveGoods(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $dudeAId = (int) $this->globals->get(Game::TRADE_DUDE_A_ID, 0);
        $dudeBId = (int) $this->globals->get(Game::TRADE_DUDE_B_ID, 0);
        $dudeA = null;
        $dudeB = null;
        $movable = [];

        $cardA = $dudeAId > 0 ? $this->getCardObjectFromDb($dudeAId) : null;
        $cardB = $dudeBId > 0 ? $this->getCardObjectFromDb($dudeBId) : null;
        if ($cardA instanceof Dude) {
            $dudeA = $cardA->getPropertyArray($this);
        }
        if ($cardB instanceof Dude) {
            $dudeB = $cardB->getPropertyArray($this);
        }

        if ($cardA instanceof Dude && $cardB instanceof Dude) {
            if ($this->canReceiveTradedGoods($cardB, $activeId)) {
                foreach ($this->getTradableGoodsOnDude($cardA->Id) as $goods) {
                    $movable[] = [
                        'goodsId' => $goods->Id,
                        'fromDudeId' => $cardA->Id,
                        'toDudeId' => $cardB->Id,
                    ];
                }
            }
            if ($this->canReceiveTradedGoods($cardA, $activeId)) {
                foreach ($this->getTradableGoodsOnDude($cardB->Id) as $goods) {
                    $movable[] = [
                        'goodsId' => $goods->Id,
                        'fromDudeId' => $cardB->Id,
                        'toDudeId' => $cardA->Id,
                    ];
                }
            }
        }

        $moved = $this->getTradeMovedThisPlay();

        return [
            'dudeAId' => $dudeAId,
            'dudeBId' => $dudeBId,
            'dudeA' => $dudeA,
            'dudeB' => $dudeB,
            'movableGoods' => $movable,
            'movedGoodsIds' => $moved,
            'canConfirm' => $moved !== [],
        ];
    }

    /**
     * DT2e 4.2 — staged goods plus Dudes that may attach it.
     *
     * @return array{
     *   goodsId: int,
     *   goods: array<string, mixed>|null,
     *   attachableDudeIds: list<int>
     * }
     */
    public function argHighNoonBuyGoodsSelectDude(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $goodsId = (int) $this->globals->get(Game::BUY_GOODS_CARD_ID, 0);
        $goods = null;
        $attachableIds = [];
        if ($goodsId > 0) {
            $card = $this->getCardObjectFromDb($goodsId);
            if ($card instanceof Goods) {
                $goods = $card->getPropertyArray($this);
                $attachableIds = array_map(
                    static fn($dude) => $dude->Id,
                    $this->getGoodsAttachableDudesForPlayer($activeId)
                );
            }
        }

        return [
            'goodsId' => $goodsId,
            'goods' => $goods,
            'attachableDudeIds' => $attachableIds,
        ];
    }

    /**
     * DT2e 4.6 — list unbooted Dudes the active player may move.
     *
     * @return array{movableDudeIds: list<int>}
     */
    public function argHighNoonMoveSelectDude(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $movableIds = array_map(
            static fn($dude) => $dude->Id,
            $this->getMovableDudesForPlayer($activeId)
        );

        return [
            'movableDudeIds' => $movableIds,
        ];
    }

    /**
     * DT2e 4.6 — staged Dude plus legal destinations (with willBoot flags).
     *
     * @return array{
     *   dudeId: int,
     *   dude: array<string, mixed>|null,
     *   destinations: list<array{location: string, willBoot: bool, deedId: int|null, label: string}>
     * }
     */
    public function argHighNoonMoveSelectDestination(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $dudeId = (int) $this->globals->get(Game::MOVE_DUDE_CARD_ID, 0);
        $dude = null;
        $destinations = [];
        if ($dudeId > 0) {
            $card = $this->getCardObjectFromDb($dudeId);
            if ($card instanceof Dude && (int) $card->ControllerId === $activeId) {
                $dude = $card->getPropertyArray($this);
                $destinations = $this->getNoonMoveDestinations($card, $activeId);
            }
        }

        return [
            'dudeId' => $dudeId,
            'dude' => $dude,
            'destinations' => $destinations,
        ];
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
