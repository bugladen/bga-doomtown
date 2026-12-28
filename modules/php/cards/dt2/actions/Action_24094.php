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
 * Rattler Young 'Un — Shootout: if opposing posse has exactly one dude, become a stud
 * until the end of the shootout (DT2e § Shootout Plays duration).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24094;

class Action_24094 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Become a stud');
    }

    public function isShootoutAction(): bool
    {
        return true;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24094) {
            return false;
        }
        // Rulebook: dude must be present in the shootout to use its Shootout ability.
        if (!$game->isDudeInPlayerPosse($owner->Id, $playerId)) {
            return false;
        }

        return count($game->getOpposingPosseDudeIds($playerId)) === 1;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::SHOOTOUT_24094) {
            $owner = $this->getOwningCard($game);
            $args['dudeId'] = $owner instanceof _24094 ? $owner->Id : 0;
            $args['shootout'] = $game->getShootoutClientState();
        }

        return $args;
    }

    /**
     * Confirm: Rattler becomes a stud until the end of the shootout.
     */
    public function resolveConfirm(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24094 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if (!$game->isDudeInPlayerPosse($owner->Id, $playerId)) {
            throw new UserException(clienttranslate('Rattler Young \'Un must be in your posse'));
        }
        if (count($game->getOpposingPosseDudeIds($playerId)) !== 1) {
            throw new UserException(clienttranslate('There must be only one dude in the opposing posse'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        // WHY: setUsed writes the World card to DB. getOwningCard is a fresh DB instance —
        // without addCardToWorld($owner), World still holds a stale copy and Used is wiped
        // (Baker addBountyToDude / Allie boot-reload trap).
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);

        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} plays ${card_inject_code}: becomes a stud until the end of the shootout'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_inject_code' => $owner->getInjectCode(),
            ]
        );

        // WHY Jacqueline helper: Shootout ability duration = end of shootout (rulebook),
        // not Dave's this-round Draw flag. Panel badges only — board seats stay printed.
        $game->markDudeStudUntilShootoutEnd($owner->Id, $owner->Id);

        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);

        $game->advanceShootoutPlaysAfterPlay();
    }
}
