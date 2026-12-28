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
 * "Thunder Boy" Nabbe (_24071) — Shootout Repeat: if there is a wanted dude in the opposing
 * posse, gain bullets equal to his influence and become a stud until the end of the shootout.
 * Usable once per shootout (Repeat, see CardAction::isRepeat / isOncePerShootout).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24071;

class Action_24071 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Shootout Repeat');
    }

    public function isShootoutAction(): bool
    {
        return true;
    }

    /** "Shootout Repeat:" — not limited by the once-per-turn Used flag. */
    public function isRepeat(): bool
    {
        return true;
    }

    /** "You may use this ability once per shootout." */
    public function isOncePerShootout(): bool
    {
        return true;
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24071) {
            return false;
        }
        // Rulebook: dude must be present in the shootout to use its Shootout ability.
        if (!$game->isDudeInPlayerPosse($owner->Id, $playerId)) {
            return false;
        }

        return $this->hasWantedOpposingDude($game, $playerId);
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);

        if ($state === States::SHOOTOUT_24071) {
            $owner = $this->getOwningCard($game);
            $args['dudeId'] = $owner instanceof _24071 ? $owner->Id : 0;
            $args['shootout'] = $game->getShootoutClientState();
        }

        return $args;
    }

    /**
     * Confirm: Nabbe gains bullets equal to his influence and becomes a stud until the end of
     * the shootout. Self-target, so Confirm / Back only.
     */
    public function resolveConfirm(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24071 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $action = $owner->getActionById($this->Id) ?? $this;
        if (!$action->isAvailableToPlayer($playerId, $game)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        // WHY: setUsed writes the World card to DB. getOwningCard is a fresh DB instance, so
        // World must hold this copy first or the Used / ShootoutBullets writes get lost
        // (same trap as Rattler _24094 / Allie _24078).
        $game->world->buildWorld();
        $game->world->addCardToWorld($owner);

        // WHY: "gets a bullet bonus equal to his influence" — read the printed + attached
        // influence now. Shootout duration = ShootoutBullets (folded into ModifiedBullets).
        $bullets = max(0, $owner->ModifiedInfluence);
        $game->addShootoutBulletsToDude($owner, $bullets, $owner->Id);

        // WHY Jacqueline helper: duration = end of shootout (rulebook § Shootout Plays).
        $game->markDudeStudUntilShootoutEnd($owner->Id, $owner->Id);

        // WHY message: addShootoutBulletsToDude drains EventCardBulletsChanged and EventHub
        // sends dudeBulletsChanged for the badge. This line is the play log.
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} uses ${card_inject_code}: gets +${bullets} bullets and becomes a stud until the end of the shootout'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $owner->Id,
                'card_inject_code' => $owner->getInjectCode(),
                'bullets' => $bullets,
                'dude' => $owner->getPropertyArray($game),
            ]
        );

        $action->markResolvedAbilityUsed($game);
        $game->world->runEvents(true);

        $game->advanceShootoutPlaysAfterPlay();
    }

    /**
     * Opposing posse must contain a wanted dude (bounty > 0). Read-only count, so no
     * Hiding in the Shadows check (see opposing-keyword.mdc: nothing is targeted or affected).
     */
    private function hasWantedOpposingDude(Game $game, int $playerId): bool
    {
        foreach ($game->getOpposingPosseDudeIds($playerId) as $dudeId) {
            $dude = $game->getCardObjectFromDb((int) $dudeId);
            if ($dude instanceof Dude && $dude->Bounty > 0) {
                return true;
            }
        }

        return false;
    }
}
