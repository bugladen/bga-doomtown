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
 * NightfallTrait.php
 *
 * DT2e §6 Nightfall: optional hand discard, refill to max hand size, unboot,
 * end until-end-of-turn effects, refresh abilities (Dealer order).
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\GameFramework\SystemException;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Outfit;

trait NightfallTrait
{
    /**
     * NIGHTFALL_BEGIN — set Phase, queue EventNightfallBegin.
     */
    public function stNightfallBegin(): void
    {
        $this->globals->set(Game::PHASE, Game::PHASE_NIGHTFALL);
        $this->globals->set(Game::NIGHTFALL_PLAYER, 0);

        $this->notifyAllPlayers(
            'phaseChange',
            clienttranslate('IT IS ${phase}'),
            [
                'i18n' => ['phase'],
                'phase' => clienttranslate('Nightfall'),
            ]
        );

        $this->world->queueEvent(EventFactory::createNightfallBeginEvent());
        $this->gamestate->nextState('');
    }

    /**
     * NIGHTFALL_PLAYER — Dealer-order loop; open discard or skip to refill.
     */
    public function stNightfallPlayer(): void
    {
        $order = $this->getPlayersInDealerOrder();
        $resumeId = (int) $this->globals->get(Game::NIGHTFALL_PLAYER, 0);
        $nextId = 0;
        $started = $resumeId === 0;

        foreach ($order as $playerId) {
            $playerId = (int) $playerId;
            if (!$started) {
                if ($playerId !== $resumeId) {
                    continue;
                }
                // Resume id already finished refresh — advance past them.
                $started = true;
                continue;
            }
            $nextId = $playerId;
            break;
        }

        if ($nextId <= 0) {
            $this->globals->set(Game::NIGHTFALL_PLAYER, 0);
            $this->gamestate->nextState('done');
            return;
        }

        $this->globals->set(Game::NIGHTFALL_PLAYER, $nextId);
        $this->gamestate->changeActivePlayer($nextId);
        // WHY: Nightfall per-player segment (discard / refill) is a major turn — 7s-style bank.
        $this->giveExtraTime($nextId);

        $handCount = (int) $this->cards->countCardsInLocation($this->getPlayerHandName($nextId));
        $allowance = $this->getNightfallDiscardAllowance($nextId);
        if ($allowance > 0 && $handCount > 0) {
            $this->gamestate->nextState('discard');
            return;
        }

        $this->gamestate->nextState('refill');
    }

    /**
     * NIGHTFALL_REFILL — draw up to max hand size, or open discard-down when over.
     */
    public function stNightfallRefill(): void
    {
        $playerId = (int) $this->globals->get(Game::NIGHTFALL_PLAYER, 0);
        if ($playerId <= 0) {
            $playerId = (int) $this->getActivePlayerId();
        }

        $handLocation = $this->getPlayerHandName($playerId);
        $handCount = (int) $this->cards->countCardsInLocation($handLocation);
        $maxSize = $this->getMaximumHandSize($playerId);

        if ($handCount > $maxSize) {
            $this->gamestate->changeActivePlayer($playerId);
            $this->gamestate->nextState('discardDown');
            return;
        }

        $drawn = [];
        while ($handCount < $maxSize) {
            $deckLocation = $this->getPlayerDeckName($playerId);
            $discardLocation = $this->getPlayerDiscardName($playerId);
            if (
                $this->cards->countCardsInLocation($deckLocation) === 0
                && $this->cards->countCardsInLocation($discardLocation) === 0
            ) {
                break;
            }
            try {
                $card = $this->playerDrawCard($playerId);
            } catch (SystemException $e) {
                break;
            }
            $drawn[] = $card;
            $handCount++;
        }

        $players = $this->loadPlayersBasicInfos();
        if ($drawn !== []) {
            $handProps = [];
            foreach ($drawn as $card) {
                $props = $card->getHandPropertyArray($this, $playerId);
                $handProps[] = $props;
                $this->notifyPlayer(
                    $playerId,
                    'drawCard',
                    '',
                    [
                        'card' => $props,
                    ]
                );
            }

            $this->notifyAllPlayers(
                'nightfallHandRefill',
                clienttranslate('${player_name} draws ${count} card(s) to refill their hand'),
                [
                    'player_id' => $playerId,
                    'player_name' => $players[$playerId]['player_name'],
                    'count' => count($drawn),
                    'hand_size' => $handCount,
                    'max_hand_size' => $maxSize,
                ]
            );
            $this->notifyPlayerDeckCount($playerId);
            unset($handProps);
        } else {
            $this->notifyAllPlayers(
                'nightfallHandRefill',
                clienttranslate('${player_name} is already at hand size (${hand_size})'),
                [
                    'player_id' => $playerId,
                    'player_name' => $players[$playerId]['player_name'],
                    'count' => 0,
                    'hand_size' => $handCount,
                    'max_hand_size' => $maxSize,
                ]
            );
        }

        $this->world->queueEvent(EventFactory::createNightfallHandRefilledEvent($playerId));
        $this->gamestate->nextState('refillEvents');
    }

    /**
     * NIGHTFALL_UNBOOT — unboot every booted card this player controls in play.
     */
    public function stNightfallUnboot(): void
    {
        $playerId = (int) $this->globals->get(Game::NIGHTFALL_PLAYER, 0);
        if ($playerId <= 0) {
            $playerId = (int) $this->getActivePlayerId();
        }

        foreach ($this->getNightfallUnbootCardsForPlayer($playerId) as $card) {
            if (!$card->Booted) {
                continue;
            }
            $this->world->queueEvent(EventFactory::createCardUnbootedEvent($playerId, $card->Id));
        }

        $this->gamestate->nextState('');
    }

    /**
     * NIGHTFALL_REFRESH — end until-EOT effects / refresh abilities for this player.
     */
    public function stNightfallRefresh(): void
    {
        $playerId = (int) $this->globals->get(Game::NIGHTFALL_PLAYER, 0);
        if ($playerId <= 0) {
            $playerId = (int) $this->getActivePlayerId();
        }

        $this->world->queueEvent(EventFactory::createNightfallRefreshEvent($playerId));
        $this->gamestate->nextState('');
    }

    /**
     * NIGHTFALL_END — clear turn-scoped globals, queue EventNightfallEnd → NEW_DAY.
     */
    public function stNightfallEnd(): void
    {
        // WHY: DT2e 4.3 trade limit is per turn; Nightfall ends the day.
        $this->globals->set(Game::TRADED_GOODS_THIS_TURN, '[]');
        $this->globals->set(Game::NIGHTFALL_PLAYER, 0);

        $this->world->queueEvent(EventFactory::createNightfallEndEvent());
        $this->gamestate->nextState('');
    }

    /**
     * Active player may discard 0..allowance cards from their play hand.
     *
     * @param string $card_ids Comma-separated instance ids (empty = discard none)
     */
    public function actNightfallDiscard(string $card_ids = ''): void
    {
        $this->checkAction('actNightfallDiscard');

        $playerId = (int) $this->getCurrentPlayerId();
        $selectedIds = $this->parseNightfallCardIdList($card_ids);
        $allowance = $this->getNightfallDiscardAllowance($playerId);
        if (count($selectedIds) > $allowance) {
            throw new UserException(sprintf(
                clienttranslate('You may discard at most %d card(s) at Nightfall'),
                $allowance
            ));
        }

        $this->discardPlayHandCards($playerId, $selectedIds);
        $this->gamestate->nextState('discardEvents');
    }

    /**
     * Active player must discard exactly enough cards to reach maximum hand size.
     *
     * @param string $card_ids Comma-separated instance ids
     */
    public function actNightfallDiscardDown(string $card_ids = ''): void
    {
        $this->checkAction('actNightfallDiscardDown');

        $playerId = (int) $this->getCurrentPlayerId();
        $selectedIds = $this->parseNightfallCardIdList($card_ids);
        $handCount = (int) $this->cards->countCardsInLocation($this->getPlayerHandName($playerId));
        $maxSize = $this->getMaximumHandSize($playerId);
        $needed = max(0, $handCount - $maxSize);

        if (count($selectedIds) !== $needed) {
            throw new UserException(sprintf(
                clienttranslate('You must discard exactly %d card(s) to reach your hand size'),
                $needed
            ));
        }

        $this->discardPlayHandCards($playerId, $selectedIds);
        $this->gamestate->nextState('discardEvents');
    }

    /**
     * Optional Nightfall discard UI: private hand + allowance.
     *
     * @return array{
     *   playerId: int,
     *   allowance: int,
     *   maxHandSize: int,
     *   handCount: int,
     *   _private: array<int, array{hand: list<array<string, mixed>>}>
     * }
     */
    public function argNightfallDiscard(): array
    {
        $playerId = (int) $this->getActivePlayerId();
        $handCount = (int) $this->cards->countCardsInLocation($this->getPlayerHandName($playerId));

        return [
            'playerId' => $playerId,
            'allowance' => $this->getNightfallDiscardAllowance($playerId),
            'maxHandSize' => $this->getMaximumHandSize($playerId),
            'handCount' => $handCount,
            '_private' => [
                $playerId => [
                    'hand' => $this->getCardPropertiesInPlayerHand($playerId),
                ],
            ],
        ];
    }

    /**
     * Mandatory discard-down UI when hand exceeds maximum size.
     *
     * @return array{
     *   playerId: int,
     *   mustDiscard: int,
     *   maxHandSize: int,
     *   handCount: int,
     *   _private: array<int, array{hand: list<array<string, mixed>>}>
     * }
     */
    public function argNightfallDiscardDown(): array
    {
        $playerId = (int) $this->getActivePlayerId();
        $handCount = (int) $this->cards->countCardsInLocation($this->getPlayerHandName($playerId));
        $maxSize = $this->getMaximumHandSize($playerId);

        return [
            'playerId' => $playerId,
            'mustDiscard' => max(0, $handCount - $maxSize),
            'maxHandSize' => $maxSize,
            'handCount' => $handCount,
            '_private' => [
                $playerId => [
                    'hand' => $this->getCardPropertiesInPlayerHand($playerId),
                ],
            ],
        ];
    }

    /**
     * DT2e: maximum play-hand size (usually 5). Card effects may raise/lower later.
     */
    public function getMaximumHandSize(int $playerId): int
    {
        unset($playerId);

        return 5;
    }

    /**
     * DT2e §6: may discard one card; card effects may change the allowance.
     *
     * WHY recompute from the board: control flips and leave-play must change
     * the next Nightfall without a cached allowance. Scan deeds, dudes, and
     * home outfits — Killer Bunnies is a deed, but 108 / Alexander print the
     * same Nightfall discard shape.
     */
    public function getNightfallDiscardAllowance(int $playerId): int
    {
        $allowance = 1;

        foreach ($this->getAllInPlayDeeds() as $deed) {
            $allowance += $deed->getNightfallDiscardAllowanceBonus($this, $playerId);
        }
        foreach ($this->getAllInPlayDudes() as $dude) {
            $allowance += $dude->getNightfallDiscardAllowanceBonus($this, $playerId);
        }
        foreach (array_keys($this->loadPlayersBasicInfos()) as $ownerId) {
            $home = $this->getPlayerHomeName((int) $ownerId);
            foreach ($this->cards->getCardsInLocation($home) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if ($card instanceof Outfit) {
                    $allowance += $card->getNightfallDiscardAllowanceBonus($this, $playerId);
                }
            }
        }

        return max(0, $allowance);
    }

    /**
     * Booted cards this player controls that unboot at Nightfall
     * (dudes, deeds, outfit, and attachments on their dudes).
     *
     * @return list<Card>
     */
    protected function getNightfallUnbootCardsForPlayer(int $playerId): array
    {
        $cards = [];

        foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
            $cards[] = $dude;
            $attachLocation = $this->getDudeAttachmentLocationName($dude->Id);
            foreach ($this->cards->getCardsInLocation($attachLocation) as $row) {
                $cards[] = $this->getCardObjectFromDb((int) $row['id']);
            }
        }

        foreach ($this->getInPlayDeedsForPlayer($playerId) as $deed) {
            if ($deed instanceof Deed) {
                $cards[] = $deed;
            }
        }

        $home = $this->getPlayerHomeName($playerId);
        foreach ($this->cards->getCardsInLocation($home) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Outfit && (int) $card->ControllerId === $playerId) {
                $cards[] = $card;
            }
        }

        return $cards;
    }

    /**
     * Move selected play-hand cards to the owner's discard pile and notify.
     *
     * @param list<int> $cardIds
     */
    protected function discardPlayHandCards(int $playerId, array $cardIds): void
    {
        if ($cardIds === []) {
            return;
        }

        $handLocation = $this->getPlayerHandName($playerId);
        $discardLocation = $this->getPlayerDiscardName($playerId);
        $players = $this->loadPlayersBasicInfos();

        foreach ($cardIds as $cardId) {
            $card = $this->getCardObjectFromDb($cardId);
            if ($card->Location !== $handLocation) {
                throw new UserException(clienttranslate('That card is not in your play hand'));
            }

            $this->moveCard($cardId, $discardLocation, $playerId, $card);

            $this->notifyAllPlayers(
                'cardDiscardedFromHand',
                clienttranslate('${player_name} discards ${card_inject_code}'),
                [
                    'player_id' => $playerId,
                    'player_name' => $players[$playerId]['player_name'],
                    'card_id' => $card->Id,
                    'card_inject_code' => $card->getInjectCode(),
                    'card' => $card->getPropertyArray($this),
                    'discard' => $this->getCardPropertiesInPlayerDiscard($playerId),
                ]
            );
        }
    }

    /**
     * @return list<int>
     */
    protected function parseNightfallCardIdList(string $cardIds): array
    {
        $cardIds = trim($cardIds);
        if ($cardIds === '') {
            return [];
        }

        $ids = [];
        foreach (preg_split('/\s*,\s*/', $cardIds) as $part) {
            if ($part === '' || !ctype_digit($part)) {
                throw new UserException(clienttranslate('Invalid card selection'));
            }
            $id = (int) $part;
            if (isset($ids[$id])) {
                throw new UserException(clienttranslate('Duplicate card in selection'));
            }
            $ids[$id] = $id;
        }

        return array_values($ids);
    }
}
