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
 * Sun in Yer Eyes (_24221) — Shootout: Target dude in this shootout gets -2
 * bullets or becomes a draw. You may spend 1 ghost rock to give both effects.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\actions\HandAction;

class Action_24221 extends HandAction
{
    public const MODE_BULLETS = 'bullets';
    public const MODE_DRAW = 'draw';
    public const MODE_BOTH = 'both';

    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Sun in Yer Eyes');
        $this->RequiresLeaderSelected = false;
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

        if ((string) $game->globals->get(Game::SHOOTOUT_LOCATION, '') === '') {
            return false;
        }

        return !empty($this->getTargetDudeIds($game, $playerId));
    }

    /**
     * Any Dude currently in the shootout (either posse) that can be affected by
     * this player's Shootout ability and still has a legal mode.
     *
     * @return list<int>
     */
    public function getTargetDudeIds(Game $game, int $playerId): array
    {
        $posseIds = array_values(array_unique([
            ...$game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE),
            ...$game->getPosseIds(Game::SHOOTOUT_MARK_POSSE),
        ]));

        $targets = [];
        foreach ($posseIds as $id) {
            $dude = $game->getCardObjectFromDb((int) $id);
            if (!$dude instanceof Dude) {
                continue;
            }
            if (!$game->canOpposingShootoutAbilityAffectDude($dude, $playerId)) {
                continue;
            }
            if ($this->getLegalModesForDude($game, $playerId, $dude) === []) {
                continue;
            }
            $targets[] = $dude->Id;
        }

        return $targets;
    }

    /**
     * Modes that would change the game for this dude. Optional 1 GR "both"
     * is listed only when both printed effects would apply and the stash can pay.
     *
     * @return list<string>
     */
    public function getLegalModesForDude(Game $game, int $playerId, Dude $dude): array
    {
        $modes = [];
        // WHY ModifiedBullets > 0: -2 on a 0-bullet dude clamps to 0 and changes nothing.
        $canLoseBullets = (int) $dude->ModifiedBullets > 0;
        // WHY effective type: Dave all-Draw / Draw-until-end already count as Draw.
        $canBecomeDraw = $game->getEffectiveBulletType($dude) !== 'Draw';

        if ($canLoseBullets) {
            $modes[] = self::MODE_BULLETS;
        }
        if ($canBecomeDraw) {
            $modes[] = self::MODE_DRAW;
        }
        // WHY both requires both effects: paying 1 GR when only one effect is legal
        // would duplicate the free single-mode play. Hide "Both (1 Ghost Rock)".
        if (
            $game->getPlayerStash($playerId) >= 1
            && $canLoseBullets
            && $canBecomeDraw
        ) {
            $modes[] = self::MODE_BOTH;
        }

        return $modes;
    }

    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);
        $targetDudeIds = $this->getTargetDudeIds($game, $playerId);
        $modesByDudeId = [];
        foreach ($targetDudeIds as $id) {
            $dude = $game->getCardObjectFromDb($id);
            if ($dude instanceof Dude) {
                $modesByDudeId[(string) $id] = $this->getLegalModesForDude($game, $playerId, $dude);
            }
        }

        return [
            'targetDudeIds' => $targetDudeIds,
            'modesByDudeId' => $modesByDudeId,
            'cardId' => $owner?->Id ?? 0,
            'shootout' => $game->getShootoutClientState(),
        ];
    }

    public function resolveConfirm(Game $game, int $dudeId, string $mode): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if ($owner === null || !$this->isAvailableToPlayer($playerId, $game)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $eligible = $this->getTargetDudeIds($game, $playerId);
        if ($dudeId <= 0 || !in_array($dudeId, $eligible, true)) {
            throw new UserException(clienttranslate('Choose a Dude in the shootout'));
        }

        $target = $game->getCardObjectFromDb($dudeId);
        if (!$target instanceof Dude) {
            throw new UserException(clienttranslate('Choose a Dude in the shootout'));
        }

        $legalModes = $this->getLegalModesForDude($game, $playerId, $target);
        if (!in_array($mode, $legalModes, true)) {
            throw new UserException(clienttranslate('Choose a legal effect for that dude'));
        }

        $optionalCost = $mode === self::MODE_BOTH ? 1 : 0;
        $cost = $this->getTotalGhostRockCost($game) + $optionalCost;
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

        $fresh = $game->getCardObjectFromDb($target->Id);
        if ($fresh instanceof Dude) {
            $applyBullets = $mode === self::MODE_BULLETS || $mode === self::MODE_BOTH;
            $applyDraw = $mode === self::MODE_DRAW || $mode === self::MODE_BOTH;

            if ($applyBullets) {
                // WHY ShootoutBullets: Shootout abilities last until the end of the shootout.
                $game->addShootoutBulletsToDude($fresh, -2, $owner->Id);
                $fresh = $game->getCardObjectFromDb($fresh->Id);
            }
            if ($applyDraw && $fresh instanceof Dude) {
                $game->markDudeDrawUntilShootoutEnd($fresh->Id, $owner->Id);
                $fresh = $game->getCardObjectFromDb($fresh->Id);
            }

            if ($fresh instanceof Dude) {
                if ($mode === self::MODE_BOTH) {
                    $game->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} spends 1 ghost rock: ${dude_inject_code} gets -2 bullets and becomes a draw until the end of the shootout from ${card_inject_code}'),
                        [
                            'player_id' => $playerId,
                            'player_name' => $playerName,
                            'dude_inject_code' => $fresh->getInjectCode(),
                            'card_inject_code' => $owner->getInjectCode(),
                            'card_id' => $fresh->Id,
                            'dude' => $fresh->getPropertyArray($game),
                        ]
                    );
                } elseif ($mode === self::MODE_DRAW) {
                    $game->notifyAllPlayers(
                        'message',
                        clienttranslate('${dude_inject_code} becomes a draw until the end of the shootout from ${card_inject_code}'),
                        [
                            'player_id' => $playerId,
                            'player_name' => $playerName,
                            'dude_inject_code' => $fresh->getInjectCode(),
                            'card_inject_code' => $owner->getInjectCode(),
                            'card_id' => $fresh->Id,
                            'dude' => $fresh->getPropertyArray($game),
                        ]
                    );
                } else {
                    $game->notifyAllPlayers(
                        'message',
                        clienttranslate('${dude_inject_code} gets -2 bullets from ${card_inject_code}'),
                        [
                            'player_id' => $playerId,
                            'player_name' => $playerName,
                            'dude_inject_code' => $fresh->getInjectCode(),
                            'card_inject_code' => $owner->getInjectCode(),
                            'card_id' => $fresh->Id,
                            'dude' => $fresh->getPropertyArray($game),
                        ]
                    );
                }
            }
        }

        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->advanceShootoutPlaysAfterPlay();
    }
}
