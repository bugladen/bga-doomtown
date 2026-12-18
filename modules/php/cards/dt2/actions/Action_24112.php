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
 * Yan Li's Tailoring (_24112) — Controller Noon, Boot: Give a dude +1 influence.
 * DT2e §4.7: Noon abilities last until the end of the turn (Nightfall).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24112;

class Action_24112 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Give a dude +1 influence');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24112) {
            return false;
        }
        if ($owner->Booted) {
            return false;
        }

        return $this->getEligibleTargets($game) !== [];
    }

    /**
     * Any in-play Dude (no nearby / controller filter in printed text).
     *
     * @return list<Dude>
     */
    public function getEligibleTargets(Game $game): array
    {
        return array_values($game->getAllInPlayDudes());
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::HIGH_NOON_24112) {
            $args['actinDudeIds'] = array_values(array_map(
                static fn(Dude $dude) => $dude->Id,
                $this->getEligibleTargets($game)
            ));
            $args['deedId'] = $this->OwnerId;
        }

        return $args;
    }

    public function actFromActionWithId(Game $game, int $state, string $stateName, int $id): void
    {
        parent::actFromActionWithId($game, $state, $stateName, $id);

        if ($state === States::HIGH_NOON_24112) {
            $this->resolveGiveInfluence($game, $id);
        }
    }

    /**
     * Boot the deed and give the chosen Dude +1 influence until Nightfall.
     */
    public function resolveGiveInfluence(Game $game, int $dudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24112 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($dudeId <= 0) {
            throw new UserException(clienttranslate('Choose a Dude'));
        }

        $eligibleIds = array_map(
            static fn(Dude $dude) => $dude->Id,
            $this->getEligibleTargets($game)
        );
        if (!in_array($dudeId, $eligibleIds, true)) {
            throw new UserException(clienttranslate('That Dude is not in play'));
        }

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not in play'));
        }

        // WHY: Boot cost via EventCardBooted only — EventHub already logs
        // "${player_name} boots ${card_inject_code}".
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof _24112) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        // WHY: setUsed reads World RAM and writes it back — sync owner first so Booted is not wiped.
        $game->world->addCardToWorld($owner);
        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not in play'));
        }

        $game->addTurnInfluenceToDude($target, 1, $owner->Id);
        $game->world->runEvents(true);

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('That Dude is not in play'));
        }

        $targetControllerId = (int) $target->ControllerId;
        $game->notifyAllPlayers(
            'dudeInfluenceChanged',
            clienttranslate('${deed_inject_code}: ${dude_inject_code} gets +1 influence until Nightfall'),
            [
                'player_id' => $targetControllerId,
                'player_name' => $game->getPlayerNameById($targetControllerId),
                'deed_inject_code' => $owner->getInjectCode(),
                'dude_inject_code' => $target->getInjectCode(),
                'card_id' => $target->Id,
                'dude' => $target->getPropertyArray($game),
                'control' => $game->getTotalControlForPlayer($targetControllerId),
                'influence' => $game->getTotalInfluenceForPlayer($targetControllerId),
            ]
        );

        $game->advanceHighNoonAfterPlay();
    }
}
