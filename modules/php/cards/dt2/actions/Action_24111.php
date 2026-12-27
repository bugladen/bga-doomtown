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
 * The Orphanage (_24111) — Controller Noon, Boot: All deeds with 2 or more
 * control points get -1 control points and +2 production until after the next
 * Production phase.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24111;

class Action_24111 extends CardAction
{
    public const MIN_CONTROL_POINTS = 2;
    public const CONTROL_DELTA = -1;
    public const PRODUCTION_DELTA = 2;

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('The Orphanage: Boot to shift control and production');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24111 || $owner->Booted) {
            return false;
        }

        return $this->getEligibleDeeds($game) !== [];
    }

    /**
     * In-play deeds whose current ModifiedControl is 2 or more (any controller).
     *
     * @return list<Deed>
     */
    public function getEligibleDeeds(Game $game): array
    {
        $eligible = [];
        foreach ($game->getAllInPlayDeeds() as $deed) {
            if ((int) $deed->ModifiedControl >= self::MIN_CONTROL_POINTS) {
                $eligible[] = $deed;
            }
        }

        return $eligible;
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $owner = $this->getOwningCard($game);

        return [
            'deedId' => $owner instanceof _24111 ? $owner->Id : 0,
        ];
    }

    public function resolveNoonBoot(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if (!$this->isAvailableToPlayer($playerId, $game)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24111) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // WHY snapshot before any −1: a 2-CP deed becoming 1 must still be in this activation.
        $eligibleIds = array_map(
            static fn(Deed $deed) => $deed->Id,
            $this->getEligibleDeeds($game)
        );
        if ($eligibleIds === []) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // WHY: Boot cost goes through EventCardBooted only — EventHub logs the boots line.
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        $usedAction = $this;
        if ($owner instanceof _24111) {
            $game->world->addCardToWorld($owner);
            foreach ($owner->getActions() as $candidate) {
                if ($candidate->Id === $this->Id) {
                    $usedAction = $candidate;
                    break;
                }
            }
        }

        $usedAction->setUsed($game, true);
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        $sourceId = $owner instanceof _24111 ? $owner->Id : 0;

        foreach ($eligibleIds as $deedId) {
            $deed = $game->getCardObjectFromDb($deedId);
            if (!$deed instanceof Deed || !$deed->isInPlay()) {
                continue;
            }
            self::applyOrphanageStack($game, $deed, $sourceId);
        }

        $game->world->runEvents(true);

        $game->advanceHighNoonAfterPlay();
    }

    /**
     * Stamp one Orphanage stack on $deed, refresh CP / production, and pulse badges.
     */
    public static function applyOrphanageStack(Game $game, Deed $deed, int $sourceId): void
    {
        $deed->OrphanageStacks = (int) $deed->OrphanageStacks + 1;
        $deed->IsUpdated = true;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        $game->addCardCondition($deed, Game::ORPHANAGE_CONDITION);

        $game->refreshDeedAbilityControl($deed, $sourceId, false);
        $game->refreshDeedAbilityProduction($deed, $sourceId, false);

        $fresh = $game->getCardObjectFromDb($deed->Id);
        if (!$fresh instanceof Deed) {
            return;
        }

        $controllerId = (int) $fresh->ControllerId;
        $game->notifyAllPlayers(
            'deedControlPointsChanged',
            '',
            [
                'player_id' => $controllerId,
                'player_name' => $controllerId > 0 ? $game->getPlayerNameById($controllerId) : '',
                'deed_id' => $fresh->Id,
                'deed_inject_code' => $fresh->getInjectCode(),
                'deed' => $fresh->getPropertyArray($game),
                'control' => $controllerId > 0 ? $game->getTotalControlForPlayer($controllerId) : 0,
            ]
        );
        $game->notifyAllPlayers(
            'deedProductionChanged',
            '',
            [
                'player_id' => $controllerId,
                'player_name' => $controllerId > 0 ? $game->getPlayerNameById($controllerId) : '',
                'deed_id' => $fresh->Id,
                'deed_inject_code' => $fresh->getInjectCode(),
                'deed' => $fresh->getPropertyArray($game),
            ]
        );

        // WHY per-deed log: badge notifs stay silent so CP and production do not
        // double-log. Name this deed (not only the Orphanage) so the table sees
        // who actually took −1 / +2.
        $source = $sourceId > 0 ? $game->getCardObjectFromDb($sourceId) : null;
        $game->notifyAllPlayers(
            'message',
            $source instanceof _24111
                ? clienttranslate('${deed_inject_code} gets -1 control and +2 production from ${source_inject_code} until after the next Production phase')
                : clienttranslate('${deed_inject_code} gets -1 control and +2 production until after the next Production phase'),
            [
                'player_id' => $controllerId,
                'player_name' => $controllerId > 0 ? $game->getPlayerNameById($controllerId) : '',
                'deed_id' => $fresh->Id,
                'deed_inject_code' => $fresh->getInjectCode(),
                'deed' => $fresh->getPropertyArray($game),
                'source_id' => $source instanceof _24111 ? $source->Id : 0,
                'source_inject_code' => $source instanceof _24111 ? $source->getInjectCode() : '',
                'source' => $source instanceof _24111 ? $source->getPropertyArray($game) : [],
            ]
        );
    }

    /**
     * Production end: drop every Orphanage stack still in play and restore stats.
     *
     * WHY: Framework sweep — the Orphanage that applied the stamp may have left play.
     */
    public static function clearExpiredOrphanageEffects(Game $game): void
    {
        foreach ($game->getAllInPlayDeeds() as $deed) {
            if ((int) $deed->OrphanageStacks <= 0 && !$deed->hasCondition(Game::ORPHANAGE_CONDITION)) {
                continue;
            }

            $deed->OrphanageStacks = 0;
            $deed->IsUpdated = true;
            $game->updateCardObjectInDb($deed);
            $game->world->addCardToWorld($deed);

            $game->removeCardCondition($deed, Game::ORPHANAGE_CONDITION);

            $game->refreshDeedAbilityControl($deed, $deed->Id, false);
            $game->refreshDeedAbilityProduction($deed, $deed->Id, false);

            $fresh = $game->getCardObjectFromDb($deed->Id);
            if (!$fresh instanceof Deed) {
                continue;
            }

            $controllerId = (int) $fresh->ControllerId;
            $game->notifyAllPlayers(
                'deedControlPointsChanged',
                '',
                [
                    'player_id' => $controllerId,
                    'player_name' => $controllerId > 0 ? $game->getPlayerNameById($controllerId) : '',
                    'deed_id' => $fresh->Id,
                    'deed_inject_code' => $fresh->getInjectCode(),
                    'deed' => $fresh->getPropertyArray($game),
                    'control' => $controllerId > 0 ? $game->getTotalControlForPlayer($controllerId) : 0,
                ]
            );
            $game->notifyAllPlayers(
                'deedProductionChanged',
                '',
                [
                    'player_id' => $controllerId,
                    'player_name' => $controllerId > 0 ? $game->getPlayerNameById($controllerId) : '',
                    'deed_id' => $fresh->Id,
                    'deed_inject_code' => $fresh->getInjectCode(),
                    'deed' => $fresh->getPropertyArray($game),
                ]
            );

            // WHY name the effect, not a source card: Production-end sweep still
            // runs if the Orphanage left play, and two copies may have stacked.
            $game->notifyAllPlayers(
                'message',
                clienttranslate('${deed_inject_code} is no longer affected by ${effect_name}'),
                [
                    'i18n' => ['effect_name'],
                    'player_id' => $controllerId,
                    'player_name' => $controllerId > 0 ? $game->getPlayerNameById($controllerId) : '',
                    'deed_id' => $fresh->Id,
                    'deed_inject_code' => $fresh->getInjectCode(),
                    'deed' => $fresh->getPropertyArray($game),
                    'effect_name' => clienttranslate('The Orphanage'),
                ]
            );
        }
    }
}
