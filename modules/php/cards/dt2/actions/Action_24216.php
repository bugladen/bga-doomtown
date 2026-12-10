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
 * Mugging — Noon Job: mark opposing dude; boot up to 2 attachments; on success
 * send mark home booted and optionally ace up to 2 booted attachments.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Spell;
use Bga\Games\doomtown\cards\actions\HandAction;
use Bga\Games\doomtown\cards\dt2\_24216;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventActionTriggered;

class Action_24216 extends HandAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Mugging');
        $this->RequiresLeaderSelected = true;
    }

    public function isJob(): bool
    {
        return true;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24216) {
            return false;
        }

        return $game->getOpposingDudesForPlayer($playerId) !== [];
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if (
            $event instanceof EventActionTriggered
            && $event->actionId === $this->Id
        ) {
            $transition = EventFactory::createTransitionEvent(
                $event->playerId,
                $event->cardId,
                '24216',
                $this->Id
            );
            $event->world->queueEvent($transition);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $playerId = (int) $game->getActivePlayerId();

        if ($state === States::HIGH_NOON_24216) {
            $args['markIds'] = array_map(
                static fn(Dude $dude) => $dude->Id,
                $game->getOpposingDudesForPlayer($playerId)
            );
        }

        if ($state === States::HIGH_NOON_24216_BOOT) {
            $markId = (int) $game->globals->get(Game::JOB_MARK_ID, 0);
            $args['markId'] = $markId;
            $args['attachmentIds'] = array_map(
                static fn(Card $card) => $card->Id,
                $game->getCardsAttachedToDude($markId)
            );
            $args['maxAttachments'] = 2;
        }

        if ($state === States::HIGH_NOON_24216_ACE) {
            $markId = (int) $game->globals->get(Game::JOB_MARK_ID, 0);
            $booted = [];
            foreach ($game->getCardsAttachedToDude($markId) as $card) {
                if ($card->Booted) {
                    $booted[] = $card->Id;
                }
            }
            $args['markId'] = $markId;
            $args['attachmentIds'] = $booted;
            $args['maxAttachments'] = 2;
        }

        return $args;
    }

    public function resolveSelectMark(Game $game, int $markId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $eligible = array_map(
            static fn(Dude $dude) => $dude->Id,
            $game->getOpposingDudesForPlayer($playerId)
        );
        if (!in_array($markId, $eligible, true)) {
            throw new UserException(clienttranslate('That Dude is not a legal mark'));
        }

        $mark = $game->getCardObjectFromDb($markId);
        if (!$mark instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not a legal mark'));
        }

        $game->globals->set(Game::JOB_MARK_ID, $markId);
        $game->globals->set(Game::JOB_MARK_LOCATION, $mark->Location);

        $players = $game->loadPlayersBasicInfos();
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} marks ${dude_inject_code} for Mugging'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? '',
                'dude_inject_code' => $mark->getInjectCode(),
            ]
        );

        $game->announceJobMark($mark);

        $game->gamestate->nextState('bootAttachments');
    }

    /**
     * @param list<int> $attachmentIds
     */
    public function resolveBootAttachments(Game $game, array $attachmentIds): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $markId = (int) $game->globals->get(Game::JOB_MARK_ID, 0);
        $eligible = array_map(
            static fn(Card $card) => $card->Id,
            $game->getCardsAttachedToDude($markId)
        );

        $unique = [];
        foreach ($attachmentIds as $id) {
            $id = (int) $id;
            if ($id <= 0 || isset($unique[$id])) {
                continue;
            }
            if (!in_array($id, $eligible, true)) {
                throw new UserException(clienttranslate('That card is not attached to the mark'));
            }
            $unique[$id] = $id;
        }
        $ids = array_values($unique);
        if (count($ids) > 2) {
            throw new UserException(clienttranslate('You may boot up to two attached cards'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? '';
        foreach ($ids as $id) {
            $card = $game->getCardObjectFromDb($id);
            if (!$card instanceof Goods && !$card instanceof Spell) {
                continue;
            }
            if ($card->Booted) {
                continue;
            }
            $game->world->queueEvent(
                EventFactory::createCardBootedEvent($playerId, $card->Id, $markId, $this->Id)
            );
        }
        if ($ids !== []) {
            $game->world->runEvents(true);
            $game->notifyAllPlayers(
                'message',
                clienttranslate('${player_name} boots ${count} card(s) attached to the mark'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'count' => count($ids),
                ]
            );
        }

        $game->beginJobAfterMarkEffects();
    }

    /**
     * Job success: send mark home booted, then optional ace step.
     */
    public function resolveJobSuccess(Game $game): void
    {
        $markId = (int) $game->globals->get(Game::JOB_MARK_ID, 0);
        $mark = $markId > 0 ? $game->getCardObjectFromDb($markId) : null;
        if ($mark instanceof Dude) {
            $game->sendDudeHomeBooted($mark, clienttranslate('is sent home by a successful Mugging'));
        }

        $bootedAttachments = [];
        if ($mark instanceof Dude) {
            foreach ($game->getCardsAttachedToDude($mark->Id) as $card) {
                if ($card->Booted) {
                    $bootedAttachments[] = $card->Id;
                }
            }
        }

        if ($bootedAttachments === []) {
            $game->finishJobAfterSuccessEffects();
            return;
        }

        $game->gamestate->nextState('aceAttachments');
    }

    /**
     * @param list<int> $attachmentIds
     */
    public function resolveAceAttachments(Game $game, array $attachmentIds): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $markId = (int) $game->globals->get(Game::JOB_MARK_ID, 0);
        $eligible = [];
        foreach ($game->getCardsAttachedToDude($markId) as $card) {
            if ($card->Booted) {
                $eligible[] = $card->Id;
            }
        }

        $unique = [];
        foreach ($attachmentIds as $id) {
            $id = (int) $id;
            if ($id <= 0 || isset($unique[$id])) {
                continue;
            }
            if (!in_array($id, $eligible, true)) {
                throw new UserException(clienttranslate('That card cannot be aced'));
            }
            $unique[$id] = $id;
        }
        $ids = array_values($unique);
        if (count($ids) > 2) {
            throw new UserException(clienttranslate('You may ace up to two booted attached cards'));
        }

        foreach ($ids as $id) {
            $card = $game->getCardObjectFromDb($id);
            if ($card instanceof Card) {
                $game->aceCardFromPlay($card, $playerId);
            }
        }

        $game->finishJobAfterSuccessEffects();
    }
}
