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
 * This'll Hurt in the Mornin' (_24240) — Cheatin' Resolution: Discard one or
 * two cards of your choice in an opponent's cheatin' hand. Replace them with
 * cards drawn from their owner's deck. If your hand is legal, then for each
 * card discarded, your opponent must either pay you 1 ghost rock or ace the card.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\actions\HandAction;
use Bga\Games\doomtown\cards\dt2\_24240;

class Action_24240 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Cheatin\' Resolution: discard cards from a cheatin\' hand');
        $this->RequiresLeaderSelected = false;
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

        $isShootout = $this->isShootoutContext($game);
        $cheatinPlayerId = $this->findEligibleCheatinOpponentId($playerId, $isShootout, $game);
        if ($cheatinPlayerId <= 0) {
            return false;
        }

        return self::cheatinHandCardIdsFor($cheatinPlayerId, $game) !== [];
    }

    /**
     * Pay cost, discard on announce, mark Cheatin' Resolution used against the
     * cheatin' opponent, and let the caster pick 1–2 cards from that hand.
     */
    public function beginResolution(Game $game, string $mode): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24240 || (int) $owner->OwnerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Location !== $game->getPlayerHandName($playerId)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $cost = $this->getTotalGhostRockCost($game);
        if ($cost > 0 && $game->getPlayerStash($playerId) < $cost) {
            throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
        }

        $isShootout = ($mode === 'shootout');
        $cheatinPlayerId = $this->findEligibleCheatinOpponentId($playerId, $isShootout, $game);
        if ($cheatinPlayerId <= 0) {
            throw new UserException(clienttranslate('No eligible cheatin\' opponent'));
        }
        if (self::cheatinHandCardIdsFor($cheatinPlayerId, $game) === []) {
            throw new UserException(clienttranslate('No cards in that cheatin\' hand'));
        }

        if ($cost > 0) {
            $game->removeGhostRockFromPlayerStash($playerId, $cost);
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();
        $game->notifyAllPlayers(
            'actionCardPlayed',
            clienttranslate('${player_name} plays ${card_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $owner->Id,
                'card_inject_code' => $owner->getInjectCode(),
                'card' => $owner->getPropertyArray($game),
                'cost' => $cost,
            ]
        );

        $game->world->addCardToWorld($owner);
        $worldAction = $owner->getActionById($this->Id);
        if ($worldAction !== null) {
            $worldAction->setUsed($game, true);
        } else {
            $this->setUsed($game, true);
        }
        $game->world->runEvents(true);

        $game->discardPlayedHandAction($owner, $playerId);
        // WHY: discard clears Used and queues actionUsed false; drain so hover matches.
        $game->world->runEvents(true);
        $game->markCheatinResolutionUsedAgainst($cheatinPlayerId);

        $game->globals->set(Game::CHEATIN_RESOLUTION_CONTEXT, json_encode([
            'mode' => $mode,
            'casterId' => $playerId,
            'cheatinPlayerId' => $cheatinPlayerId,
            'cardId' => $owner->Id,
            'actionId' => $this->Id,
            // WHY announce-time: replacement only mutates the opponent's hand.
            'casterHandLegal' => $this->isPlayerHandLegal($playerId, $isShootout, $game),
            'pendingCardIds' => [],
        ]));

        $game->gamestate->nextState('24240');
    }

    /**
     * Discard 1–2 chosen cards from the cheatin' hand and replace them.
     *
     * @param list<int> $cardIds
     */
    public static function resolveDiscard(Game $game, array $cardIds): void
    {
        $ctx = self::readContext($game);
        if ($ctx === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $casterId = $ctx['casterId'];
        if ((int) $game->getActivePlayerId() !== $casterId || (int) $game->getCurrentPlayerId() !== $casterId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $cardIds = array_values(array_unique(array_map('intval', $cardIds)));
        $count = count($cardIds);
        if ($count < 1 || $count > 2) {
            throw new UserException(clienttranslate('Choose one or two cards'));
        }

        $validIds = self::cheatinHandCardIdsFor($ctx['cheatinPlayerId'], $game);
        foreach ($cardIds as $cardId) {
            if (!in_array($cardId, $validIds, true)) {
                throw new UserException(clienttranslate('Choose cards from that cheatin\' hand'));
            }
        }

        // WHY two passes: effects resolve sentence by sentence, so every chosen card
        // is in the discard pile before a replacement draw can reshuffle that pile.
        $ownerIds = [];
        foreach ($cardIds as $cardId) {
            $card = $game->getCardObjectFromDb($cardId);
            if (!$card instanceof Card) {
                throw new UserException(clienttranslate('Choose cards from that cheatin\' hand'));
            }
            $ownerId = self::ownerOf($card, $ctx['cheatinPlayerId']);
            $game->moveCard($card->Id, $game->getPlayerDiscardName($ownerId), $ownerId, $card);
            $game->notifyCardsDiscarded($ownerId, [$game->getCardObjectFromDb($card->Id)]);
            $ownerIds[] = $ownerId;
        }

        $drawnIds = [];
        foreach ($ownerIds as $ownerId) {
            $drawn = $game->playerDrawCardTo($ownerId, $game->getPlayerGamblingHandName($ctx['cheatinPlayerId']));
            $drawnIds[] = (int) $drawn->Id;
        }

        $isShootout = ($ctx['mode'] === 'shootout');
        if (!$isShootout) {
            $game->syncGamblinHandLegality();
        }

        $game->world->buildWorld();
        $game->world->queueEvent(EventFactory::createDrawHandCardsReplacedEvent(
            $ctx['cheatinPlayerId'],
            $ctx['cardId'],
            !$isShootout,
            $cardIds,
            $drawnIds
        ));
        $game->world->runEvents(true);

        if ($ctx['casterHandLegal']) {
            $ctx['pendingCardIds'] = self::settleReshuffledCards($game, $ctx, $cardIds);
        }

        if ($ctx['pendingCardIds'] !== []) {
            self::writeContext($game, $ctx);
            $game->gamestate->changeActivePlayer($ctx['cheatinPlayerId']);
            $game->giveExtraTime($ctx['cheatinPlayerId']);
            $game->gamestate->nextState('24240_pay');
            return;
        }

        self::finishResolution($game, $ctx);
    }

    public static function resolvePay(Game $game): void
    {
        self::resolvePayOrAce($game, true);
    }

    public static function resolveAce(Game $game): void
    {
        self::resolvePayOrAce($game, false);
    }

    /**
     * @return array{mode: string, casterId: int, cheatinPlayerId: int, cardId: int, actionId: string, casterHandLegal: bool, pendingCardIds: list<int>}|null
     */
    public static function readContext(Game $game): ?array
    {
        $raw = (string) $game->globals->get(Game::CHEATIN_RESOLUTION_CONTEXT, '');
        if ($raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        $pending = [];
        if (isset($decoded['pendingCardIds']) && is_array($decoded['pendingCardIds'])) {
            $pending = array_values(array_map('intval', $decoded['pendingCardIds']));
        }

        return [
            'mode' => (string) ($decoded['mode'] ?? ''),
            'casterId' => (int) ($decoded['casterId'] ?? 0),
            'cheatinPlayerId' => (int) ($decoded['cheatinPlayerId'] ?? 0),
            'cardId' => (int) ($decoded['cardId'] ?? 0),
            'actionId' => (string) ($decoded['actionId'] ?? ''),
            'casterHandLegal' => !empty($decoded['casterHandLegal']),
            'pendingCardIds' => $pending,
        ];
    }

    /**
     * @return list<int>
     */
    public static function cheatinHandCardIdsFor(int $cheatinPlayerId, Game $game): array
    {
        $ids = [];
        foreach ($game->getCardPropertiesInGamblingHand($cheatinPlayerId) as $props) {
            $id = (int) ($props['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function cheatinHandCardsFor(int $cheatinPlayerId, Game $game): array
    {
        return $game->getCardPropertiesInGamblingHand($cheatinPlayerId);
    }

    private static function resolvePayOrAce(Game $game, bool $pay): void
    {
        $ctx = self::readContext($game);
        if ($ctx === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $opponentId = $ctx['cheatinPlayerId'];
        if ((int) $game->getActivePlayerId() !== $opponentId || (int) $game->getCurrentPlayerId() !== $opponentId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $pending = $ctx['pendingCardIds'];
        if ($pending === []) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $cardId = $pending[0];
        $card = $game->getCardObjectFromDb($cardId);
        if (!$card instanceof Card) {
            throw new UserException(clienttranslate('That card is not available'));
        }

        $canPay = $game->getPlayerStash($opponentId) >= 1;
        if ($pay) {
            if (!$canPay) {
                throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
            }
            self::transferPayment(
                $game,
                $opponentId,
                $ctx['casterId'],
                clienttranslate('${source_inject_code}: ${player_name} pays ${amount} Ghost Rock to ${player_name2} instead of acing ${card_inject_code}, which stays in the discard pile (Stash: ${stash})'),
                self::choiceLogArgs($game, $ctx, $card) + ['card' => $card->getPropertyArray($game)]
            );
        } else {
            if (!self::isStillDiscarded($game, $card, $opponentId)) {
                throw new UserException(clienttranslate('That card is no longer in the discard pile'));
            }
            $game->aceCardFromPlay(
                $card,
                $opponentId,
                $canPay
                    ? clienttranslate('${source_inject_code}: ${player_name} aces ${card_inject_code} from the discard pile to Boot Hill instead of paying 1 Ghost Rock to ${player_name2}')
                    : clienttranslate('${source_inject_code}: ${player_name} has no Ghost Rock to pay ${player_name2} and must ace ${card_inject_code} from the discard pile to Boot Hill'),
                self::choiceLogArgs($game, $ctx, $card)
            );
        }

        array_shift($pending);
        $ctx['pendingCardIds'] = self::settleReshuffledCards($game, $ctx, $pending);
        if ($ctx['pendingCardIds'] !== []) {
            self::writeContext($game, $ctx);
            $game->gamestate->nextState('stay');
            return;
        }

        self::finishResolution($game, $ctx);
    }

    /**
     * WHY on the stash / cardAced notifies: the generic lines hide which card was
     * paid for and why, and a separate message would log the same choice twice.
     * No 'card_id' here — on a stash notify the client flies Ghost Rock from it.
     *
     * @param array{casterId: int, cardId: int} $ctx
     * @return array<string, mixed>
     */
    private static function choiceLogArgs(Game $game, array $ctx, Card $card): array
    {
        $source = $game->getCardObjectFromDb($ctx['cardId']);

        return [
            'player_name2' => $game->getPlayerNameById($ctx['casterId']),
            'card_inject_code' => $card->getInjectCode(),
            'source_inject_code' => $source->getInjectCode(),
            'source' => $source->getPropertyArray($game),
        ];
    }

    /**
     * @param array<string, mixed> $extraArgs
     */
    private static function transferPayment(Game $game, int $opponentId, int $casterId, ?string $message = null, array $extraArgs = []): void
    {
        $game->removeGhostRockFromPlayerStash($opponentId, 1, $message, $extraArgs);
        $casterStash = $game->addGhostRockToStash($casterId, 1);
        $players = $game->loadPlayersBasicInfos();
        $game->notifyAllPlayers(
            'stash',
            clienttranslate('${player_name} receives 1 Ghost Rock from ${player_name2} (Stash: ${stash})'),
            [
                'player_id' => $casterId,
                'player_name' => $players[$casterId]['player_name'] ?? $game->getPlayerNameById($casterId),
                'player_name2' => $players[$opponentId]['player_name'] ?? $game->getPlayerNameById($opponentId),
                'stash' => $casterStash,
                'amount' => 1,
            ]
        );
    }

    private static function ownerOf(Card $card, int $fallbackId): int
    {
        return (int) $card->OwnerId > 0 ? (int) $card->OwnerId : $fallbackId;
    }

    private static function isStillDiscarded(Game $game, Card $card, int $fallbackId): bool
    {
        return $card->Location === $game->getPlayerDiscardName(self::ownerOf($card, $fallbackId));
    }

    /**
     * Settle leading pending cards that a replacement draw reshuffled out of discard.
     * WHY: Ruling 2026-12-30 — such a card cannot be aced (it may be back in the draw
     * hand), so the opponent must pay if able. With no choice left, resolve it here.
     *
     * @param array{casterId: int, cheatinPlayerId: int} $ctx
     * @param list<int> $pending
     * @return list<int> Remaining cards, starting with one that still offers a choice.
     */
    private static function settleReshuffledCards(Game $game, array $ctx, array $pending): array
    {
        $opponentId = $ctx['cheatinPlayerId'];
        while ($pending !== []) {
            $card = $game->getCardObjectFromDb($pending[0]);
            if (!$card instanceof Card || self::isStillDiscarded($game, $card, $opponentId)) {
                break;
            }
            array_shift($pending);

            $canPay = $game->getPlayerStash($opponentId) >= 1;
            $game->notifyAllPlayers(
                'message',
                $canPay
                    ? clienttranslate('${card_inject_code} was shuffled back into the deck and cannot be aced, so ${player_name} must pay')
                    : clienttranslate('${card_inject_code} was shuffled back into the deck and cannot be aced, and ${player_name} cannot pay'),
                [
                    'player_id' => $opponentId,
                    'player_name' => $game->getPlayerNameById($opponentId),
                    'card_id' => $card->Id,
                    'card_inject_code' => $card->getInjectCode(),
                ]
            );
            if ($canPay) {
                self::transferPayment($game, $opponentId, $ctx['casterId']);
            }
        }

        return $pending;
    }

    /**
     * @param array{mode: string, casterId: int, cheatinPlayerId: int, cardId: int, actionId: string, casterHandLegal: bool, pendingCardIds: list<int>} $ctx
     */
    private static function finishResolution(Game $game, array $ctx): void
    {
        $game->globals->set(Game::CHEATIN_RESOLUTION_CONTEXT, '');

        // WHY: Restore the caster so Resolution / Gamblin' turn order advances from
        // the player who played the Cheatin' Resolution, not the opponent who paid or aced.
        if ((int) $game->getActivePlayerId() !== $ctx['casterId']) {
            $game->gamestate->changeActivePlayer($ctx['casterId']);
        }

        if ($ctx['mode'] === 'shootout') {
            $game->advanceShootoutResolutionAfterPlay();
        } else {
            $game->advanceGamblinCheatinResolutionAfterPlay();
        }
    }

    /**
     * @param array{mode: string, casterId: int, cheatinPlayerId: int, cardId: int, actionId: string, casterHandLegal: bool, pendingCardIds: list<int>} $ctx
     */
    private static function writeContext(Game $game, array $ctx): void
    {
        $game->globals->set(Game::CHEATIN_RESOLUTION_CONTEXT, json_encode($ctx));
    }

    private function isShootoutContext(Game $game): bool
    {
        return (string) $game->globals->get(Game::SHOOTOUT_LOCATION, '') !== '';
    }

    private function findEligibleCheatinOpponentId(int $playerId, bool $isShootout, Game $game): int
    {
        if ($isShootout) {
            $opponentId = $game->getShootoutOpponentId($playerId);
            if ($opponentId <= 0 || $game->hasCheatinResolutionBeenUsedAgainst($opponentId)) {
                return 0;
            }
            $oppHand = $game->evaluateGamblingHand($opponentId);
            if ($oppHand === null || !$oppHand->isCheatin()) {
                return 0;
            }

            return $opponentId;
        }

        foreach ($this->getGamblinCheatinPlayers($game) as $cid) {
            if ($cid <= 0 || $cid === $playerId) {
                continue;
            }
            if ($game->hasCheatinResolutionBeenUsedAgainst($cid)) {
                continue;
            }
            $hand = $game->evaluateGamblingHand($cid, true);
            if ($hand === null || !$hand->isCheatin()) {
                continue;
            }
            if (self::cheatinHandCardIdsFor($cid, $game) !== []) {
                return $cid;
            }
        }

        return 0;
    }

    /**
     * @return list<int>
     */
    private function getGamblinCheatinPlayers(Game $game): array
    {
        $raw = (string) $game->globals->get(Game::GAMBLIN_CHEATIN_PLAYERS, '[]');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_map('intval', $decoded));
    }

    private function isPlayerHandLegal(int $playerId, bool $isShootout, Game $game): bool
    {
        if ($isShootout) {
            $myHand = $game->evaluateGamblingHand($playerId);

            return $myHand !== null && !$myHand->isCheatin();
        }

        $cheatinPlayers = $this->getGamblinCheatinPlayers($game);

        return !in_array($playerId, $cheatinPlayers, true);
    }
}
