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
use Bga\Games\doomtown\cards\Spell;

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
        foreach ($this->getVisibleStarterDeckCatalog() as $deck) {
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
                'hand' => $this->getStartingChoiceHandForPlayer($playerId),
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
     * Public canPlayDeed / canBuyGoods / canLearnSpell / canRecruitDude require an
     * affordable legal card (and for goods/spells, an eligible Dude to attach to).
     *
     * @return array{
     *   passCount: int,
     *   canPlayDeed: bool,
     *   canBuyGoods: bool,
     *   canLearnSpell: bool,
     *   canRecruitDude: bool,
     *   canMoveDude: bool,
     *   canTradeGoods: bool,
     *   canCallOutDude: bool,
     *   movableDudeIds: list<int>,
     *   tradeLocations: list<array{location: string, label: string}>,
     *   callOutLeaderIds: list<int>,
     *   _private: array<int, array{
     *     stash: int,
     *     hand: list<array<string, mixed>>,
     *     buildableDeedIds: list<int>,
     *     buyableGoodsIds: list<int>,
     *     learnableSpellIds: list<int>,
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
        $activeLearnable = [];
        $activeInventable = [];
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
            $learnable = [];
            $inventable = [];
            $recruitable = [];
            foreach ($this->cards->getCardsInLocation($this->getPlayerHandName($playerId)) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if ($card instanceof Deed && $this->canBuildDeed($card, $playerId, $stash)) {
                    $buildable[] = $card->Id;
                }
                if ($card instanceof Goods && $this->canBuyGoods($card, $playerId, $stash)) {
                    $buyable[] = $card->Id;
                }
                if (
                    $card instanceof Spell
                    && $this->canLearnSpell($card, $playerId, $stash)
                    && $this->getAffordableSpellAttachableDudesForPlayer($playerId, $card, $stash) !== []
                ) {
                    $learnable[] = $card->Id;
                }
                if ($this->canInventGadget($card, $playerId, $stash)) {
                    $inventable[] = $card->Id;
                }
                if ($card instanceof Dude && $this->canRecruitDude($card, $playerId, $stash)) {
                    $recruitable[] = $card->Id;
                }
            }
            if ($playerId === $activeId) {
                $activeBuildable = $buildable;
                $activeBuyable = $buyable;
                $activeLearnable = $learnable;
                $activeInventable = $inventable;
                $activeRecruitable = $recruitable;
            }
            $private[$playerId] = [
                'stash' => $stash,
                'hand' => $hand,
                'buildableDeedIds' => $buildable,
                'buyableGoodsIds' => $buyable,
                'learnableSpellIds' => $learnable,
                'inventableGadgetIds' => $inventable,
                'recruitableDudeIds' => $recruitable,
            ];
        }

        $eligibleInventors = $this->getEligibleMadScientistsForPlayer($activeId, true);

        $movableIds = array_map(
            static fn($dude) => $dude->Id,
            $this->getMovableDudesForPlayer($activeId)
        );
        $tradeLocations = $this->getTradeLocationsForPlayer($activeId);
        $callOutLeaderIds = array_map(
            static fn($dude) => $dude->Id,
            $this->getCallOutLeadersForPlayer($activeId)
        );
        $canActin = $this->getAvailableNoonActionsForPlayer($activeId) !== [];

        return [
            'passCount' => (int) $this->globals->get(Game::PASS_COUNT, 0),
            // WHY: Button visibility — deed in hand AND enough Stash for at least one.
            'canPlayDeed' => $activeBuildable !== [],
            // WHY: DT2e 4.2 — affordable goods in hand AND an eligible Dude to attach to.
            'canBuyGoods' => $activeBuyable !== [] && $attachableDudes !== [],
            // WHY: DT2e 4.4 — affordable Hex/Miracle/Spirit with a matching unbooted caster.
            'canLearnSpell' => $activeLearnable !== [],
            // WHY: DT2e p. 29 — affordable Gadget in hand AND an unbooted Mad Scientist at a controlled location.
            'canInventGadget' => $activeInventable !== [] && $eligibleInventors !== [],
            // WHY: DT2e 4.1 — affordable (non-Gadget) Dude in the play hand.
            'canRecruitDude' => $activeRecruitable !== [],
            // WHY: DT2e 4.6 — Noon Move requires an unbooted controlled Dude.
            'canMoveDude' => $movableIds !== [],
            // WHY: DT2e 4.3 — two+ Dudes at a controlled location with a legal transfer.
            'canTradeGoods' => $tradeLocations !== [],
            // WHY: DT2e 4.9 — unbooted Dude with a legal mark at the same location.
            'canCallOutDude' => $callOutLeaderIds !== [],
            // WHY: Actin' = DT2e 4.7 in-play Noon abilities + 4.8 affordable hand Actions.
            'canActin' => $canActin,
            'movableDudeIds' => $movableIds,
            'tradeLocations' => $tradeLocations,
            'callOutLeaderIds' => $callOutLeaderIds,
            '_private' => $private,
        ];
    }

    /**
     * Actin' choose-action list (7s highDramaInPlayActionChooseAction).
     *
     * @return array{_private: array{active: array{actions: list<array{id: string, sourceId: int, name: string, shortName: string, available: bool}>}}}
     */
    public function argHighNoonActinChooseAction(): array
    {
        $activeId = (int) $this->getActivePlayerId();

        return [
            '_private' => [
                'active' => [
                    'actions' => $this->getAvailableNoonActionPropertiesForPlayer($activeId),
                ],
            ],
        ];
    }

    /**
     * @return array{leaderIds: list<int>, cost: int, cardId: int}
     */
    public function argHighNoonInHandActionChooseLeader(): array
    {
        $playerId = (int) $this->getActivePlayerId();
        $actionId = (string) $this->globals->get(Game::CHOSEN_ACTION, '');
        $action = $this->findAvailableNoonActionById($playerId, $actionId);
        $leaders = [];
        $cost = 0;
        $cardId = (int) $this->globals->get(Game::JOB_CARD_ID, 0);
        if ($action instanceof \Bga\Games\doomtown\cards\actions\HandAction) {
            $leaders = array_map(
                static fn($dude) => $dude->Id,
                $action->getLeadersForAction($playerId, $this)
            );
            $owner = $action->getOwningCard($this);
            $cost = $owner !== null ? (int) ($owner->Cost ?? 0) : 0;
            $cardId = $owner !== null ? $owner->Id : $cardId;
        }

        return [
            'leaderIds' => $leaders,
            'cost' => $cost,
            'cardId' => $cardId,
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
     * Same private hand / learnable list as High Noon while choosing a spell.
     */
    public function argHighNoonLearnSpellSelectSpell(): array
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
     * DT2e 4.3 — controlled locations that can start a Trade Goods play.
     *
     * @return array{tradeLocations: list<array{location: string, label: string}>}
     */
    public function argHighNoonTradeSelectLocation(): array
    {
        $activeId = (int) $this->getActivePlayerId();

        return [
            'tradeLocations' => $this->getTradeLocationsForPlayer($activeId),
        ];
    }

    /**
     * DT2e 4.3 — locked location, participating Dudes, and every legal goods transfer.
     *
     * @return array{
     *   location: string,
     *   dudeIds: list<int>,
     *   movesThisPlay: int,
     *   movableGoods: list<array{goodsId: int, fromDudeId: int, toDudeId: int}>
     * }
     */
    public function argHighNoonTradeMoveGoods(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $location = (string) $this->globals->get(Game::TRADE_LOCATION, '');
        $dudeIds = [];
        $movable = [];

        if ($location !== '') {
            foreach ($this->getPlayerDudesAtLocation($location, $activeId) as $dude) {
                $dudeIds[] = $dude->Id;
            }
            $movable = $this->getMovableTradeTransfersAtLocation($location, $activeId);
        }

        return [
            'location' => $location,
            'dudeIds' => $dudeIds,
            'movesThisPlay' => (int) $this->globals->get(Game::TRADE_MOVES_THIS_PLAY, 0),
            'movableGoods' => $movable,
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
     * DT2e 4.4 — staged spell plus matching spellcaster Dudes that may attach it.
     *
     * @return array{
     *   spellId: int,
     *   spell: array<string, mixed>|null,
     *   attachableDudeIds: list<int>
     * }
     */
    public function argHighNoonLearnSpellSelectDude(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $spellId = (int) $this->globals->get(Game::LEARN_SPELL_CARD_ID, 0);
        $spell = null;
        $attachableIds = [];
        if ($spellId > 0) {
            $card = $this->getCardObjectFromDb($spellId);
            if ($card instanceof Spell) {
                $spell = $card->getPropertyArray($this);
                $stash = (int) $this->getUniqueValueFromDB(
                    "SELECT player_stash FROM player WHERE player_id = {$activeId}"
                );
                $attachableIds = array_map(
                    static fn($dude) => $dude->Id,
                    $this->getAffordableSpellAttachableDudesForPlayer($activeId, $card, $stash)
                );
            }
        }

        return [
            'spellId' => $spellId,
            'spell' => $spell,
            'attachableDudeIds' => $attachableIds,
        ];
    }

    /**
     * DT2e p. 29 — choose an affordable Gadget from hand to invent.
     *
     * @return array<string, mixed>
     */
    public function argHighNoonInventGadgetSelectGadget(): array
    {
        return $this->argHighNoon();
    }

    /**
     * DT2e p. 29 — choose an unbooted Mad Scientist at a controlled location to invent the staged Gadget.
     *
     * @return array{
     *   gadgetId: int,
     *   gadget: array<string, mixed>|null,
     *   difficulty: int,
     *   inventorDudeIds: list<int>
     * }
     */
    public function argHighNoonInventGadgetSelectInventor(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $gadgetId = (int) $this->globals->get(Game::INVENT_GADGET_CARD_ID, 0);
        $gadget = null;
        $difficulty = 0;
        if ($gadgetId > 0) {
            $card = $this->getCardObjectFromDb($gadgetId);
            if ($card !== null && $card->hasKeyword('Gadget')) {
                $gadget = $card->getPropertyArray($this);
                $difficulty = (int) ($card->getKeywordRating('Gadget') ?? 0);
            }
        }
        $inventorIds = array_map(
            static fn($dude) => $dude->Id,
            $this->getEligibleMadScientistsForPlayer($activeId, true)
        );

        return [
            'gadgetId' => $gadgetId,
            'gadget' => $gadget,
            'difficulty' => $difficulty,
            'inventorDudeIds' => $inventorIds,
        ];
    }

    /**
     * DT2e p. 29 — choose Joker pull value (1–13) during Gadget invention.
     *
     * @return array{
     *   pullCardId: int,
     *   gadgetId: int,
     *   inventorDudeId: int,
     *   difficulty: int
     * }
     */
    public function argHighNoonInventGadgetJoker(): array
    {
        $gadgetId = (int) $this->globals->get(Game::INVENT_GADGET_CARD_ID, 0);
        $difficulty = 0;
        if ($gadgetId > 0) {
            $card = $this->getCardObjectFromDb($gadgetId);
            if ($card !== null) {
                $difficulty = (int) ($card->getKeywordRating('Gadget') ?? 0);
            }
        }

        return [
            'pullCardId' => (int) $this->globals->get(Game::PULL_CARD_ID, 0),
            'gadgetId' => $gadgetId,
            'inventorDudeId' => (int) $this->globals->get(Game::INVENT_GADGET_INVENTOR_ID, 0),
            'difficulty' => $difficulty,
        ];
    }

    /**
     * DT2e p. 29 — choose left or right street end for a newly invented in-town Gadget Deed.
     *
     * @return array{
     *   gadgetId: int,
     *   deed: array<string, mixed>|null
     * }
     */
    public function argHighNoonInventGadgetPlaceDeed(): array
    {
        $gadgetId = (int) $this->globals->get(Game::INVENT_GADGET_CARD_ID, 0);
        $deed = null;
        if ($gadgetId > 0) {
            $card = $this->getCardObjectFromDb($gadgetId);
            if ($card instanceof Deed) {
                $deed = $card->getPropertyArray($this);
            }
        }

        return [
            'gadgetId' => $gadgetId,
            'deed' => $deed,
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
     * DT2e 4.9 — Dudes that can issue a Noon callout.
     *
     * @return array{callOutLeaderIds: list<int>}
     */
    public function argHighNoonCallOutSelectLeader(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $ids = array_map(
            static fn($dude) => $dude->Id,
            $this->getCallOutLeadersForPlayer($activeId)
        );

        return [
            'callOutLeaderIds' => $ids,
        ];
    }

    /**
     * DT2e 4.9 — staged leader plus legal marks at the same location.
     *
     * @return array{
     *   leaderId: int,
     *   leader: array<string, mixed>|null,
     *   markIds: list<int>
     * }
     */
    public function argHighNoonCallOutSelectMark(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $leaderId = (int) $this->globals->get(Game::CALL_OUT_LEADER_ID, 0);
        $leader = null;
        $markIds = [];
        if ($leaderId > 0) {
            $card = $this->getCardObjectFromDb($leaderId);
            if ($card instanceof Dude && (int) $card->ControllerId === $activeId) {
                $leader = $card->getPropertyArray($this);
                $markIds = array_map(
                    static fn($mark) => $mark->Id,
                    $this->getCallOutMarksForLeader($card)
                );
            }
        }

        return [
            'leaderId' => $leaderId,
            'leader' => $leader,
            'markIds' => $markIds,
        ];
    }

    /**
     * DT2e 4.9 — mark respond UI (Accept / Refuse when unbooted).
     *
     * @return array{
     *   leaderId: int,
     *   markId: int,
     *   leader: array<string, mixed>|null,
     *   mark: array<string, mixed>|null,
     *   canRefuse: bool,
     *   shootout: array<string, mixed>
     * }
     */
    public function argHighNoonCallOutRespond(): array
    {
        $leaderId = (int) $this->globals->get(Game::CALL_OUT_LEADER_ID, 0);
        $markId = (int) $this->globals->get(Game::CALL_OUT_MARK_ID, 0);
        $leader = null;
        $mark = null;
        $canRefuse = false;
        if ($leaderId > 0) {
            $card = $this->getCardObjectFromDb($leaderId);
            if ($card instanceof Dude) {
                $leader = $card->getPropertyArray($this);
            }
        }
        if ($markId > 0) {
            $card = $this->getCardObjectFromDb($markId);
            if ($card instanceof Dude) {
                $mark = $card->getPropertyArray($this);
                $canRefuse = !$card->Booted;
            }
        }

        return [
            'leaderId' => $leaderId,
            'markId' => $markId,
            'leader' => $leader,
            'mark' => $mark,
            'canRefuse' => $canRefuse,
            'shootout' => $this->getShootoutClientState(),
        ];
    }

    /**
     * Form posse args: current posse + joinable Dudes.
     *
     * @return array{
     *   side: string,
     *   shootout: array<string, mixed>,
     *   joinable: list<array{dudeId: int, needsBoot: bool, willMove: bool}>
     * }
     */
    public function argShootoutFormPosse(): array
    {
        $activeId = (int) $this->getActivePlayerId();
        $side = (string) $this->globals->get(Game::SHOOTOUT_FORMING_SIDE, '');
        $posseKey = $side === 'mark' ? Game::SHOOTOUT_MARK_POSSE : Game::SHOOTOUT_LEADER_POSSE;
        $lockedId = (int) $this->globals->get(
            $side === 'mark' ? Game::SHOOTOUT_MARK_DUDE_ID : Game::SHOOTOUT_LEADER_DUDE_ID,
            0
        );
        $removableDudeIds = array_values(array_filter(
            $this->getPosseIds($posseKey),
            static fn(int $id): bool => $id !== $lockedId
        ));

        return [
            'side' => $side,
            'shootout' => $this->getShootoutClientState(),
            'joinable' => $this->getJoinablePosseOptions($activeId),
            'removableDudeIds' => $removableDudeIds,
        ];
    }

    /**
     * @return array{
     *   shootout: array<string, mixed>,
     *   passCount: int,
     *   actions: list<array{id: string, sourceId: int, name: string, shortName: string, available: bool}>
     * }
     */
    public function argShootoutPlays(): array
    {
        $activeId = (int) $this->getActivePlayerId();

        return [
            'shootout' => $this->getShootoutClientState(),
            'passCount' => (int) $this->globals->get(Game::SHOOTOUT_PASS_COUNT, 0),
            'actions' => $this->getAvailableShootoutActionPropertiesForPlayer($activeId),
        ];
    }

    /**
     * @return array{
     *   shootout: array<string, mixed>,
     *   side: string,
     *   posseDudeIds: list<int>,
     *   shooterId: int
     * }
     */
    public function argShootoutChooseShooter(): array
    {
        $side = (string) $this->globals->get(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, '');
        $posseKey = $side === 'mark' ? Game::SHOOTOUT_MARK_POSSE : Game::SHOOTOUT_LEADER_POSSE;
        $shooterKey = $side === 'mark'
            ? Game::SHOOTOUT_MARK_SHOOTER_ID
            : Game::SHOOTOUT_LEADER_SHOOTER_ID;

        return [
            'shootout' => $this->getShootoutClientState(),
            'side' => $side,
            'posseDudeIds' => $this->getPosseIds($posseKey),
            'shooterId' => (int) $this->globals->get($shooterKey, 0),
        ];
    }

    /**
     * @return array{
     *   _private: array<int, array{
     *     gamblingHand: list<array<string, mixed>>,
     *     studBonus: int,
     *     drawBonus: int,
     *     drawBonusUsed: bool,
     *     side: string
     *   }>,
     *   shootout: array<string, mixed>
     * }
     */
    public function argShootoutPrepareHand(): array
    {
        $private = [];
        $used = [];
        $usedRaw = $this->globals->get(Game::SHOOTOUT_DRAW_BONUS_USED, '[]');
        if (is_string($usedRaw)) {
            $decoded = json_decode($usedRaw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $id) {
                    $used[] = (int) $id;
                }
            }
        }

        foreach (['leader', 'mark'] as $side) {
            $playerId = $side === 'leader'
                ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)
                : (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
            if ($playerId <= 0) {
                continue;
            }
            $private[$playerId] = [
                'gamblingHand' => $this->getCardPropertiesInGamblingHand($playerId),
                'studBonus' => $side === 'leader'
                    ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_STUD_BONUS, 0)
                    : (int) $this->globals->get(Game::SHOOTOUT_MARK_STUD_BONUS, 0),
                'drawBonus' => $side === 'leader'
                    ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_DRAW_BONUS, 0)
                    : (int) $this->globals->get(Game::SHOOTOUT_MARK_DRAW_BONUS, 0),
                'drawBonusUsed' => in_array($playerId, $used, true),
                'side' => $side,
            ];
        }

        return [
            '_private' => $private,
            'shootout' => $this->getShootoutClientState(),
        ];
    }

    /**
     * @return array{
     *   shootout: array<string, mixed>,
     *   passCount: int,
     *   actions: list<array{id: string, sourceId: int, name: string, shortName: string, available: bool}>
     * }
     */
    public function argShootoutResolution(): array
    {
        $activeId = (int) $this->getActivePlayerId();

        return [
            'shootout' => $this->getShootoutClientState(),
            'passCount' => (int) $this->globals->get(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0),
            'actions' => $this->getAvailableResolutionActionPropertiesForPlayer($activeId),
        ];
    }

    /**
     * @return array{
     *   passCount: int,
     *   cheatinPlayers: list<int>,
     *   actions: list<array{id: string, sourceId: int, name: string, shortName: string, available: bool}>
     * }
     */
    public function argGamblinCheatinResolution(): array
    {
        $activeId = (int) $this->getActivePlayerId();

        return [
            'passCount' => (int) $this->globals->get(Game::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, 0),
            'cheatinPlayers' => $this->getJsonIntList(Game::GAMBLIN_CHEATIN_PLAYERS),
            'actions' => $this->getAvailableGamblinCheatinResolutionActionPropertiesForPlayer($activeId),
        ];
    }

    /**
     * @return array{
     *   shootout: array<string, mixed>,
     *   side: string,
     *   casualties_remaining: int,
     *   casualtyModes: array<int, list<string>>,
     *   posseDudeIds: list<int>,
     *   sidekickIds: list<int>
     * }
     */
    public function argShootoutCasualties(): array
    {
        $side = (string) $this->globals->get(Game::SHOOTOUT_ACTIVE_SIDE, '');
        $posse = $this->getPosseIds(
            $side === 'mark' ? Game::SHOOTOUT_MARK_POSSE : Game::SHOOTOUT_LEADER_POSSE
        );
        $sidekickIds = [];
        if (empty($this->getPinnedDownPosseDudeIds($side))) {
            foreach ($posse as $dudeId) {
                foreach ($this->getGoodsAttachedToDude($dudeId) as $goods) {
                    if ($goods->hasKeyword('Sidekick')) {
                        $sidekickIds[] = $goods->Id;
                    }
                }
            }
        }

        return [
            'shootout' => $this->getShootoutClientState(),
            'side' => $side,
            'casualties_remaining' => (int) $this->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0),
            // WHY: server-side rule "suffer all you can" — client disables illegal buttons.
            'casualtyModes' => $this->getCasualtyAllowedModes(
                $side,
                (int) $this->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0)
            ),
            'posseDudeIds' => $posse,
            'sidekickIds' => $sidekickIds,
        ];
    }

    /**
     * @return array{
     *   shootout: array<string, mixed>,
     *   side: string,
     *   posseDudeIds: list<int>
     * }
     */
    public function argShootoutFleeOrFight(): array
    {
        $side = (string) $this->globals->get(Game::SHOOTOUT_ACTIVE_SIDE, '');
        $posse = $this->getPosseIds(
            $side === 'mark' ? Game::SHOOTOUT_MARK_POSSE : Game::SHOOTOUT_LEADER_POSSE
        );

        return [
            'shootout' => $this->getShootoutClientState(),
            'side' => $side,
            'posseDudeIds' => $posse,
        ];
    }

    /**
     * Private args for playerReaction / playerPayForReaction states.
     * WHY 7s shape `_private.active.args`: Game::alwaysMergePrivate flattens
     * `active` onto the client args, so JS reads `buttons` / `descriptionmyturn`
     * (and `args.args` on enter).
     *
     * @return array{_private: array{active: array{args: array<string, mixed>}}}
     */
    public function argsForStatePrivate(): array
    {
        $this->world->buildWorld();

        $sourceId = (int) $this->globals->get(Game::TRANSITION_SOURCE_ID, 0);
        $internalId = (string) $this->globals->get(Game::TRANSITION_INTERNAL_ID, '');
        $state = (int) ($this->gamestate->getCurrentMainStateId() ?? 0);
        $stateName = 'playerReaction';

        $args = [];
        if ($sourceId > 0 && $internalId !== '') {
            $card = $this->world->getCardById($sourceId);
            if ($card !== null) {
                $args = $card->argsFromCard($this, $state, $stateName, $internalId);
            }
        }

        return [
            '_private' => [
                'active' => [
                    'args' => $args,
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
