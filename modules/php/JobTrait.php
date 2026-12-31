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
     * WHY no same-location filter: rules-team ruling — Mugging's "opposing dude" is any
     * opponent-controlled dude anywhere. Shootout cards use the posse list instead
     * (getOpposingPosseDudeIds), not this helper.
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

        // WHY persistDudeBooted: Hustings (_24110) keys off unbooted-at-home.
        $this->persistDudeBooted($dude, true);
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
     *
     * @param string|null $message Optional translated log line replacing the default.
     * @param array<string, mixed> $extraArgs Substitution args used only by $message.
     */
    public function aceCardFromPlay(Card $card, int $actingPlayerId, ?string $message = null, array $extraArgs = []): void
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
                $this->refreshDudeAttachmentBonuses($host, $card->Id);
            }
        }

        $args = [
            'player_id' => $actingPlayerId,
            'player_name' => $playerName,
            // WHY: acting player may not own the card (Mugging aces the mark's goods);
            // client needs the Boot Hill owner to pick the pile icon and count.
            'owner_id' => $ownerId,
            'card_id' => $card->Id,
            'card_inject_code' => $card->getInjectCode(),
            'card' => $card->getPropertyArray($this),
            'bootHill' => $this->getCardPropertiesInPlayerBootHill($ownerId),
            'from_location' => $from,
        ];
        // WHY: _24240 aces a card already in discard; refresh that pile on clients.
        if ($from === $this->getPlayerDiscardName($ownerId)) {
            $args['discard'] = $this->getCardPropertiesInPlayerDiscard($ownerId);
        }

        $this->notifyAllPlayers(
            'cardAced',
            $message ?? clienttranslate('${player_name} aces ${card_inject_code}'),
            // WHY +: extra log args must never override the payload the client relies on.
            $args + $extraArgs
        );
    }

    /**
     * Ace a Dude from play via a card effect (Job success text), into its owner's Boot Hill.
     *
     * WHY a separate helper from the shootout casualty path: casualties collect bounty
     * for the *opposing posse's* player (shootout globals) and edit posse lists. A Job
     * ace happens after the shootout/posses are gone, and the bounty belongs to whoever
     * acted (rulebook Bounty & Wanted: "If your opponent discards or aces your wanted
     * dude, they get to claim that bounty").
     */
    public function aceDudeFromPlayByEffect(Dude $dude, int $actingPlayerId, int $sourceCardId = 0): void
    {
        $this->awardBountyToPlayer($dude, $actingPlayerId);
        $this->discardAttachmentsToOwnersDiscard($dude);

        $ownerId = $dude->OwnerId > 0 ? $dude->OwnerId : (int) $dude->ControllerId;
        $this->world->queueEvent(EventFactory::createDudeAcedEvent(
            $ownerId,
            $dude->Id,
            $dude->Location,
            $sourceCardId,
            true
        ));
        // skipTransitions: caller (stJobResolve) drives the state machine.
        $this->world->runEvents(true);
    }

    /**
     * Discard a Dude from play via a non-casualty card effect (e.g. Kidnappin' _24235).
     * Awards bounty to the opponent controller and discards attachments to owners' discards.
     */
    public function discardDudeFromPlayByEffect(Dude $dude, int $actingPlayerId, int $sourceCardId = 0): void
    {
        $this->awardBountyToPlayer($dude, $actingPlayerId);
        $this->discardAttachmentsToOwnersDiscard($dude);

        $ownerId = $dude->OwnerId > 0 ? $dude->OwnerId : (int) $dude->ControllerId;
        $this->world->queueEvent(EventFactory::createDudeDiscardedEvent(
            $ownerId,
            $dude->Id,
            $dude->Location,
            $sourceCardId,
            true
        ));
        // skipTransitions: caller (stJobResolve) drives the state machine.
        $this->world->runEvents(true);
    }

    /**
     * Move a Dude's bounty into $collectorPlayerId's stash when someone else controls it.
     */
    public function awardBountyToPlayer(Dude $dude, int $collectorPlayerId): void
    {
        $bounty = (int) $dude->Bounty;
        if ($bounty <= 0 || $collectorPlayerId <= 0) {
            return;
        }
        if ((int) $dude->ControllerId === $collectorPlayerId) {
            return;
        }

        $stash = $this->addGhostRockToStash($collectorPlayerId, $bounty);
        $players = $this->loadPlayersBasicInfos();
        $this->notifyAllPlayers(
            'bountyCollected',
            clienttranslate('${player_name} collects ${bounty} Ghost Rock bounty from ${card_inject_code} (Stash: ${stash})'),
            [
                'player_id' => $collectorPlayerId,
                'player_name' => $players[$collectorPlayerId]['player_name'] ?? '',
                'bounty' => $bounty,
                'stash' => $stash,
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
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
        $this->globals->set(Game::JOB_JOIN_BOOTED, '[]');

        // WHY: Leader joins without optional boot when the Job has no Boot cost (Mugging).
        $this->fireDudeJoinedPosse($leader->Id, $leaderPlayerId, 'leader', 'job');
        if ($this->openPending24093Window(Game::RESUME_24093_JOB_BEGIN)) {
            return;
        }

        $this->continueJobBeginAfterLeaderJoin();
    }

    /**
     * After the job leader auto-join (and any Ramiro choice), open formation.
     */
    public function continueJobBeginAfterLeaderJoin(): void
    {
        $leaderId = (int) $this->globals->get(Game::JOB_LEADER_ID, 0);
        $leader = $leaderId > 0 ? $this->getCardObjectFromDb($leaderId) : null;
        if (!$leader instanceof Dude || !$leader->isInPlay()) {
            $this->failJobAndAdvance();
            return;
        }
        $leaderPlayerId = (int) $leader->ControllerId;

        // WHY after the posse reset: card effects that add a forced member (Harry _24073
        // Gunslinger) must land in the list before empty join windows move the posse.
        $jobAction = $this->getActiveJobAction();
        if ($jobAction !== null) {
            $jobAction->onJobLeaderPosseStarted($this);
        }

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
                'leader_posse' => $this->getJobPosseIds(Game::JOB_LEADER_POSSE),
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
        $this->finishLeaderJobPosseFormation();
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
        $markId = (int) $this->globals->get(Game::JOB_MARK_ID, 0);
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
            // WHY: Harry _24073 can mark one of your own wanted dudes. The mark is the
            // job's target and must not also join the attacking posse.
            if ($markId > 0 && $dude->Id === $markId) {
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

    /**
     * @return list<int>
     */
    private function getJobJoinBootedIds(): array
    {
        $decoded = json_decode((string) $this->globals->get(Game::JOB_JOIN_BOOTED, '[]'), true);

        return is_array($decoded) ? array_values(array_map('intval', $decoded)) : [];
    }

    /**
     * @param list<int> $ids
     */
    private function setJobJoinBootedIds(array $ids): void
    {
        $this->globals->set(Game::JOB_JOIN_BOOTED, json_encode(array_values(array_unique($ids))));
    }

    /**
     * Take a Dude back out of the job posse (leader or opposing side) while it is still forming.
     *
     * The join boot is refunded (Dude unboots) when they booted to join. WHY moves are NOT
     * reverted: they already happened publicly and join Forced effects (Mahogany mill, etc.)
     * already fired; only the boot cost is undone, per the user's call. The job leader
     * cannot be removed — they are the Dude leading the job.
     */
    public function actLeaveJobPosse(int $dude_id): void
    {
        $this->checkAction('actLeaveJobPosse');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $side = (string) $this->globals->get(Game::JOB_FORMING_SIDE, 'leader') === 'mark' ? 'mark' : 'leader';
        $posseKey = $side === 'mark' ? Game::JOB_MARK_POSSE : Game::JOB_LEADER_POSSE;
        $leaderId = (int) $this->globals->get(Game::JOB_LEADER_ID, 0);
        $posse = $this->getJobPosseIds($posseKey);
        // The job leader can never be removed; the mark posse has no leader entry.
        if (($side === 'leader' && $dude_id === $leaderId) || !in_array($dude_id, $posse, true)) {
            throw new UserException(clienttranslate('That Dude cannot leave the job posse now'));
        }

        $dude = $this->getCardObjectFromDb($dude_id);
        if (!$dude instanceof Dude || (int) $dude->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude cannot leave the job posse now'));
        }
        // WHY: Tokens that joined by card text (Harry's Gunslinger) are not voluntary
        // joiners; pulling them out would leave a booted token stranded until job end.
        if ($dude->hasKeyword('Token')) {
            throw new UserException(clienttranslate('That Dude cannot leave the job posse now'));
        }

        $posse = array_values(array_filter($posse, static fn(int $id) => $id !== $dude_id));
        $this->setJobPosseIds($posseKey, $posse);

        $players = $this->loadPlayersBasicInfos();

        // Refund the join boot (only if this Dude booted to join).
        $joinBooted = $this->getJobJoinBootedIds();
        if (in_array($dude_id, $joinBooted, true)) {
            $this->setJobJoinBootedIds(
                array_values(array_filter($joinBooted, static fn(int $id) => $id !== $dude_id))
            );
            if ($dude->Booted) {
                // WHY persistDudeBooted: Hustings (_24110) reapplies if they unboot at home.
                $this->persistDudeBooted($dude, false);
                $this->notifyAllPlayers(
                    'cardUnbooted',
                    clienttranslate('${player_name} unboots ${card_inject_code}'),
                    [
                        'player_id' => $playerId,
                        'player_name' => $players[$playerId]['player_name'] ?? '',
                        'card_id' => $dude->Id,
                        'card_inject_code' => $dude->getInjectCode(),
                    ]
                );
            }
        }

        // WHY: Jacqueline (_24103) is a stud only because she joined the opposing (mark)
        // posse; leaving it before the shootout starts must revert her. Leader-side leaves
        // never touch it — she can't have been studded from that side.
        // WHY after the unboot refund: that block writes back the $dude loaded above, which
        // still carries her Condition — clearing earlier would be overwritten by it.
        if ($side === 'mark') {
            $this->unmarkDudeStudUntilShootoutEnd($dude_id);
        } else {
            $jobAction = $this->getActiveJobAction();
            if ($jobAction !== null) {
                $freshDude = $this->getCardObjectFromDb($dude_id);
                if ($freshDude instanceof Dude) {
                    $jobAction->onDudeLeftLeaderJobPosse($this, $freshDude);
                }
            }
        }

        $this->notifyAllPlayers(
            'jobPosseUpdated',
            $side === 'mark'
                ? clienttranslate('${player_name} removes ${card_inject_code} from the opposing posse')
                : clienttranslate('${player_name} removes ${card_inject_code} from the job posse'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? '',
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'side' => $side,
                'leader_posse' => $this->getJobPosseIds(Game::JOB_LEADER_POSSE),
                'mark_posse' => $this->getJobPosseIds(Game::JOB_MARK_POSSE),
            ]
        );

        // Re-enter the form state so args (posse / removable ids) refresh on the client.
        $this->gamestate->nextState('continue');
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
            // WHY persistDudeBooted: Hustings (_24110) lifts when this Dude boots at home.
            $this->persistDudeBooted($dude, true);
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
            // WHY: remember who paid the join boot so leaving the posse can refund it
            // (step 4 joiners never boot, and may already have been booted by something else).
            $this->setJobJoinBootedIds(array_merge($this->getJobJoinBootedIds(), [$dude->Id]));
        }

        // Step 3 joiners (adjacent to the mark) move to the mark as they join; steps 1–2
        // joiners are moved together when step 2 closes.
        if ((int) $this->globals->get(Game::JOB_FORM_STEP, 1) === 3) {
            $this->moveJobLeaderPosseDudeToMark(
                $dude,
                (string) $this->globals->get(Game::JOB_MARK_LOCATION, '')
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

        if ($this->openPending24093Window(Game::RESUME_24093_JOB_FORM_POSSE)) {
            return;
        }

        if ($this->openPendingReactWindow(Game::REACT_RESUME_JOB_FORM_POSSE)) {
            return;
        }

        // Re-enter the form state so joinable / posse args refresh (more joins or removals).
        $this->gamestate->nextState('continue');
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
        // WHY: same controller can lead and mark (Harry _24073 own wanted dude). A Dude
        // already in the leader posse cannot also join the opposing posse.
        if (in_array($dude->Id, $this->getJobPosseIds(Game::JOB_LEADER_POSSE), true)) {
            throw new UserException(clienttranslate('That Dude cannot join the opposing posse'));
        }

        $joinInfo = $this->getPosseJoinInfo($dude, $markLocation);
        if ($joinInfo === null) {
            throw new UserException(clienttranslate('That Dude cannot join the opposing posse'));
        }

        if ($joinInfo['needsBoot']) {
            // WHY persistDudeBooted: Hustings (_24110) lifts when this Dude boots at home.
            $this->persistDudeBooted($dude, true);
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
            // WHY: same refund-on-leave tracking as the leader side.
            $this->setJobJoinBootedIds(array_merge($this->getJobJoinBootedIds(), [$dude->Id]));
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

        if ($this->openPending24093Window(Game::RESUME_24093_JOB_FORM_POSSE)) {
            return;
        }

        if ($this->openPendingReactWindow(Game::REACT_RESUME_JOB_FORM_POSSE)) {
            return;
        }

        // Re-enter the form state so joinable / posse args refresh.
        $this->gamestate->nextState('continue');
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
            $jobAction = $this->getActiveJobAction();
            if ($jobAction !== null && !$jobAction->isJobLeaderPosseValid($this)) {
                foreach ($this->getJobLeaderJoinCandidates($playerId) as $candidate) {
                    $candDude = $this->getCardObjectFromDb((int) $candidate['dudeId']);
                    if ($candDude instanceof Dude && (int) $candDude->ModifiedBullets > 0) {
                        throw new UserException(
                            clienttranslate('Your posse must have more total bullets than the marked dude')
                        );
                    }
                }
            }
            $this->finishLeaderJobPosseFormation();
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
        $this->finishLeaderJobPosseFormation();
    }

    /**
     * Validate any job-specific leader posse requirement before offering opposition.
     * If the posse cannot satisfy the requirement (e.g. Kidnappin' _24235 bullets),
     * the job fails cleanly without soft-locking.
     */
    private function finishLeaderJobPosseFormation(): void
    {
        $jobAction = $this->getActiveJobAction();
        if ($jobAction !== null && !$jobAction->isJobLeaderPosseValid($this)) {
            $this->failJobAndAdvance();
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
            if (!$dude instanceof Dude) {
                continue;
            }
            $this->moveJobLeaderPosseDudeToMark($dude, $markLocation);
        }
        unset($playerId);
    }

    /**
     * Move one leader-posse Dude to the mark's location (no-op if already there).
     *
     * WHY a shared helper: rulebook step 3 ("adjacent to the mark's location may boot
     * to join the posse, and move to the mark's location") happens at join time, after
     * the bulk move that closes step 2. Booting without moving left those Dudes
     * sitting where they were when the shootout/job resolved at the mark.
     */
    private function moveJobLeaderPosseDudeToMark(Dude $dude, string $markLocation): void
    {
        if ($markLocation === '' || $dude->Location === $markLocation) {
            return;
        }

        $from = $dude->Location;
        $controllerId = (int) $dude->ControllerId;
        $locationArg = $this->parseDeedIdFromLocation($markLocation) ?? $controllerId;
        $this->moveCard($dude->Id, $markLocation, $locationArg, $dude);
        $this->notifyAllPlayers(
            'moveDude',
            clienttranslate('${card_inject_code} moves to the mark\'s location'),
            [
                'player_id' => $controllerId,
                'player_name' => $this->loadPlayersBasicInfos()[$controllerId]['player_name'] ?? '',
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
        // WHY before shootoutStarted: Bowie Knife shutoff reads the opposing posse.
        $this->refreshConditionalGoodsAttachmentBonuses();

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
                // WHY: Job-form joins may have set Stud-until-end before SHOOTOUT_ACTIVE
                // (panel notify no-op'd then). Ship overrides in-band so the panel opens
                // already showing Stud instead of relying on a follow-up notif.
                'all_draw_round' => (int) $this->globals->get(Game::SHOOTOUT_ALL_DRAW_ROUND, 0) === 1,
                'bullet_types' => $this->getShootoutPanelBulletTypeOverrides(),
            ]
        );

        // WHY: Cards with "When a shootout starts, ..." (e.g. Sherman Mortgage _24124)
        // react on opposed Job shootouts too, not only call-outs.
        $this->world->queueEvent(
            EventFactory::createShootoutStartedEvent($location, $leaderPlayerId, $markPlayerId, true)
        );
        $this->world->runEvents(true);

        if ($this->openPendingReactWindow(Game::REACT_RESUME_JOB_SHOOTOUT_BEGIN)) {
            return;
        }

        if ($this->endShootoutIfAnyPosseEmpty()) {
            return;
        }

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
            // WHY first: "when a job succeeds" reactions and the log line must precede the
            // posse going home and the Job's own "If successful" text.
            $this->announceJobSuccess($leaderPlayerId);

            foreach ($this->getJobPosseIds(Game::JOB_LEADER_POSSE) as $dudeId) {
                $dude = $this->getCardObjectFromDb($dudeId);
                if (!$dude instanceof Dude) {
                    continue;
                }
                // WHY: Gunslinger tokens leave the game when the job ends (clearJobState).
                // Sending them home first would log a pointless home trip.
                if ($dude->hasKeyword('Token')) {
                    continue;
                }
                $this->sendDudeHomeBooted($dude, clienttranslate('returns home after the job'));
            }

            // WHY: any Job Action (hand Mugging, in-play Dude Jobs) owns its printed
            // "If successful" text; the base CardAction default just finishes the job.
            $action = $this->getActiveJobAction();
            if ($action !== null && $action->isJob()) {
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
        $this->clearJobState();
        if ($leaderPlayerId > 0) {
            $this->gamestate->changeActivePlayer($leaderPlayerId);
        }
        $this->advanceHighNoonAfterPlay();
    }

    /**
     * Hand Action card goes to its owner's discard pile as soon as it is paid for and
     * announced. WHY: DT2e 4.8 — the card is played from hand on announce; the effect
     * (Job posse, shootout, etc.) resolves from the Action's ability, not from the card
     * sitting in hand. Keeping it in hand until resolution also left it visible and
     * clickable in the hand during the Job. Job state reads the card by JOB_CARD_ID,
     * which does not depend on its location.
     * Logged ("discards X") so every discard is visible; it follows the "plays X" line.
     */
    public function discardPlayedHandAction(Card $card, int $playerId): void
    {
        if ($playerId <= 0) {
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

    /**
     * DT2e Jobs step 1: announce the Job ability — game log line + EventJobAnnounced.
     * WHY queue only (no runEvents here): callers drain the queue once right after, with
     * EventActionTriggered behind it (FIFO), so the announce event runs before the mark
     * transition. Any future Job entry (printed Dude/Deed Jobs) must call this too.
     */
    public function announceJob(int $playerId, int $leaderId, Card $jobCard, string $actionId): void
    {
        $players = $this->loadPlayersBasicInfos();
        $this->notifyAllPlayers(
            'jobAnnounced',
            clienttranslate('${player_name} announces the job ${job_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? '',
                'card_id' => $jobCard->Id,
                'job_inject_code' => $jobCard->getInjectCode(),
                // Hand Jobs: opponents have never seen the card — hydrate hover.
                'card' => $jobCard->getPropertyArray($this),
                'leader_dude_id' => $leaderId,
                'action_id' => $actionId,
            ]
        );

        $this->world->queueEvent(
            EventFactory::createJobAnnouncedEvent($playerId, $leaderId, $jobCard->Id, $actionId)
        );
    }

    /**
     * A Job succeeded (unopposed, or the leader's posse won the shootout): game log line
     * + EventJobSucceeded, drained immediately.
     * WHY drain here (unlike announceJob): the next steps (posse home booted, the Job's
     * success text) mutate the board, so reactions to the success must resolve before
     * them. skipTransitions: stJobResolve drives the state machine itself.
     * WHY inject code when the card is known: hand Jobs are in the discard by now, but
     * the log badge hover still resolves it through its property array.
     */
    public function announceJobSuccess(int $leaderPlayerId): void
    {
        $leaderId = (int) $this->globals->get(Game::JOB_LEADER_ID, 0);
        $markId = (int) $this->globals->get(Game::JOB_MARK_ID, 0);
        $cardId = (int) $this->globals->get(Game::JOB_CARD_ID, 0);
        $actionId = (string) $this->globals->get(Game::JOB_ACTION_ID, '');
        $jobCard = $cardId > 0 ? $this->getCardObjectFromDb($cardId) : null;
        $players = $this->loadPlayersBasicInfos();

        $args = [
            'player_id' => $leaderPlayerId,
            'player_name' => $players[$leaderPlayerId]['player_name'] ?? '',
            'leader_dude_id' => $leaderId,
            'mark_dude_id' => $markId,
            'action_id' => $actionId,
        ];
        if ($jobCard instanceof Card) {
            $args['card_id'] = $jobCard->Id;
            $args['job_inject_code'] = $jobCard->getInjectCode();
            $args['card'] = $jobCard->getPropertyArray($this);
            $message = clienttranslate('${player_name}\'s job ${job_inject_code} succeeds');
        } else {
            $message = clienttranslate('${player_name}\'s job succeeds');
        }

        $this->notifyAllPlayers('jobSucceeded', $message, $args);

        $this->world->queueEvent(
            EventFactory::createJobSucceededEvent($leaderPlayerId, $leaderId, $markId, $cardId, $actionId)
        );
        $this->world->runEvents(true);
    }

    /**
     * Public announcement that a Dude was chosen to lead the Job (log + leader icon).
     * WHY: The leader is picked before JOB_ACTIVE (Actin' leader pick), so the client
     * needs its own notify to paint the icon; gamedatas.jobLeaderId covers reconnect.
     * Rulebook: the leader is a table-visible role (boots / posse / shootout tie-breaks).
     * Any future Job entry path (printed dude/deed Jobs) must call this once it sets
     * Game::JOB_LEADER_ID.
     */
    public function announceJobLeader(Dude $leader, int $playerId, ?Card $jobCard = null): void
    {
        $players = $this->loadPlayersBasicInfos();
        $args = [
            'player_id' => $playerId,
            'player_name' => $players[$playerId]['player_name'] ?? '',
            'card_id' => $leader->Id,
            'card_inject_code' => $leader->getInjectCode(),
            'card' => $leader->getPropertyArray($this),
            'leader_dude_id' => $leader->Id,
        ];
        if ($jobCard !== null) {
            $args['job_inject_code'] = $jobCard->getInjectCode();
            $message = clienttranslate('${player_name} chooses ${card_inject_code} to lead ${job_inject_code}');
        } else {
            $message = clienttranslate('${player_name} chooses ${card_inject_code} to lead the job');
        }

        $this->notifyAllPlayers('jobLeaderChosen', $message, $args);
    }

    /**
     * Paint the crosshair icon on the Dude chosen as the Job's mark.
     * WHY silent (no log line): the card's own Action already logs "X marks Y" with the
     * card-specific wording; this notify only drives the client icon. The mark is picked
     * before JOB_ACTIVE, so clients can't derive it from state; gamedatas.jobMarkId
     * covers reconnect. Any future Job that sets Game::JOB_MARK_ID must call this.
     */
    public function announceJobMark(Dude $mark): void
    {
        $this->notifyAllPlayers(
            'jobMarkChosen',
            '',
            [
                'card_id' => $mark->Id,
                'mark_dude_id' => $mark->Id,
                // Hydrate hover: the marked Dude is usually already on the board, but be safe.
                'card' => $mark->getPropertyArray($this),
            ]
        );
    }

    public function clearJobState(): void
    {
        // WHY: "until the end of the shootout" — if the Job ends with no shootout ever
        // started (posse abandoned / cancelled), a stud flag set during job formation
        // would otherwise leak into the next shootout. Active shootouts clear themselves.
        if ((int) $this->globals->get(Game::SHOOTOUT_ACTIVE, 0) !== 1) {
            $this->clearStudUntilShootoutEnd();
            // WHY: Gunslinger printed text removes the token after a shootout. Harry
            // _24073 can finish a job with no shootout (unopposed success / abandoned
            // form), so leftover in-play Gunslingers must leave here too.
            $this->removeInPlayGunslingerTokens();
        }

        $previousLeaderId = (int) $this->globals->get(Game::JOB_LEADER_ID, 0);
        if ($previousLeaderId > 0) {
            // WHY: Silent notify — clients drop the leader icon; the job-fails / success
            // log lines already tell the story.
            $this->notifyAllPlayers(
                'jobLeaderCleared',
                '',
                ['leader_dude_id' => $previousLeaderId]
            );
        }

        $previousMarkId = (int) $this->globals->get(Game::JOB_MARK_ID, 0);
        if ($previousMarkId > 0) {
            // WHY: Silent notify — clients drop the crosshair icon.
            $this->notifyAllPlayers(
                'jobMarkCleared',
                '',
                ['mark_dude_id' => $previousMarkId]
            );
        }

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
        $this->globals->set(Game::JOB_JOIN_BOOTED, '[]');
        $this->globals->set(Game::CHOSEN_ACTION, '');
    }

    /**
     * Remove every in-play Gunslinger token (_24261) from the game.
     * Used when a Job ends without a shootout; shootout end already fires EventShootoutEnded.
     */
    public function removeInPlayGunslingerTokens(): void
    {
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ($dude->Code !== '24261') {
                continue;
            }
            $fromLocation = (string) $dude->Location;
            if (!$this->isValidPlayLocation($fromLocation)) {
                continue;
            }
            $this->moveCard($dude->Id, 'removed', 0, $dude);
            $this->refreshDeedControlAfterMove($fromLocation, 'removed');
            $this->notifyAllPlayers(
                'tokenRemovedFromGame',
                clienttranslate('${card_inject_code} is removed from the game'),
                [
                    'card_id' => $dude->Id,
                    'card_inject_code' => $dude->getInjectCode(),
                    'from_location' => $fromLocation,
                ]
            );
        }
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
            // Everyone but the job leader may be taken back out of the posse.
            // Tokens that joined by card text stay until the job ends.
            'removableDudeIds' => array_values(array_filter(
                $this->getJobPosseIds(Game::JOB_LEADER_POSSE),
                function (int $id): bool {
                    if ($id === (int) $this->globals->get(Game::JOB_LEADER_ID, 0)) {
                        return false;
                    }
                    $dude = $this->getCardObjectFromDb($id);
                    return !($dude instanceof Dude && $dude->hasKeyword('Token'));
                }
            )),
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
        $leaderPosse = array_fill_keys($this->getJobPosseIds(Game::JOB_LEADER_POSSE), true);
        $joinable = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if (isset($inPosse[$dude->Id]) || isset($leaderPosse[$dude->Id])) {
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
            // Every opposing joiner may be taken back out (the mark Dude is added only when
            // the opposition closes, so there is no protected member here).
            'removableDudeIds' => $posse,
        ];
    }
}
