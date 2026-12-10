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
 * JobTrait.php — DT2e Jobs sequence (announce/mark handled by card Actions;
 * posse form, oppose, resolve, shootout branch).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Spell;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\actions\HandAction;
use Bga\Games\doomtown\cards\dt2\actions\Action_24216;

trait JobTrait
{
    /**
     * Unbooted controlled Dudes that may lead a Job.
     *
     * @return list<Dude>
     */
    public function getJobLeadersForPlayer(int $playerId): array
    {
        $leaders = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if ($dude->Booted) {
                continue;
            }
            if (!$this->isValidPlayLocation($dude->Location)) {
                continue;
            }
            $leaders[] = $dude;
        }

        return $leaders;
    }

    /**
     * Opposing Dudes in play (any location) — Mugging / many Jobs.
     *
     * @return list<Dude>
     */
    public function getOpposingDudesForPlayer(int $playerId): array
    {
        $marks = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId === $playerId) {
                continue;
            }
            if ((int) $dude->ControllerId <= 0) {
                continue;
            }
            if (!$this->isValidPlayLocation($dude->Location)) {
                continue;
            }
            $marks[] = $dude;
        }

        return $marks;
    }

    /**
     * Goods + Spells attached to a Dude.
     *
     * @return list<Card>
     */
    public function getCardsAttachedToDude(int $dudeId): array
    {
        if ($dudeId <= 0) {
            return [];
        }

        $cards = [];
        foreach ($this->getGoodsAttachedToDude($dudeId) as $goods) {
            $cards[] = $goods;
        }
        foreach ($this->getSpellsAttachedToDude($dudeId) as $spell) {
            $cards[] = $spell;
        }

        return $cards;
    }

    public function getPlayerStash(int $playerId): int
    {
        $row = $this->getObjectFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );

        return (int) ($row['player_stash'] ?? 0);
    }

    /**
     * Send a Dude to their controller's home booted (Jobs / Mugging success).
     */
    public function sendDudeHomeBooted(Dude $dude, string $reasonPhrase): void
    {
        $playerId = (int) $dude->ControllerId;
        $home = $this->getPlayerHomeName($playerId);
        $from = $dude->Location;
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? '';

        $dude->Booted = true;
        $dude->IsUpdated = true;
        $this->updateCardObjectInDb($dude);
        $this->notifyAllPlayers(
            'cardBooted',
            clienttranslate('${player_name} boots ${card_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
            ]
        );

        if ($from !== $home) {
            $this->moveCard($dude->Id, $home, $playerId, $dude);
            $this->notifyAllPlayers(
                'moveDude',
                clienttranslate('${player_name}: ${card_inject_code} ${reason}'),
                [
                    'i18n' => ['reason'],
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'card_id' => $dude->Id,
                    'card_inject_code' => $dude->getInjectCode(),
                    'reason' => $reasonPhrase,
                    'destination' => clienttranslate('home'),
                    'from_location' => $from,
                    'to_location' => $home,
                    'booted' => true,
                    'dude' => $dude->getPropertyArray($this),
                ]
            );
            $this->refreshDeedControlAfterMove($from, $home);
        } else {
            $this->notifyAllPlayers(
                'message',
                clienttranslate('${player_name}: ${card_inject_code} ${reason}'),
                [
                    'i18n' => ['reason'],
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'card_inject_code' => $dude->getInjectCode(),
                    'reason' => $reasonPhrase,
                ]
            );
        }
    }

    /**
     * Ace a non-Dude card from play into its owner's Boot Hill.
     */
    public function aceCardFromPlay(Card $card, int $actingPlayerId): void
    {
        $ownerId = $card->OwnerId > 0 ? $card->OwnerId : $actingPlayerId;
        $from = $card->Location;
        $bootHill = $this->getPlayerBootHillName($ownerId);
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$actingPlayerId]['player_name'] ?? '';

        // WHY: Refresh dude bonuses if this was an attachment before leaving Dude-{id}.
        $hostDudeId = $this->parseDudeIdFromAttachmentLocation($from);

        $this->moveCard($card->Id, $bootHill, $ownerId, $card);
        $card->resetCard();
        $card->Location = $bootHill;
        $card->IsUpdated = true;
        $this->updateCardObjectInDb($card);

        if ($hostDudeId !== null) {
            $host = $this->getCardObjectFromDb($hostDudeId);
            if ($host instanceof Dude) {
                $this->refreshDudeAttachmentBonuses($host);
            }
        }

        $this->notifyAllPlayers(
            'cardAced',
            clienttranslate('${player_name} aces ${card_inject_code}'),
            [
                'player_id' => $actingPlayerId,
                'player_name' => $playerName,
                'card_id' => $card->Id,
                'card_inject_code' => $card->getInjectCode(),
                'card' => $card->getPropertyArray($this),
                'bootHill' => $this->getCardPropertiesInPlayerBootHill($ownerId),
                'from_location' => $from,
            ]
        );
    }

    /**
     * After Mugging boot-attachments (or Jobs with no pre-effects): form leader posse.
     */
    public function beginJobAfterMarkEffects(): void
    {
        $leaderId = (int) $this->globals->get(Game::JOB_LEADER_ID, 0);
        $leader = $leaderId > 0 ? $this->getCardObjectFromDb($leaderId) : null;
        if (!$leader instanceof Dude) {
            throw new UserException(clienttranslate('Choose a Dude to lead the job'));
        }

        $leaderPlayerId = (int) $leader->ControllerId;
        $this->globals->set(Game::JOB_ACTIVE, 1);
        $this->globals->set(Game::JOB_SUCCESS, 0);
        $this->globals->set(Game::JOB_FORM_STEP, 1);
        $this->globals->set(Game::JOB_FORMING_SIDE, 'leader');
        $this->globals->set(Game::JOB_LEADER_PLAYER_ID, $leaderPlayerId);
        $this->globals->set(Game::JOB_LEADER_POSSE, json_encode([$leader->Id]));
        $this->globals->set(Game::JOB_MARK_POSSE, '[]');

        // WHY: Leader joins without optional boot when the Job has no Boot cost (Mugging).
        $this->fireDudeJoinedPosse($leader->Id, $leaderPlayerId, 'leader', 'job');

        $players = $this->loadPlayersBasicInfos();
        $this->notifyAllPlayers(
            'jobStarted',
            clienttranslate('${player_name} forms a posse for the job'),
            [
                'player_id' => $leaderPlayerId,
                'player_name' => $players[$leaderPlayerId]['player_name'] ?? '',
                'leader_dude_id' => $leader->Id,
                'mark_id' => (int) $this->globals->get(Game::JOB_MARK_ID, 0),
                'mark_location' => (string) $this->globals->get(Game::JOB_MARK_LOCATION, ''),
                'leader_posse' => [$leader->Id],
            ]
        );

        // WHY: Skip empty join windows so Done does not re-enter the same state
        // with no visible change (esp. same-location leader/mark).
        if ($this->settleJobLeaderFormStep()) {
            $this->gamestate->changeActivePlayer($leaderPlayerId);
            $this->giveExtraTime($leaderPlayerId);
            $this->gamestate->nextState('formLeaderPosse');
            return;
        }
        $this->offerMarkJobOpposition();
    }

    /**
     * Stay on the current JOB_FORM_STEP if anyone can join; otherwise advance
     * through empty windows (including the post-step-2 move to the mark).
     *
     * @return bool true when the leader should see the form UI on the settled step
     */
    private function settleJobLeaderFormStep(): bool
    {
        $playerId = (int) $this->globals->get(Game::JOB_LEADER_PLAYER_ID, 0);
        while (true) {
            if ($this->getJobLeaderJoinCandidates($playerId) !== []) {
                return true;
            }

            $step = (int) $this->globals->get(Game::JOB_FORM_STEP, 1);
            if ($step === 1) {
                $this->globals->set(Game::JOB_FORM_STEP, 2);
                continue;
            }
            if ($step === 2) {
                $this->moveJobLeaderPosseToMark();
                $this->globals->set(Game::JOB_FORM_STEP, 3);
                continue;
            }
            if ($step === 3) {
                $this->globals->set(Game::JOB_FORM_STEP, 4);
                continue;
            }

            return false;
        }
    }

    /**
     * @return list<int>
     */
    public function getJobPosseIds(string $globalKey): array
    {
        $raw = $this->globals->get($globalKey, '[]');
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_map('intval', $decoded));
    }

    /**
     * @param list<int> $ids
     */
    public function setJobPosseIds(string $globalKey, array $ids): void
    {
        $this->globals->set($globalKey, json_encode(array_values(array_map('intval', $ids))));
    }

    /**
     * Eligible dudes for the current JOB_FORM_STEP (leader side).
     *
     * Steps: 1 at-leader (boot), 2 adjacent-leader (boot), 3 adjacent-mark (boot), 4 at-mark (no boot).
     *
     * @return list<array{dudeId: int, needsBoot: bool}>
     */
    public function getJobLeaderJoinCandidates(int $playerId): array
    {
        $step = (int) $this->globals->get(Game::JOB_FORM_STEP, 1);
        $leaderId = (int) $this->globals->get(Game::JOB_LEADER_ID, 0);
        $leader = $leaderId > 0 ? $this->getCardObjectFromDb($leaderId) : null;
        if (!$leader instanceof Dude) {
            return [];
        }

        $markLocation = (string) $this->globals->get(Game::JOB_MARK_LOCATION, '');
        $posse = $this->getJobPosseIds(Game::JOB_LEADER_POSSE);
        $inPosse = array_fill_keys($posse, true);
        $leaderLocation = $leader->Location;
        // After step 2, posse should already be at the mark.
        $anchorLocation = $step >= 3 ? $markLocation : $leaderLocation;

        $out = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if (isset($inPosse[$dude->Id])) {
                continue;
            }
            if (!$this->isValidPlayLocation($dude->Location)) {
                continue;
            }

            $needsBoot = false;
            $ok = false;
            if ($step === 1) {
                // WHY: Rulebook — when leader and mark share a location, co-located
                // dudes join in step 4 without booting. Offering them here would
                // force an unnecessary boot.
                if ($leaderLocation !== $markLocation) {
                    $ok = $dude->Location === $leaderLocation && !$dude->Booted;
                    $needsBoot = true;
                }
            } elseif ($step === 2) {
                $ok = $this->areLocationsAdjacent($dude->Location, $leaderLocation) && !$dude->Booted;
                $needsBoot = true;
            } elseif ($step === 3) {
                $ok = $this->areLocationsAdjacent($dude->Location, $markLocation) && !$dude->Booted;
                $needsBoot = true;
            } elseif ($step === 4) {
                $ok = $dude->Location === $markLocation;
                $needsBoot = false;
            }

            if (!$ok) {
                continue;
            }
            // Movement restriction: cannot join if cannot move to mark when needed.
            if (($step === 1 || $step === 2) && $dude->Location !== $markLocation) {
                // Always legal for now — no movement lock framework yet.
            }
            unset($anchorLocation);

            $out[] = ['dudeId' => $dude->Id, 'needsBoot' => $needsBoot];
        }

        return $out;
    }

    public function actJoinJobPosse(int $dude_id): void
    {
        $this->checkAction('actJoinJobPosse');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $side = (string) $this->globals->get(Game::JOB_FORMING_SIDE, 'leader');
        if ($side === 'leader') {
            $this->joinLeaderJobPosse($playerId, $dude_id);
            return;
        }

        $this->joinMarkJobPosse($playerId, $dude_id);
    }

    private function joinLeaderJobPosse(int $playerId, int $dudeId): void
    {
        $candidates = $this->getJobLeaderJoinCandidates($playerId);
        $match = null;
        foreach ($candidates as $c) {
            if ($c['dudeId'] === $dudeId) {
                $match = $c;
                break;
            }
        }
        if ($match === null) {
            throw new UserException(clienttranslate('That Dude cannot join the job posse now'));
        }

        $dude = $this->getCardObjectFromDb($dudeId);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('That Dude cannot join the job posse now'));
        }

        if ($match['needsBoot'] && !$dude->Booted) {
            $dude->Booted = true;
            $dude->IsUpdated = true;
            $this->updateCardObjectInDb($dude);
            $players = $this->loadPlayersBasicInfos();
            $this->notifyAllPlayers(
                'cardBooted',
                clienttranslate('${player_name} boots ${card_inject_code} to join the job'),
                [
                    'player_id' => $playerId,
                    'player_name' => $players[$playerId]['player_name'] ?? '',
                    'card_id' => $dude->Id,
                    'card_inject_code' => $dude->getInjectCode(),
                ]
            );
        }

        $posse = $this->getJobPosseIds(Game::JOB_LEADER_POSSE);
        $posse[] = $dude->Id;
        $this->setJobPosseIds(Game::JOB_LEADER_POSSE, $posse);
        $this->fireDudeJoinedPosse($dude->Id, $playerId, 'leader', 'job');

        $this->notifyAllPlayers(
            'jobPosseUpdated',
            '',
            [
                'side' => 'leader',
                'leader_posse' => $this->getJobPosseIds(Game::JOB_LEADER_POSSE),
                'mark_posse' => $this->getJobPosseIds(Game::JOB_MARK_POSSE),
            ]
        );
    }

    private function joinMarkJobPosse(int $playerId, int $dudeId): void
    {
        $markLocation = (string) $this->globals->get(Game::JOB_MARK_LOCATION, '');
        $dude = $this->getCardObjectFromDb($dudeId);
        if (!$dude instanceof Dude || (int) $dude->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude cannot join the opposing posse'));
        }

        $posse = $this->getJobPosseIds(Game::JOB_MARK_POSSE);
        if (in_array($dude->Id, $posse, true)) {
            throw new UserException(clienttranslate('That Dude is already in the posse'));
        }

        $joinInfo = $this->getPosseJoinInfo($dude, $markLocation);
        if ($joinInfo === null) {
            throw new UserException(clienttranslate('That Dude cannot join the opposing posse'));
        }

        if ($joinInfo['needsBoot']) {
            $dude->Booted = true;
            $dude->IsUpdated = true;
            $this->updateCardObjectInDb($dude);
            $players = $this->loadPlayersBasicInfos();
            $this->notifyAllPlayers(
                'cardBooted',
                clienttranslate('${player_name} boots ${card_inject_code} to oppose the job'),
                [
                    'player_id' => $playerId,
                    'player_name' => $players[$playerId]['player_name'] ?? '',
                    'card_id' => $dude->Id,
                    'card_inject_code' => $dude->getInjectCode(),
                ]
            );
        }

        if ($joinInfo['willMove'] && $dude->Location !== $markLocation) {
            $from = $dude->Location;
            $this->moveCard($dude->Id, $markLocation, $playerId, $dude);
            $this->notifyAllPlayers(
                'moveDude',
                clienttranslate('${player_name} moves ${card_inject_code} to oppose the job'),
                [
                    'player_id' => $playerId,
                    'player_name' => $this->loadPlayersBasicInfos()[$playerId]['player_name'] ?? '',
                    'card_id' => $dude->Id,
                    'card_inject_code' => $dude->getInjectCode(),
                    'from_location' => $from,
                    'to_location' => $markLocation,
                    'booted' => $dude->Booted,
                    'dude' => $dude->getPropertyArray($this),
                ]
            );
            $this->refreshDeedControlAfterMove($from, $markLocation);
        }

        $posse[] = $dude->Id;
        $this->setJobPosseIds(Game::JOB_MARK_POSSE, $posse);
        $this->fireDudeJoinedPosse($dude->Id, $playerId, 'mark', 'job');

        $this->notifyAllPlayers(
            'jobPosseUpdated',
            '',
            [
                'side' => 'mark',
                'leader_posse' => $this->getJobPosseIds(Game::JOB_LEADER_POSSE),
                'mark_posse' => $this->getJobPosseIds(Game::JOB_MARK_POSSE),
            ]
        );
    }

    public function actDoneFormingJobPosse(): void
    {
        $this->checkAction('actDoneFormingJobPosse');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $side = (string) $this->globals->get(Game::JOB_FORMING_SIDE, 'leader');
        if ($side === 'mark') {
            $this->gamestate->nextState('checkOpposition');
            return;
        }

        $step = (int) $this->globals->get(Game::JOB_FORM_STEP, 1);
        if ($step >= 4) {
            $this->offerMarkJobOpposition();
            return;
        }
        if ($step === 1) {
            $this->globals->set(Game::JOB_FORM_STEP, 2);
        } elseif ($step === 2) {
            $this->moveJobLeaderPosseToMark();
            $this->globals->set(Game::JOB_FORM_STEP, 3);
        } else {
            $this->globals->set(Game::JOB_FORM_STEP, 4);
        }

        // WHY: Re-enter only when the next non-empty window needs a player choice.
        if ($this->settleJobLeaderFormStep()) {
            $this->gamestate->nextState('continue');
            return;
        }
        $this->offerMarkJobOpposition();
    }

    private function moveJobLeaderPosseToMark(): void
    {
        $markLocation = (string) $this->globals->get(Game::JOB_MARK_LOCATION, '');
        $playerId = (int) $this->globals->get(Game::JOB_LEADER_PLAYER_ID, 0);
        foreach ($this->getJobPosseIds(Game::JOB_LEADER_POSSE) as $dudeId) {
            $dude = $this->getCardObjectFromDb($dudeId);
            if (!$dude instanceof Dude || $dude->Location === $markLocation) {
                continue;
            }
            $from = $dude->Location;
            $this->moveCard($dude->Id, $markLocation, (int) $dude->ControllerId, $dude);
            $this->notifyAllPlayers(
                'moveDude',
                clienttranslate('${card_inject_code} moves to the mark\'s location'),
                [
                    'player_id' => (int) $dude->ControllerId,
                    'player_name' => $this->loadPlayersBasicInfos()[(int) $dude->ControllerId]['player_name'] ?? '',
                    'card_id' => $dude->Id,
                    'card_inject_code' => $dude->getInjectCode(),
                    'from_location' => $from,
                    'to_location' => $markLocation,
                    'booted' => $dude->Booted,
                    'dude' => $dude->getPropertyArray($this),
                ]
            );
            $this->refreshDeedControlAfterMove($from, $markLocation);
        }
        unset($playerId);
    }

    private function offerMarkJobOpposition(): void
    {
        $markId = (int) $this->globals->get(Game::JOB_MARK_ID, 0);
        $mark = $markId > 0 ? $this->getCardObjectFromDb($markId) : null;
        if (!$mark instanceof Dude) {
            $this->globals->set(Game::JOB_MARK_POSSE, '[]');
            $this->gamestate->nextState('checkOpposition');
            return;
        }

        $markPlayerId = (int) $mark->ControllerId;
        $this->globals->set(Game::JOB_FORMING_SIDE, 'mark');
        $this->globals->set(Game::JOB_MARK_PLAYER_ID, $markPlayerId);
        $this->gamestate->changeActivePlayer($markPlayerId);
        $this->giveExtraTime($markPlayerId);
        $this->gamestate->nextState('formMarkPosse');
    }

    public function stJobCheckOpposition(): void
    {
        $markPosse = $this->getJobPosseIds(Game::JOB_MARK_POSSE);
        if ($markPosse === []) {
            $this->globals->set(Game::JOB_SUCCESS, 1);
            $this->gamestate->nextState('resolve');
            return;
        }

        // Opposed → shootout at mark location using existing shootout machine.
        $leaderId = (int) $this->globals->get(Game::JOB_LEADER_ID, 0);
        $markId = (int) $this->globals->get(Game::JOB_MARK_ID, 0);
        $leader = $this->getCardObjectFromDb($leaderId);
        $mark = $this->getCardObjectFromDb($markId);
        if (!$leader instanceof Dude || !$mark instanceof Dude) {
            $this->globals->set(Game::JOB_SUCCESS, 1);
            $this->gamestate->nextState('resolve');
            return;
        }

        $leaderPlayerId = (int) $leader->ControllerId;
        $markPlayerId = (int) $mark->ControllerId;
        $location = (string) $this->globals->get(Game::JOB_MARK_LOCATION, $mark->Location);

        $this->globals->set(Game::CALL_OUT_LEADER_ID, $leaderId);
        $this->globals->set(Game::CALL_OUT_MARK_ID, $markId);
        $this->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $this->globals->set(Game::SHOOTOUT_LOCATION, $location);
        $this->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, $leaderPlayerId);
        $this->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, $markPlayerId);
        $this->globals->set(Game::SHOOTOUT_LEADER_DUDE_ID, $leaderId);
        $this->globals->set(Game::SHOOTOUT_MARK_DUDE_ID, $markId);
        $this->globals->set(Game::SHOOTOUT_CALLER_PLAYER_ID, $leaderPlayerId);
        $this->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $this->setPosseIds(Game::SHOOTOUT_LEADER_POSSE, $this->getJobPosseIds(Game::JOB_LEADER_POSSE));
        $this->setPosseIds(Game::SHOOTOUT_MARK_POSSE, $this->getJobPosseIds(Game::JOB_MARK_POSSE));

        $this->applyPrivateShootoutBounty($leader, $location);
        foreach ($this->getJobPosseIds(Game::JOB_MARK_POSSE) as $id) {
            $d = $this->getCardObjectFromDb($id);
            if ($d instanceof Dude) {
                $this->applyPrivateShootoutBounty($d, $location);
            }
        }

        $players = $this->loadPlayersBasicInfos();
        $locDesc = $this->describePublicPlayLocation($location);
        $this->notifyAllPlayers(
            'shootoutStarted',
            clienttranslate('A shootout begins over the job at ${location}!'),
            [
                'i18n' => ['location'],
                'location' => $this->getPublicPlayLocationNotifyArg($location),
                'locationLabel' => $locDesc['label'],
                'locationHomePlayerId' => $locDesc['homePlayerId'],
                'locationHomePlayerName' => $locDesc['homePlayerName'],
                'shootout_location' => $location,
                'leader_player_id' => $leaderPlayerId,
                'mark_player_id' => $markPlayerId,
                'leader_dude_id' => $leaderId,
                'mark_dude_id' => $markId,
                'leader_player_name' => $players[$leaderPlayerId]['player_name'] ?? '',
                'mark_player_name' => $players[$markPlayerId]['player_name'] ?? '',
                'leader_posse' => $this->getPossePropertyArrays($this->getJobPosseIds(Game::JOB_LEADER_POSSE)),
                'mark_posse' => $this->getPossePropertyArrays($this->getJobPosseIds(Game::JOB_MARK_POSSE)),
                'leader' => $leader->getPropertyArray($this),
                'mark' => $mark->getPropertyArray($this),
                // WHY: Panel title/subtitle — job opposition vs call-out shootouts.
                'job' => true,
                'jobTitle' => $this->getActiveJobPanelTitle(),
                // WHY: Hydrate Tippy for hand Jobs opponents never saw on the board.
                'jobCard' => $this->getActiveJobCardPropertyArray(),
            ]
        );

        // Posses already formed — enter Shootout Plays (rulebook jobs).
        $this->gamestate->changeActivePlayer($leaderPlayerId);
        $this->giveExtraTime($leaderPlayerId);
        $this->gamestate->nextState('shootoutPlays');
    }

    /**
     * Called from shootout end when JOB_ACTIVE: leader win → success; mark win → fail.
     */
    public function finishJobAfterShootout(bool $leaderWon): void
    {
        if ($leaderWon) {
            $this->globals->set(Game::JOB_SUCCESS, 1);
            $this->gamestate->nextState('jobResolve');
            return;
        }

        $this->globals->set(Game::JOB_SUCCESS, 0);
        $this->failJobAndAdvance();
    }

    public function stJobResolve(): void
    {
        $success = (int) $this->globals->get(Game::JOB_SUCCESS, 0) === 1;
        $leaderPlayerId = (int) $this->globals->get(Game::JOB_LEADER_PLAYER_ID, 0);
        if ($leaderPlayerId > 0) {
            $this->gamestate->changeActivePlayer($leaderPlayerId);
        }

        // Send all leader posse home booted (required on success path before effects).
        if ($success) {
            foreach ($this->getJobPosseIds(Game::JOB_LEADER_POSSE) as $dudeId) {
                $dude = $this->getCardObjectFromDb($dudeId);
                if ($dude instanceof Dude) {
                    $this->sendDudeHomeBooted($dude, clienttranslate('returns home after the job'));
                }
            }

            $action = $this->getActiveJobAction();
            if ($action instanceof Action_24216) {
                $action->resolveJobSuccess($this);
                return;
            }

            $this->finishJobAfterSuccessEffects();
            return;
        }

        $this->failJobAndAdvance();
    }

    public function finishJobAfterSuccessEffects(): void
    {
        $this->discardResolvedJobAction();
        $this->clearJobState();
        $this->advanceHighNoonAfterPlay();
    }

    public function failJobAndAdvance(): void
    {
        $players = $this->loadPlayersBasicInfos();
        $leaderPlayerId = (int) $this->globals->get(Game::JOB_LEADER_PLAYER_ID, 0);
        $this->notifyAllPlayers(
            'message',
            clienttranslate('${player_name}\'s job fails'),
            [
                'player_id' => $leaderPlayerId,
                'player_name' => $players[$leaderPlayerId]['player_name'] ?? '',
            ]
        );
        $this->discardResolvedJobAction();
        $this->clearJobState();
        if ($leaderPlayerId > 0) {
            $this->gamestate->changeActivePlayer($leaderPlayerId);
        }
        $this->advanceHighNoonAfterPlay();
    }

    public function discardResolvedJobAction(): void
    {
        $cardId = (int) $this->globals->get(Game::JOB_CARD_ID, 0);
        if ($cardId <= 0) {
            return;
        }
        $card = $this->getCardObjectFromDb($cardId);
        $playerId = (int) $this->globals->get(Game::JOB_LEADER_PLAYER_ID, 0);
        if ($playerId <= 0 && $card instanceof Card) {
            $playerId = (int) $card->ControllerId;
        }
        if (!$card instanceof Card || $playerId <= 0) {
            return;
        }

        $discard = $this->getPlayerDiscardName($playerId);
        if ($card->Location === $discard) {
            return;
        }

        $this->moveCard($card->Id, $discard, $playerId, $card);
        $players = $this->loadPlayersBasicInfos();
        $this->notifyAllPlayers(
            'cardDiscardedFromHand',
            clienttranslate('${player_name} discards ${card_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? '',
                'card_id' => $card->Id,
                'card_inject_code' => $card->getInjectCode(),
                'card' => $card->getPropertyArray($this),
                'discard' => $this->getCardPropertiesInPlayerDiscard($playerId),
            ]
        );
    }

    public function clearJobState(): void
    {
        $this->globals->set(Game::JOB_ACTIVE, 0);
        $this->globals->set(Game::JOB_SUCCESS, 0);
        $this->globals->set(Game::JOB_ACTION_ID, '');
        $this->globals->set(Game::JOB_CARD_ID, 0);
        $this->globals->set(Game::JOB_LEADER_ID, 0);
        $this->globals->set(Game::JOB_LEADER_PLAYER_ID, 0);
        $this->globals->set(Game::JOB_MARK_ID, 0);
        $this->globals->set(Game::JOB_MARK_PLAYER_ID, 0);
        $this->globals->set(Game::JOB_MARK_LOCATION, '');
        $this->globals->set(Game::JOB_FORM_STEP, 0);
        $this->globals->set(Game::JOB_FORMING_SIDE, '');
        $this->globals->set(Game::JOB_LEADER_POSSE, '[]');
        $this->globals->set(Game::JOB_MARK_POSSE, '[]');
        $this->globals->set(Game::CHOSEN_ACTION, '');
    }

    public function getActiveJobAction(): ?CardAction
    {
        $actionId = (string) $this->globals->get(Game::JOB_ACTION_ID, '');
        $cardId = (int) $this->globals->get(Game::JOB_CARD_ID, 0);
        if ($actionId === '' || $cardId <= 0) {
            return null;
        }
        $card = $this->getCardObjectFromDb($cardId);
        if (!$card instanceof \Bga\Games\doomtown\cards\IHasActions) {
            return null;
        }
        $action = $card->getActionById($actionId);

        return $action instanceof CardAction ? $action : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function argJobFormLeaderPosse(): array
    {
        $playerId = (int) $this->getActivePlayerId();
        $candidates = $this->getJobLeaderJoinCandidates($playerId);
        $step = (int) $this->globals->get(Game::JOB_FORM_STEP, 1);
        // WHY: no (n/4) counters — rest of the job status bar is plain "may …" copy
        // (mark/boot/oppose/ace). Step identity is the location wording + Next vs Done.
        $prompts = [
            1 => clienttranslate('may boot Dudes at the leader\'s location to join the posse'),
            2 => clienttranslate('may boot Dudes adjacent to the leader to join the posse'),
            3 => clienttranslate('may boot Dudes adjacent to the mark to join the posse'),
            4 => clienttranslate('may add Dudes at the mark\'s location to the posse without booting'),
        ];

        return [
            'i18n' => ['job_form_prompt'],
            'job_form_prompt' => $prompts[$step] ?? $prompts[1],
            'step' => $step,
            'side' => 'leader',
            'leaderId' => (int) $this->globals->get(Game::JOB_LEADER_ID, 0),
            'markId' => (int) $this->globals->get(Game::JOB_MARK_ID, 0),
            'markLocation' => (string) $this->globals->get(Game::JOB_MARK_LOCATION, ''),
            'joinableDudeIds' => array_map(static fn($c) => $c['dudeId'], $candidates),
            'leader_posse' => $this->getJobPosseIds(Game::JOB_LEADER_POSSE),
            'mark_posse' => $this->getJobPosseIds(Game::JOB_MARK_POSSE),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function argJobFormMarkPosse(): array
    {
        $playerId = (int) $this->getActivePlayerId();
        $markLocation = (string) $this->globals->get(Game::JOB_MARK_LOCATION, '');
        $posse = $this->getJobPosseIds(Game::JOB_MARK_POSSE);
        $inPosse = array_fill_keys($posse, true);
        $joinable = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if (isset($inPosse[$dude->Id])) {
                continue;
            }
            if ($this->getPosseJoinInfo($dude, $markLocation) === null) {
                continue;
            }
            $joinable[] = $dude->Id;
        }

        return [
            'side' => 'mark',
            'leaderId' => (int) $this->globals->get(Game::JOB_LEADER_ID, 0),
            'markId' => (int) $this->globals->get(Game::JOB_MARK_ID, 0),
            'markLocation' => $markLocation,
            'joinableDudeIds' => $joinable,
            'leader_posse' => $this->getJobPosseIds(Game::JOB_LEADER_POSSE),
            'mark_posse' => $posse,
        ];
    }
}
