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
 * ShootoutTrait.php
 *
 * DT2e 4.9 Call Out a Dude + shootout posse formation / round resolution.
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\dt2\_24093;

trait ShootoutTrait
{
    /**
     * Enter DT2e 4.9 Call Out — only if an unbooted Dude has a legal mark.
     */
    public function actCallOutDude(): void
    {
        $this->checkAction('actCallOutDude');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($this->getCallOutLeadersForPlayer($playerId) === []) {
            throw new UserException(clienttranslate('You have no Dude that can call out an opponent'));
        }

        $this->globals->set(Game::CALL_OUT_LEADER_ID, 0);
        $this->globals->set(Game::CALL_OUT_MARK_ID, 0);
        $this->gamestate->nextState('callOut');
    }

    /**
     * DT2e 4.9 — lock in the unbooted leader Dude, then pick a mark.
     */
    public function actSelectCallOutLeader(int $dude_id): void
    {
        $this->checkAction('actSelectCallOutLeader');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($dude_id <= 0) {
            throw new UserException(clienttranslate('Choose a Dude to call out with'));
        }

        $leader = $this->getCardObjectFromDb($dude_id);
        if (!$leader instanceof Dude || (int) $leader->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude is not yours to call out with'));
        }
        if ($leader->Booted) {
            throw new UserException(clienttranslate('A booted Dude cannot issue a callout'));
        }
        if (!$this->isValidPlayLocation($leader->Location)) {
            throw new UserException(clienttranslate('That Dude is not in play'));
        }
        if ($this->getCallOutMarksForLeader($leader) === []) {
            throw new UserException(clienttranslate('That Dude has no legal mark at their location'));
        }

        $this->globals->set(Game::CALL_OUT_LEADER_ID, $dude_id);
        $this->globals->set(Game::CALL_OUT_MARK_ID, 0);
        $this->gamestate->nextState('selectMark');
    }

    /**
     * DT2e 4.9 — issue the callout; mark responds (or auto-accepts if booted).
     */
    public function actSelectCallOutMark(int $dude_id): void
    {
        $this->checkAction('actSelectCallOutMark');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $leaderId = (int) $this->globals->get(Game::CALL_OUT_LEADER_ID, 0);
        if ($leaderId <= 0) {
            throw new UserException(clienttranslate('Choose a Dude to call out with'));
        }

        $leader = $this->getCardObjectFromDb($leaderId);
        if (!$leader instanceof Dude || (int) $leader->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude is not yours to call out with'));
        }
        if ($leader->Booted) {
            throw new UserException(clienttranslate('A booted Dude cannot issue a callout'));
        }

        if ($dude_id <= 0) {
            throw new UserException(clienttranslate('Choose a Dude to call out'));
        }

        $mark = $this->getCardObjectFromDb($dude_id);
        if (!$this->isLegalCallOutMark($leader, $mark)) {
            throw new UserException(clienttranslate('That Dude is not a legal mark'));
        }

        $this->globals->set(Game::CALL_OUT_MARK_ID, $dude_id);

        $this->announceCallOutIssued($leader, $mark, $playerId);

        // WHY: Booted marks cannot refuse — skip the respond step.
        if ($mark->Booted) {
            $this->gamestate->nextState('accept');
            return;
        }

        $markControllerId = (int) $mark->ControllerId;
        $this->gamestate->changeActivePlayer($markControllerId);
        // WHY: Accept/refuse callout is a major decision — bank time for the mark's controller.
        $this->giveExtraTime($markControllerId);
        $this->gamestate->nextState('respond');
    }

    /**
     * DT2e 4.9 — mark accepts → shootout begins.
     */
    public function actAcceptCallOut(): void
    {
        $this->checkAction('actAcceptCallOut');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $markId = (int) $this->globals->get(Game::CALL_OUT_MARK_ID, 0);
        $mark = $markId > 0 ? $this->getCardObjectFromDb($markId) : null;
        if (!$mark instanceof Dude || (int) $mark->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('You are not the mark of this callout'));
        }

        $players = $this->loadPlayersBasicInfos();
        $this->notifyAllPlayers(
            'callOutAccepted',
            clienttranslate('${player_name} accepts the callout'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? $this->getActivePlayerName(),
                'mark_id' => $mark->Id,
                'mark_inject_code' => $mark->getInjectCode(),
            ]
        );

        $this->gamestate->nextState('accept');
    }

    /**
     * DT2e 4.9 — mark refuses → boots and runs home; Noon play ends.
     */
    public function actRefuseCallOut(): void
    {
        $this->checkAction('actRefuseCallOut');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $markId = (int) $this->globals->get(Game::CALL_OUT_MARK_ID, 0);
        $mark = $markId > 0 ? $this->getCardObjectFromDb($markId) : null;
        if (!$mark instanceof Dude || (int) $mark->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('You are not the mark of this callout'));
        }
        if ($mark->Booted) {
            throw new UserException(clienttranslate('A booted Dude cannot refuse a callout'));
        }

        $leaderId = (int) $this->globals->get(Game::CALL_OUT_LEADER_ID, 0);
        $leader = $leaderId > 0 ? $this->getCardObjectFromDb($leaderId) : null;
        $callerId = $leader instanceof Dude ? (int) $leader->ControllerId : 0;

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();
        $from = $mark->Location;
        $home = $this->getPlayerHomeName($playerId);

        // WHY persistDudeBooted: Hustings (_24110) lifts if the mark boots at home.
        $this->persistDudeBooted($mark, true);
        $this->notifyAllPlayers(
            'cardBooted',
            clienttranslate('${player_name} boots ${card_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $mark->Id,
                'card_inject_code' => $mark->getInjectCode(),
            ]
        );

        if ($from !== $home) {
            $this->moveCard($mark->Id, $home, $playerId, $mark);
            $props = $mark->getPropertyArray($this);
            $this->notifyAllPlayers(
                'moveDude',
                clienttranslate('${player_name} refuses the callout; ${card_inject_code} runs home'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'card_id' => $mark->Id,
                    'card_inject_code' => $mark->getInjectCode(),
                    'destination' => clienttranslate('home'),
                    'i18n' => ['destination'],
                    'from_location' => $from,
                    'to_location' => $home,
                    'booted' => true,
                    'dude' => $props,
                ]
            );
            $this->refreshDeedControlAfterMove($from, $home);
        } else {
            $this->notifyAllPlayers(
                'callOutRefused',
                clienttranslate('${player_name} refuses the callout; ${card_inject_code} boots at home'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'card_id' => $mark->Id,
                    'card_inject_code' => $mark->getInjectCode(),
                    'dude' => $mark->getPropertyArray($this),
                ]
            );
        }

        $this->clearCallOutStaging();
        if ($callerId > 0) {
            $this->gamestate->changeActivePlayer($callerId);
        }
        $this->advanceHighNoonAfterPlay();
    }

    /**
     * SHOOTOUT_BEGIN — seed posses with leader + mark, apply Private bounty, show panel.
     */
    public function stShootoutBegin(): void
    {
        $leaderId = (int) $this->globals->get(Game::CALL_OUT_LEADER_ID, 0);
        $markId = (int) $this->globals->get(Game::CALL_OUT_MARK_ID, 0);
        $leader = $leaderId > 0 ? $this->getCardObjectFromDb($leaderId) : null;
        $mark = $markId > 0 ? $this->getCardObjectFromDb($markId) : null;
        if (!$leader instanceof Dude || !$mark instanceof Dude) {
            throw new \Bga\GameFramework\SystemException('Shootout begin missing leader or mark');
        }

        // WHY before posse seeding: a card-effect callout may move the leader to the mark's location.
        $this->applyCardEffectCallOutLeaderMove($leader, $mark);
        $leader = $this->getCardObjectFromDb($leaderId);
        if (!$leader instanceof Dude) {
            throw new \Bga\GameFramework\SystemException('Shootout begin missing leader after callout');
        }

        $leaderPlayerId = (int) $leader->ControllerId;
        $markPlayerId = (int) $mark->ControllerId;
        $location = $mark->Location;

        $this->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $this->globals->set(Game::SHOOTOUT_LOCATION, $location);
        $this->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, $leaderPlayerId);
        $this->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, $markPlayerId);
        $this->globals->set(Game::SHOOTOUT_LEADER_DUDE_ID, $leader->Id);
        $this->globals->set(Game::SHOOTOUT_MARK_DUDE_ID, $mark->Id);
        $this->globals->set(Game::SHOOTOUT_CALLER_PLAYER_ID, $leaderPlayerId);
        $this->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $this->globals->set(Game::SHOOTOUT_FORMING_SIDE, 'leader');
        $this->setPosseIds(Game::SHOOTOUT_LEADER_POSSE, [$leader->Id]);
        $this->setPosseIds(Game::SHOOTOUT_MARK_POSSE, [$mark->Id]);
        // WHY before shootoutStarted: Bowie Knife shutoff reads the opposing posse.
        $this->refreshConditionalGoodsAttachmentBonuses();

        // WHY: Getting into a shootout at a Private location you don't own → +1 bounty.
        $this->applyPrivateShootoutBounty($leader, $location);
        $this->applyPrivateShootoutBounty($mark, $location);

        // WHY: Leader + mark auto-join their posses (DT2e) — fire before the panel so
        // join-triggered mills (Mahogany) land in the log ahead of "shootout begins".
        $this->fireDudeJoinedPosse($leader->Id, $leaderPlayerId, 'leader');
        if ($this->openPending24093Window(Game::RESUME_24093_SHOOTOUT_BEGIN_AFTER_LEADER)) {
            return;
        }
        if ($this->endShootoutIfAnyPosseEmpty()) {
            return;
        }

        $this->continueShootoutBeginAfterLeaderJoin();
    }

    /**
     * After the leader auto-join (and any Ramiro choice), auto-join the mark.
     *
     * @param 'end'|'shootoutEnd' $endTransition Resume hubs use shootoutEnd.
     */
    public function continueShootoutBeginAfterLeaderJoin(string $endTransition = 'end'): void
    {
        if ($this->endShootoutIfAnyPosseEmpty($endTransition)) {
            return;
        }

        $markId = (int) $this->globals->get(Game::SHOOTOUT_MARK_DUDE_ID, 0);
        $mark = $markId > 0 ? $this->getCardObjectFromDb($markId) : null;
        if (!$mark instanceof Dude) {
            throw new \Bga\GameFramework\SystemException('Shootout begin missing mark');
        }
        $markPlayerId = (int) $mark->ControllerId;

        $this->fireDudeJoinedPosse($mark->Id, $markPlayerId, 'mark');
        if ($this->openPending24093Window(Game::RESUME_24093_SHOOTOUT_BEGIN_AFTER_MARK)) {
            return;
        }

        $this->finishShootoutBeginAfterMarkJoin($endTransition);
    }

    /**
     * After both auto-joins, open the shootout panel and form-posse window.
     *
     * @param 'end'|'shootoutEnd' $endTransition Resume hubs use shootoutEnd.
     */
    public function finishShootoutBeginAfterMarkJoin(string $endTransition = 'end'): void
    {
        if ($this->endShootoutIfAnyPosseEmpty($endTransition)) {
            return;
        }

        $leaderId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_DUDE_ID, 0);
        $markId = (int) $this->globals->get(Game::SHOOTOUT_MARK_DUDE_ID, 0);
        $leader = $leaderId > 0 ? $this->getCardObjectFromDb($leaderId) : null;
        $mark = $markId > 0 ? $this->getCardObjectFromDb($markId) : null;
        if (!$leader instanceof Dude || !$mark instanceof Dude) {
            throw new \Bga\GameFramework\SystemException('Shootout begin missing leader or mark');
        }

        $leaderPlayerId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markPlayerId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        $location = (string) $this->globals->get(Game::SHOOTOUT_LOCATION, '');

        $players = $this->loadPlayersBasicInfos();
        $locDesc = $this->describePublicPlayLocation($location);
        $this->notifyAllPlayers(
            'shootoutStarted',
            clienttranslate('A shootout begins at ${location}!'),
            [
                'i18n' => ['location'],
                'location' => $this->getPublicPlayLocationNotifyArg($location),
                'locationLabel' => $locDesc['label'],
                'locationHomePlayerId' => $locDesc['homePlayerId'],
                'locationHomePlayerName' => $locDesc['homePlayerName'],
                'shootout_location' => $location,
                'leader_player_id' => $leaderPlayerId,
                'mark_player_id' => $markPlayerId,
                'leader_dude_id' => $leader->Id,
                'mark_dude_id' => $mark->Id,
                'leader_player_name' => $players[$leaderPlayerId]['player_name'] ?? '',
                'mark_player_name' => $players[$markPlayerId]['player_name'] ?? '',
                'leader_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE)
                ),
                'mark_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE)
                ),
                'leader' => $leader->getPropertyArray($this),
                'mark' => $mark->getPropertyArray($this),
                'job' => false,
                'jobTitle' => '',
                'jobCard' => null,
                // WHY: Auto-join (Jacqueline mark Stud) fires before this notif, so its
                // shootoutPanelBulletTypes arrives first and notif_shootoutStarted rebuilds
                // gamedatas.shootout from scratch — ship current overrides in-band.
                'all_draw_round' => (int) $this->globals->get(Game::SHOOTOUT_ALL_DRAW_ROUND, 0) === 1,
                'bullet_types' => $this->getShootoutPanelBulletTypeOverrides(),
            ]
        );

        // WHY: Cards with "When a shootout starts, ..." (e.g. Sherman Mortgage _24124)
        // react via World events so boot/hand-cost sync drains cleanly.
        $this->world->queueEvent(
            EventFactory::createShootoutStartedEvent($location, $leaderPlayerId, $markPlayerId, false)
        );
        $this->world->runEvents(true);

        if ($this->openPendingReactWindow(Game::REACT_RESUME_SHOOTOUT_BEGIN)) {
            return;
        }
        if ($this->endShootoutIfAnyPosseEmpty($endTransition)) {
            return;
        }

        $this->gamestate->changeActivePlayer($leaderPlayerId);
        // WHY: Forming posse opens a major shootout decision window for the leader.
        $this->giveExtraTime($leaderPlayerId);
        // WHY named: this finish also runs from JOIN_POSSE_24093_RESUME after a
        // Ramiro choice, and that hub cannot use the SHOOTOUT_BEGIN empty transition.
        $this->gamestate->nextState('shootoutFormLeader');
    }

    /**
     * Join one eligible Dude into the active side's posse (at or adjacent to the shootout).
     */
    public function actJoinPosse(int $dude_id): void
    {
        $this->checkAction('actJoinPosse');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $side = $this->getActivePosseSide($playerId);
        if ($side === null) {
            throw new UserException(clienttranslate('It is not your turn to form a posse'));
        }

        if ($dude_id <= 0) {
            throw new UserException(clienttranslate('Choose a Dude to join the posse'));
        }

        $dude = $this->getCardObjectFromDb($dude_id);
        if (!$dude instanceof Dude || (int) $dude->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude is not yours to join the posse'));
        }

        $posseKey = $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE;
        $posse = $this->getPosseIds($posseKey);
        if (in_array($dude->Id, $posse, true)) {
            throw new UserException(clienttranslate('That Dude is already in the posse'));
        }

        $shootoutLocation = (string) $this->globals->get(Game::SHOOTOUT_LOCATION, '');
        $joinInfo = $this->getPosseJoinInfo($dude, $shootoutLocation);
        if ($joinInfo === null) {
            throw new UserException(clienttranslate('That Dude cannot join this posse'));
        }

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();
        $from = $dude->Location;

        if ($joinInfo['needsBoot']) {
            // WHY persistDudeBooted: Hustings (_24110) lifts when this Dude boots at home.
            $this->persistDudeBooted($dude, true);
            $joinBooted = $this->getPosseIds(Game::SHOOTOUT_JOIN_BOOTED_IDS);
            if (!in_array($dude->Id, $joinBooted, true)) {
                $joinBooted[] = $dude->Id;
                $this->setPosseIds(Game::SHOOTOUT_JOIN_BOOTED_IDS, $joinBooted);
            }
            $this->notifyAllPlayers(
                'cardBooted',
                clienttranslate('${player_name} boots ${card_inject_code} to join the posse'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'card_id' => $dude->Id,
                    'card_inject_code' => $dude->getInjectCode(),
                ]
            );
        }

        if ($from !== $shootoutLocation) {
            $locationArg = $this->parseDeedIdFromLocation($shootoutLocation) ?? $playerId;
            $this->moveCard($dude->Id, $shootoutLocation, $locationArg, $dude);
            $props = $dude->getPropertyArray($this);
            $deedId = $this->parseDeedIdFromLocation($shootoutLocation);
            if ($deedId !== null) {
                $props['deedId'] = $deedId;
            }
            $destArgs = [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'destination' => $this->getPlayLocationLabel($shootoutLocation, $playerId),
                'from_location' => $from,
                'to_location' => $shootoutLocation,
                'booted' => $dude->Booted,
                'dude' => $props,
            ];
            if ($deedId !== null) {
                $destDeed = $this->getCardObjectFromDb($deedId);
                if ($destDeed instanceof Deed) {
                    $destArgs['destination'] = $destDeed->getInjectCode();
                } else {
                    $destArgs['i18n'] = ['destination'];
                }
            } else {
                $destArgs['i18n'] = ['destination'];
            }
            $this->notifyAllPlayers(
                'moveDude',
                clienttranslate('${player_name} moves ${card_inject_code} into the shootout'),
                $destArgs
            );
            $this->refreshDeedControlAfterMove($from, $shootoutLocation);
        }

        $this->applyPrivateShootoutBounty($dude, $shootoutLocation);

        $posse[] = $dude->Id;
        $this->setPosseIds($posseKey, $posse);

        $this->notifyAllPlayers(
            'posseJoined',
            clienttranslate('${player_name} adds ${card_inject_code} to their posse'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'side' => $side,
                'dude' => $dude->getPropertyArray($this),
                'leader_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE)
                ),
                'mark_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE)
                ),
            ]
        );

        // WHY: Join-triggered card abilities (Mahogany mill, Irving GR, …) run after
        // the posse list + public join notif so clients see the join first.
        $this->fireDudeJoinedPosse($dude->Id, $playerId, $side);

        if ($this->openPending24093Window(Game::RESUME_24093_SHOOTOUT_FORM_POSSE)) {
            return;
        }

        if ($this->openPendingReactWindow(Game::REACT_RESUME_SHOOTOUT_FORM_POSSE)) {
            return;
        }
        if ($this->endShootoutIfAnyPosseEmpty()) {
            return;
        }

        // Stay in the same form-posse state so more dudes can join.
        $this->gamestate->nextState('join');
    }

    /**
     * Remove a previously added Dude from the active side's posse while still forming it.
     *
     * Mirrors `JobTrait::actLeaveJobPosse`: the shootout leader / mark cannot be removed,
     * and a join boot is refunded (Dude unboots) when they booted specifically to join.
     */
    public function actLeavePosse(int $dude_id): void
    {
        $this->checkAction('actLeavePosse');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $side = $this->getActivePosseSide($playerId);
        if ($side === null) {
            throw new UserException(clienttranslate('It is not your turn to form a posse'));
        }

        $posseKey = $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE;
        $lockedId = (int) $this->globals->get(
            $side === 'leader' ? Game::SHOOTOUT_LEADER_DUDE_ID : Game::SHOOTOUT_MARK_DUDE_ID,
            0
        );
        $posse = $this->getPosseIds($posseKey);
        if ($dude_id <= 0 || $dude_id === $lockedId || !in_array($dude_id, $posse, true)) {
            throw new UserException(clienttranslate('That Dude cannot leave the posse now'));
        }

        $dude = $this->getCardObjectFromDb($dude_id);
        if (!$dude instanceof Dude || (int) $dude->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Dude cannot leave the posse now'));
        }

        $posse = array_values(array_filter($posse, static fn(int $id): bool => $id !== $dude_id));
        $this->setPosseIds($posseKey, $posse);

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();

        $joinBooted = $this->getPosseIds(Game::SHOOTOUT_JOIN_BOOTED_IDS);
        if (in_array($dude_id, $joinBooted, true)) {
            $this->setPosseIds(
                Game::SHOOTOUT_JOIN_BOOTED_IDS,
                array_values(array_filter($joinBooted, static fn(int $id): bool => $id !== $dude_id))
            );
            if ($dude->Booted) {
                // WHY persistDudeBooted: Hustings (_24110) reapplies if they unboot at home.
                $this->persistDudeBooted($dude, false);
                $this->notifyAllPlayers(
                    'cardUnbooted',
                    clienttranslate('${player_name} unboots ${card_inject_code}'),
                    [
                        'player_id' => $playerId,
                        'player_name' => $playerName,
                        'card_id' => $dude->Id,
                        'card_inject_code' => $dude->getInjectCode(),
                    ]
                );
            }
        }

        $this->notifyAllPlayers(
            'posseLeft',
            clienttranslate('${player_name} removes ${card_inject_code} from their posse'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'side' => $side,
                'dude' => $dude->getPropertyArray($this),
                'leader_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE)
                ),
                'mark_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE)
                ),
            ]
        );

        $this->gamestate->nextState('join');
    }

    /**
     * Finish forming the active side's posse.
     */
    public function actDoneFormingPosse(): void
    {
        $this->checkAction('actDoneFormingPosse');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $side = $this->getActivePosseSide($playerId);
        if ($side === null) {
            throw new UserException(clienttranslate('It is not your turn to form a posse'));
        }

        $players = $this->loadPlayersBasicInfos();
        $this->notifyAllPlayers(
            'posseFormed',
            clienttranslate('${player_name} finishes forming their posse'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? $this->getActivePlayerName(),
                'side' => $side,
                'leader_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE)
                ),
                'mark_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE)
                ),
            ]
        );

        // WHY: 7s stDuelNextPlayer pattern — bank for the player finishing this posse step.
        $this->giveExtraTime($playerId);

        if ($this->endShootoutIfAnyPosseEmpty()) {
            return;
        }

        if ($side === 'leader') {
            $markPlayerId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
            $this->globals->set(Game::SHOOTOUT_FORMING_SIDE, 'mark');
            $this->gamestate->changeActivePlayer($markPlayerId);
            $this->giveExtraTime($markPlayerId);
            $this->gamestate->nextState('markPosse');
            return;
        }

        $this->globals->set(Game::SHOOTOUT_FORMING_SIDE, '');
        $dealerId = (int) $this->globals->get(Game::DEALER, 0);
        if ($dealerId > 0) {
            $this->gamestate->changeActivePlayer($dealerId);
            $this->giveExtraTime($dealerId);
        }
        $this->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $this->gamestate->nextState('plays');
    }

    /**
     * Game-state gate before SHOOTOUT_PLAYS: auto-pass any active player who has no
     * available Shootout plays. Runs in a type="game" state so activeNextPlayer()
     * settles before BGA sends the activeplayer state change to clients.
     */
    public function stShootoutPlaysCheck(): void
    {
        if ($this->endShootoutIfAnyPosseEmpty()) {
            return;
        }

        $playerCount = count($this->loadPlayersBasicInfos());
        if ($playerCount <= 0) {
            if ($this->endShootoutIfAnyPosseEmpty()) {
                return;
            }
            $this->beginChooseShooters();
            $this->gamestate->nextState('done');
            return;
        }

        while (true) {
            $activeId = (int) $this->getActivePlayerId();
            if (!empty($this->getAvailableShootoutActionsForPlayer($activeId))) {
                $this->gamestate->nextState('play');
                return;
            }

            $passCount = (int) $this->globals->get(Game::SHOOTOUT_PASS_COUNT, 0) + 1;
            $this->globals->set(Game::SHOOTOUT_PASS_COUNT, $passCount);
            if ($passCount >= $playerCount) {
                if ($this->endShootoutIfAnyPosseEmpty()) {
                    return;
                }
                $this->beginChooseShooters();
                $this->gamestate->nextState('done');
                return;
            }

            $this->activeNextPlayer();
        }
    }

    /**
     * Pass on Shootout plays. Sequential passes from every player → choose shooters.
     */
    public function actShootoutPass(): void
    {
        $this->checkAction('actShootoutPass');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $this->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} passes on Shootout plays'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getActivePlayerName(),
            ]
        );

        $passCount = (int) $this->globals->get(Game::SHOOTOUT_PASS_COUNT, 0) + 1;
        $this->globals->set(Game::SHOOTOUT_PASS_COUNT, $passCount);
        $playerCount = count($this->loadPlayersBasicInfos());
        if ($passCount >= $playerCount) {
            if ($this->endShootoutIfAnyPosseEmpty()) {
                return;
            }
            $this->beginChooseShooters();
            $this->gamestate->nextState('done');
            return;
        }

        // WHY: Shootout plays hub — bank for the passer before the next player's window.
        $this->giveExtraTime($playerId);
        $this->activeNextPlayer();
        $this->gamestate->nextState('next');
    }

    /**
     * DT2e step 3 — choose the shooter for the active side's posse.
     */
    public function actChooseShooter(int $dude_id): void
    {
        $this->checkAction('actChooseShooter');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        if ($this->endShootoutIfAnyPosseEmpty()) {
            return;
        }

        $side = (string) $this->globals->get(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, '');
        if ($side !== 'leader' && $side !== 'mark') {
            throw new UserException(clienttranslate('It is not your turn to choose a shooter'));
        }
        $sidePlayerId = $side === 'leader'
            ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)
            : (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        if ($playerId !== $sidePlayerId) {
            throw new UserException(clienttranslate('It is not your turn to choose a shooter'));
        }

        $posseKey = $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE;
        $posse = $this->getPosseIds($posseKey);
        if ($dude_id <= 0 || !in_array($dude_id, $posse, true)) {
            throw new UserException(clienttranslate('Choose a Dude in your posse as shooter'));
        }

        $dude = $this->getCardObjectFromDb($dude_id);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('Choose a Dude in your posse as shooter'));
        }

        $shooterKey = $side === 'leader'
            ? Game::SHOOTOUT_LEADER_SHOOTER_ID
            : Game::SHOOTOUT_MARK_SHOOTER_ID;
        $this->globals->set($shooterKey, $dude_id);

        // WHY: Pinned Down (_24236) applies -3 bullets to the dude's ModifiedBullets
        // when chosen as shooter, before posse stud/draw bonuses are calculated.
        $this->applyPinnedDownShooterPenalty($dude);

        $bonuses = $this->calculatePosseBulletBonuses($posse, $dude_id);
        if ($side === 'leader') {
            $this->globals->set(Game::SHOOTOUT_LEADER_STUD_BONUS, $bonuses['stud']);
            $this->globals->set(Game::SHOOTOUT_LEADER_DRAW_BONUS, $bonuses['draw']);
        } else {
            $this->globals->set(Game::SHOOTOUT_MARK_STUD_BONUS, $bonuses['stud']);
            $this->globals->set(Game::SHOOTOUT_MARK_DRAW_BONUS, $bonuses['draw']);
        }

        $players = $this->loadPlayersBasicInfos();
        $this->notifyAllPlayers(
            'shootoutShooterChosen',
            clienttranslate('${player_name} chooses ${card_inject_code} as shooter (${stud} stud, ${draw} draw)'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? $this->getActivePlayerName(),
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'side' => $side,
                'stud' => $bonuses['stud'],
                'draw' => $bonuses['draw'],
                'dude' => $dude->getPropertyArray($this),
            ]
        );

        $otherSide = $side === 'leader' ? 'mark' : 'leader';
        $otherShooterKey = $otherSide === 'leader'
            ? Game::SHOOTOUT_LEADER_SHOOTER_ID
            : Game::SHOOTOUT_MARK_SHOOTER_ID;
        // WHY: Choosing a shooter finishes a major step — bank for the chooser.
        $this->giveExtraTime($playerId);

        if ((int) $this->globals->get($otherShooterKey, 0) <= 0) {
            $otherPlayerId = $otherSide === 'leader'
                ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)
                : (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
            $this->globals->set(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, $otherSide);
            $this->gamestate->changeActivePlayer($otherPlayerId);
            $this->gamestate->nextState('next');
            return;
        }

        $this->globals->set(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, '');
        $this->gamestate->nextState('draw');
    }

    /**
     * SHOOTOUT_DRAW — each side draws 5 + stud into GamblingHand (Lowball location).
     */
    public function stShootoutDraw(): void
    {
        $this->globals->set(Game::SHOOTOUT_DRAW_BONUS_USED, '[]');

        foreach (['leader', 'mark'] as $side) {
            $playerId = $side === 'leader'
                ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)
                : (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
            $stud = $side === 'leader'
                ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_STUD_BONUS, 0)
                : (int) $this->globals->get(Game::SHOOTOUT_MARK_STUD_BONUS, 0);
            $drawCount = 5 + max(0, $stud);

            $this->discardGamblingHand($playerId);
            $drawn = $this->drawGamblingHand($playerId, $drawCount);
            $handProps = [];
            foreach ($drawn as $card) {
                $handProps[] = $card->getPropertyArray($this);
            }

            $this->notifyPlayer(
                $playerId,
                'gamblingHand',
                clienttranslate('You draw a shootout hand (${count} cards)'),
                [
                    'hand' => $handProps,
                    'deckCount' => (int) $this->cards->countCardsInLocation(
                        $this->getPlayerDeckName($playerId)
                    ),
                    'label' => clienttranslate('Shootout'),
                    'count' => $drawCount,
                ]
            );
            $this->notifyPlayerDeckCount($playerId);
        }

        $this->gamestate->nextState('');
    }

    /**
     * SHOOTOUT_PREPARE_HAND — both sides prepare draw hands (draw bonus + keep 5).
     */
    public function stShootoutPrepareHand(): void
    {
        $leaderId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        $players = array_values(array_unique(array_filter([$leaderId, $markId])));
        $this->gamestate->setPlayersMultiactive($players, 'handsReady', true);
    }

    /**
     * Discard up to draw-bonus cards from the gambling hand and redraw once.
     */
    public function actUseDrawBonus(string $card_ids = ''): void
    {
        $this->checkAction('actUseDrawBonus');

        $playerId = (int) $this->getCurrentPlayerId();
        $side = $this->getShootoutSideForPlayer($playerId);
        if ($side === null) {
            throw new UserException(clienttranslate('You are not in this shootout'));
        }

        $used = $this->getJsonIntList(Game::SHOOTOUT_DRAW_BONUS_USED);
        if (in_array($playerId, $used, true)) {
            throw new UserException(clienttranslate('You already used your draw bonus'));
        }

        $drawBonus = $side === 'leader'
            ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_DRAW_BONUS, 0)
            : (int) $this->globals->get(Game::SHOOTOUT_MARK_DRAW_BONUS, 0);
        if ($drawBonus <= 0) {
            throw new UserException(clienttranslate('You have no draw bonus'));
        }

        $discardIds = $this->parseShootoutCardIds($card_ids);
        if ($discardIds === []) {
            throw new UserException(clienttranslate('Choose cards to discard for your draw bonus'));
        }
        if (count($discardIds) > $drawBonus) {
            throw new UserException(clienttranslate('You cannot discard more cards than your draw bonus'));
        }

        $handLocation = $this->getPlayerGamblingHandName($playerId);
        $handIds = [];
        foreach ($this->cards->getCardsInLocation($handLocation) as $row) {
            $handIds[] = (int) $row['id'];
        }
        foreach ($discardIds as $id) {
            if (!in_array($id, $handIds, true)) {
                throw new UserException(clienttranslate('That card is not in your shootout hand'));
            }
        }

        // WHY: Capture discard props before move so the private notif can animate
        // those specific cards hand → discard, then deck → hand (not a full refresh).
        $discardedProps = [];
        $discardedCards = [];
        $discardPile = $this->getPlayerDiscardName($playerId);
        foreach ($discardIds as $id) {
            $card = $this->getCardObjectFromDb($id);
            $discardedProps[] = $card->getPropertyArray($this);
            $discardedCards[] = $card;
            $this->moveCard($id, $discardPile, $playerId, $card);
        }

        $drawn = $this->drawGamblingHand($playerId, count($discardIds));
        $used[] = $playerId;
        $this->globals->set(Game::SHOOTOUT_DRAW_BONUS_USED, json_encode(array_values($used)));

        $handProps = $this->getCardPropertiesInGamblingHand($playerId);
        $this->notifyPlayer(
            $playerId,
            'gamblingHand',
            clienttranslate('You use your draw bonus'),
            [
                'hand' => $handProps,
                'deckCount' => (int) $this->cards->countCardsInLocation(
                    $this->getPlayerDeckName($playerId)
                ),
                'label' => clienttranslate('Shootout'),
                'discarded' => $discardedProps,
                'drawn' => array_map(
                    fn($card) => $card->getPropertyArray($this),
                    $drawn
                ),
                'discard' => $this->getCardPropertiesInPlayerDiscard($playerId),
            ]
        );
        $this->notifyPlayerDeckCount($playerId);
        // Discard pile is face-up, so the discarded cards are public (DT2e Card Piles).
        $this->notifyCardsDiscarded(
            $playerId,
            $discardedCards,
            clienttranslate('${player_name} uses their draw bonus, discarding ${cards_inject_code}')
        );
    }

    /**
     * Lock in exactly five cards as the final shootout draw hand.
     */
    public function actConfirmShootoutHand(string $card_ids = ''): void
    {
        $this->checkAction('actConfirmShootoutHand');

        $playerId = (int) $this->getCurrentPlayerId();
        if ($this->getShootoutSideForPlayer($playerId) === null) {
            throw new UserException(clienttranslate('You are not in this shootout'));
        }

        $handLocation = $this->getPlayerGamblingHandName($playerId);
        $handIds = [];
        foreach ($this->cards->getCardsInLocation($handLocation) as $row) {
            $handIds[] = (int) $row['id'];
        }
        if (count($handIds) < 5) {
            throw new UserException(clienttranslate('Your shootout hand must have at least five cards'));
        }

        $keepIds = $this->parseShootoutCardIds($card_ids);
        if ($keepIds === [] && count($handIds) === 5) {
            $keepIds = $handIds;
        }
        if (count($keepIds) !== 5) {
            throw new UserException(clienttranslate('Choose exactly five cards for your shootout hand'));
        }
        foreach ($keepIds as $id) {
            if (!in_array($id, $handIds, true)) {
                throw new UserException(clienttranslate('That card is not in your shootout hand'));
            }
        }

        $discardPile = $this->getPlayerDiscardName($playerId);
        // WHY: Capture discard props before move so the private notif can animate
        // those specific unchosen cards hand → discard (same path as actUseDrawBonus).
        $discardedProps = [];
        $discardedCards = [];
        foreach ($handIds as $id) {
            if (in_array($id, $keepIds, true)) {
                continue;
            }
            $card = $this->getCardObjectFromDb($id);
            $discardedProps[] = $card->getPropertyArray($this);
            $discardedCards[] = $card;
            $this->moveCard($id, $discardPile, $playerId, $card);
        }

        $handProps = $this->getCardPropertiesInGamblingHand($playerId);
        $this->notifyPlayer(
            $playerId,
            'gamblingHand',
            clienttranslate('You lock in your shootout hand'),
            [
                'hand' => $handProps,
                'deckCount' => (int) $this->cards->countCardsInLocation(
                    $this->getPlayerDeckName($playerId)
                ),
                'label' => clienttranslate('Shootout'),
                'discarded' => $discardedProps,
                'discard' => $this->getCardPropertiesInPlayerDiscard($playerId),
                'locked' => true,
            ]
        );
        $this->notifyCardsDiscarded($playerId, $discardedCards);

        $this->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} is ready with their shootout hand'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getPlayerNameById($playerId),
            ]
        );

        $this->gamestate->setPlayerNonMultiactive($playerId, 'handsReady');
    }

    /**
     * SHOOTOUT_REVEAL — announce both hands (jokers maximize; cheatin' noted).
     */
    public function stShootoutReveal(): void
    {
        $players = $this->loadPlayersBasicInfos();
        // WHY before evaluating: a previous round's "considered legal" must not leak.
        $this->clearDrawHandsConsideredLegal();
        /** @var array<int, PokerHand> $revealedHands */
        $revealedHands = [];
        foreach (['leader', 'mark'] as $side) {
            $playerId = $side === 'leader'
                ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)
                : (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
            $cards = $this->getGamblingHandCards($playerId);
            // WHY: evaluateGamblingHand applies Studio force-cheatin' / force-legal —
            // do not re-evaluate via fromCards or reveal would disagree with Resolution.
            $hand = $this->evaluateGamblingHand($playerId)
                ?? PokerHand::fromCards($cards, false);
            $handProps = [];
            foreach ($cards as $card) {
                $handProps[] = $card->getPropertyArray($this);
            }

            $revealedHands[$playerId] = $hand;
            $cheatin = $hand->isCheatin();
            $this->notifyAllPlayers(
                'shootoutHandReveal',
                $cheatin
                    ? clienttranslate('${player_name} reveals ${cards} (${hand_rank}) — Cheatin\'!')
                    : clienttranslate('${player_name} reveals ${cards} (${hand_rank})'),
                [
                    'i18n' => ['hand_rank'],
                    'player_id' => $playerId,
                    'player_name' => $players[$playerId]['player_name'] ?? '',
                    'side' => $side,
                    'cards' => $hand->formatCards(),
                    'hand_rank' => $hand->rankLabel(),
                    'handRank' => $hand->handRank,
                    'cheatin' => $cheatin,
                    'hand' => $handProps,
                ]
            );
        }

        $dealerId = (int) $this->globals->get(Game::DEALER, 0);
        if ($dealerId > 0) {
            $this->gamestate->changeActivePlayer($dealerId);
        }
        $this->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
        // WHY: Hand-rank deltas & Cheatin' Resolution tracking are per round — clear before Resolution opens.
        $this->clearShootoutHandRankMods();
        $this->clearShootoutCheatinResolutions();

        // WHY: a shootout reveal is a cheatin' reveal too, so cards with "reveals a cheatin' hand"
        // (Bass Reeves _24077) react through the shared event. It is queued after the rank mods
        // are cleared, so a rank raise from a reveal React survives into Resolution and Compare.
        // This event does not open Cheatin' Resolutions. Those stay on the Resolution hub.
        $queued = false;
        foreach ($revealedHands as $revealedPlayerId => $hand) {
            if ($hand->isCheatin()) {
                $this->world->queueEvent(
                    EventFactory::createCheatinHandEvent((int) $revealedPlayerId, $hand->handRank)
                );
                $queued = true;
            }
        }
        if ($queued) {
            $this->world->runEvents(true);
        }

        // WHY: Optional traits (Philip _24066) enqueue during the drain. Pause here
        // so the play-hand discard window opens before Resolution.
        $this->globals->set(Game::CHEATIN_REVEAL_TRAIT_CONTEXT, 'shootout');
        $this->sortCheatinRevealTraitQueue();
        $this->gamestate->nextState('traits');
    }

    /**
     * Game-state gate before SHOOTOUT_RESOLUTION: auto-pass any active player who has
     * no available Resolution plays. Runs in a type="game" state so activeNextPlayer()
     * settles before BGA sends the activeplayer state change to clients.
     */
    public function stShootoutResolutionCheck(): void
    {
        if ($this->endShootoutIfAnyPosseEmpty()) {
            return;
        }

        $playerCount = count($this->loadPlayersBasicInfos());
        if ($playerCount <= 0) {
            $this->gamestate->nextState('done');
            return;
        }

        while (true) {
            $activeId = (int) $this->getActivePlayerId();
            if (!empty($this->getAvailableResolutionActionsForPlayer($activeId))) {
                $this->gamestate->nextState('play');
                return;
            }

            $passCount = (int) $this->globals->get(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0) + 1;
            $this->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, $passCount);
            if ($passCount >= $playerCount) {
                if ($this->endShootoutIfAnyPosseEmpty()) {
                    return;
                }
                $this->gamestate->nextState('done');
                return;
            }

            $this->activeNextPlayer();
        }
    }

    /**
     * Resolution pass — sequential passes from every player → compare.
     */
    public function actShootoutResolutionPass(): void
    {
        $this->checkAction('actShootoutResolutionPass');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $this->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} passes on Resolution'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getActivePlayerName(),
            ]
        );

        $passCount = (int) $this->globals->get(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0) + 1;
        $this->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, $passCount);
        $playerCount = count($this->loadPlayersBasicInfos());
        if ($passCount >= $playerCount) {
            if ($this->endShootoutIfAnyPosseEmpty()) {
                return;
            }
            $this->gamestate->nextState('done');
            return;
        }

        // WHY: Resolution pass hub mirrors Shootout plays / High Noon handoff banking.
        $this->giveExtraTime($playerId);
        $this->activeNextPlayer();
        $this->gamestate->nextState('next');
    }

    /**
     * Player picked an in-play Resolution Action — enter that Action's GameState.
     */
    public function actShootoutResolutionChosen(string $actionId): void
    {
        $this->checkAction('actShootoutResolutionChosen');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $actionId = trim($actionId);
        if ($actionId === '') {
            throw new UserException(clienttranslate('Choose a Resolution Action'));
        }

        $action = $this->findAvailableResolutionActionById($playerId, $actionId);
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $this->globals->set(Game::CHOSEN_ACTION, $action->Id);
        $this->transitionToChosenResolutionAction($action);
    }

    /**
     * After a successful Resolution play: clear pass streak and advance.
     */
    public function advanceShootoutResolutionAfterPlay(bool $fromReactResume = false): void
    {
        if ($this->openPendingReactWindow(Game::REACT_RESUME_SHOOTOUT_RESOLUTION_AFTER_PLAY)) {
            return;
        }

        $this->giveExtraTime((int) $this->getActivePlayerId());
        $this->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);

        if ($this->endShootoutIfAnyPosseEmpty($fromReactResume ? 'shootoutEnd' : 'end')) {
            return;
        }

        $this->activeNextPlayer();
        // WHY: PLAY_REACT_RESUME has no 'next' — Resolution plays use 'next' → RESOLUTION_CHECK.
        $this->gamestate->nextState($fromReactResume ? 'shootoutResolutionCheck' : 'next');
    }

    /**
     * SHOOTOUT_COMPARE — highest hand wins; set casualties; discard draw hands.
     */
    public function stShootoutCompare(): void
    {
        $leaderPlayerId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markPlayerId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        $leaderHand = $this->evaluateGamblingHandWithMods($leaderPlayerId)
            ?? PokerHand::fromCards($this->getGamblingHandCards($leaderPlayerId), false);
        $markHand = $this->evaluateGamblingHandWithMods($markPlayerId)
            ?? PokerHand::fromCards($this->getGamblingHandCards($markPlayerId), false);

        $cmp = $leaderHand->compareTo($markHand);
        $winnerId = 0;
        $loserId = 0;
        $leaderCasualties = 0;
        $markCasualties = 0;

        if ($cmp === 0) {
            // Identical hands: neither wins; same rank → 1 casualty each.
            $leaderCasualties = 1;
            $markCasualties = 1;
        } elseif ($leaderHand->handRank === $markHand->handRank) {
            // Same rank but tiebreakers decide a winner — both still take 1.
            $leaderCasualties = 1;
            $markCasualties = 1;
            if ($cmp > 0) {
                $winnerId = $leaderPlayerId;
                $loserId = $markPlayerId;
            } else {
                $winnerId = $markPlayerId;
                $loserId = $leaderPlayerId;
            }
        } elseif ($cmp > 0) {
            $winnerId = $leaderPlayerId;
            $loserId = $markPlayerId;
            $markCasualties = abs($leaderHand->handRank - $markHand->handRank);
        } else {
            $winnerId = $markPlayerId;
            $loserId = $leaderPlayerId;
            $leaderCasualties = abs($leaderHand->handRank - $markHand->handRank);
        }

        $this->globals->set(Game::SHOOTOUT_ROUND_WINNER_ID, $winnerId);
        $this->globals->set(Game::SHOOTOUT_ROUND_LOSER_ID, $loserId);
        $this->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, $leaderCasualties);
        $this->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, $markCasualties);

        $players = $this->loadPlayersBasicInfos();
        $rankDiff = abs($leaderHand->handRank - $markHand->handRank);
        if ($winnerId > 0) {
            $winnerHand = $winnerId === $leaderPlayerId ? $leaderHand : $markHand;
            $loserHand = $loserId === $leaderPlayerId ? $leaderHand : $markHand;
            $i18n = ['winner_rank', 'loser_rank'];
            $args = [
                'player_id' => $winnerId,
                'player_name' => $players[$winnerId]['player_name'] ?? '',
                'winner_id' => $winnerId,
                'loser_id' => $loserId,
                'winner_rank' => $winnerHand->rankLabel(),
                'loser_rank' => $loserHand->rankLabel(),
                'winner_hand_rank' => $winnerHand->handRank,
                'loser_hand_rank' => $loserHand->handRank,
                'rank_diff' => $rankDiff,
                'leader_casualties' => $leaderCasualties,
                'mark_casualties' => $markCasualties,
            ];

            if ($rankDiff > 0) {
                $message = clienttranslate('${player_name} wins the round by ${rank_diff} (${winner_rank} vs ${loser_rank})');
            } else {
                $tb = $winnerHand->getTiebreakerDetail($loserHand);
                if ($tb !== null && $tb['type'] === 'modified') {
                    $message = clienttranslate('${player_name} wins the round on tiebreaker (${winner_rank} vs ${loser_rank} — unmodified hand beats modified hand)');
                } elseif ($tb !== null && $tb['type'] === 'card') {
                    $i18n[] = 'tiebreaker_label';
                    $args['tiebreaker_label'] = $tb['label'];
                    $args['winner_tb'] = $tb['selfValue'];
                    $args['loser_tb'] = $tb['otherValue'];
                    $message = clienttranslate('${player_name} wins the round on tiebreaker (${winner_rank} vs ${loser_rank} — ${tiebreaker_label} ${winner_tb} beats ${loser_tb})');
                } else {
                    $message = clienttranslate('${player_name} wins the round on tiebreaker (${winner_rank} vs ${loser_rank}, rank difference: ${rank_diff})');
                }
            }
            $args['i18n'] = $i18n;

            $this->notifyAllPlayers(
                'shootoutRoundResult',
                $message,
                $args
            );
        } else {
            $this->notifyAllPlayers(
                'shootoutRoundResult',
                clienttranslate('The round is a tie (${leader_rank} vs ${mark_rank}, rank difference: ${rank_diff}) — each side suffers 1 casualty'),
                [
                    'i18n' => ['leader_rank', 'mark_rank'],
                    'winner_id' => 0,
                    'loser_id' => 0,
                    'leader_rank' => $leaderHand->rankLabel(),
                    'mark_rank' => $markHand->rankLabel(),
                    'leader_hand_rank' => $leaderHand->handRank,
                    'mark_hand_rank' => $markHand->handRank,
                    'rank_diff' => $rankDiff,
                    'leader_casualties' => $leaderCasualties,
                    'mark_casualties' => $markCasualties,
                ]
            );
        }

        $discards = [];
        foreach ([$leaderPlayerId, $markPlayerId] as $playerId) {
            $this->discardGamblingHand($playerId);
        }
        // WHY second pass: exchanged cards land in their owner's discard pile.
        foreach ([$leaderPlayerId, $markPlayerId] as $playerId) {
            $discards[$playerId] = $this->getCardPropertiesInPlayerDiscard($playerId);
        }
        $this->notifyAllPlayers(
            'gamblingHandsDiscarded',
            // WHY silent: discardGamblingHand already logged each player's discarded cards.
            '',
            [
                'discards' => $discards,
            ]
        );

        if ($leaderCasualties > 0 || $markCasualties > 0) {
            $this->beginCasualtySide();
            $this->gamestate->nextState('casualties');
            return;
        }

        $this->beginFleeSide();
        $this->gamestate->nextState('flee');
    }

    /**
     * Discard a posse Dude (1 casualty) or Sidekick (1) to cover lumps.
     */
    public function actShootoutCasualtyDiscard(int $card_id): void
    {
        $this->checkAction('actShootoutCasualtyDiscard');
        $this->applyShootoutCasualty($card_id, 'discard');
    }

    /**
     * Ace a posse Dude (2 casualties, or 3 if Harrowed) to cover lumps.
     */
    public function actShootoutCasualtyAce(int $card_id): void
    {
        $this->checkAction('actShootoutCasualtyAce');
        $this->applyShootoutCasualty($card_id, 'ace');
    }

    /**
     * Send a Harrowed Dude home booted (1 casualty).
     */
    public function actShootoutCasualtySendHome(int $card_id): void
    {
        $this->checkAction('actShootoutCasualtySendHome');
        $this->applyShootoutCasualty($card_id, 'sendHome');
    }

    /**
     * Flee with selected posse Dudes (home booted) or stand with an empty list.
     */
    public function actShootoutFleeOrFight(string $dude_ids = ''): void
    {
        $this->checkAction('actShootoutFleeOrFight');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $side = (string) $this->globals->get(Game::SHOOTOUT_ACTIVE_SIDE, '');
        if ($side !== 'leader' && $side !== 'mark') {
            throw new UserException(clienttranslate('It is not your turn to flee or fight'));
        }
        $sidePlayerId = $side === 'leader'
            ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)
            : (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        if ($playerId !== $sidePlayerId) {
            throw new UserException(clienttranslate('It is not your turn to flee or fight'));
        }

        $posseKey = $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE;
        $posse = $this->getPosseIds($posseKey);
        $fleeIds = $this->parseShootoutCardIds($dude_ids);
        foreach ($fleeIds as $id) {
            if (!in_array($id, $posse, true)) {
                throw new UserException(clienttranslate('That Dude is not in your posse'));
            }
        }

        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();

        if ($fleeIds === []) {
            $this->notifyAllPlayers(
                'message',
                clienttranslate('${player_name} stands and fights'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                ]
            );
        } else {
            foreach ($fleeIds as $id) {
                $dude = $this->getCardObjectFromDb($id);
                if ($dude instanceof Dude) {
                    $this->sendDudeHomeBootedFromPosse($dude, $side, clienttranslate('flees the shootout'));
                }
            }
            $this->notifyAllPlayers(
                'message',
                clienttranslate('${player_name} flees with ${count} Dude(s)'),
                [
                    'player_id' => $playerId,
                    'player_name' => $playerName,
                    'count' => count($fleeIds),
                ]
            );
        }

        if ($this->isAnyPosseEmpty()) {
            $this->gamestate->nextState('end');
            return;
        }

        if (!$this->advanceFleeSide()) {
            // Both sides decided and posses remain — chamber another round.
            $this->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
            $this->globals->set(Game::SHOOTOUT_LEADER_SHOOTER_ID, 0);
            $this->globals->set(Game::SHOOTOUT_MARK_SHOOTER_ID, 0);
            // WHY: Dave all-Draw is per round — clear before the next chamber.
            $this->setShootoutAllDrawRound(false);
            $dealerId = (int) $this->globals->get(Game::DEALER, 0);
            if ($dealerId > 0) {
                $this->gamestate->changeActivePlayer($dealerId);
            }
            $this->gamestate->nextState('round');
            return;
        }

        $this->gamestate->nextState('next');
    }

    /**
     * SHOOTOUT_END — dissolve posses, hide panel, resume High Noon after the caller
     * (or return to Job resolve when this shootout was a Job opposition).
     */
    public function stShootoutEnd(): void
    {
        $callerId = (int) $this->globals->get(Game::SHOOTOUT_CALLER_PLAYER_ID, 0);
        $jobActive = (int) $this->globals->get(Game::JOB_ACTIVE, 0) === 1;
        $shootoutLocation = (string) $this->globals->get(Game::SHOOTOUT_LOCATION, '');
        $leaderPlayerId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markPlayerId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        $leaderPosse = $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE);
        $markPosse = $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE);
        // WHY: Job success if the leader's posse survives and the mark's does not.
        $leaderWon = $markPosse === [] && $leaderPosse !== [];

        // Notify in-play cards that the shootout has ended (e.g. Gunslinger token _24261
        // handles its own "Remove this token from the game after this shootout" text).
        $this->world->queueEvent(
            EventFactory::createShootoutEndedEvent(
                $shootoutLocation,
                $leaderPlayerId,
                $markPlayerId,
                $jobActive,
                $leaderWon
            )
        );
        $this->world->runEvents(true);

        // Drop any posse members that left play during EventShootoutEnded before syncing Job posses.
        $keepInPlay = function (int $id): bool {
            $card = $this->getCardObjectFromDb($id);
            return $card instanceof Dude && $this->isValidPlayLocation((string) $card->Location);
        };
        $leaderPosse = array_values(array_filter($leaderPosse, $keepInPlay));
        $markPosse = array_values(array_filter($markPosse, $keepInPlay));

        $this->notifyAllPlayers(
            'shootoutEnded',
            clienttranslate('The shootout ends'),
            [
                'leader_posse' => [],
                'mark_posse' => [],
            ]
        );

        // Sync job posse lists from shootout before clearing shootout globals.
        if ($jobActive) {
            $this->setJobPosseIds(Game::JOB_LEADER_POSSE, $leaderPosse);
            $this->setJobPosseIds(Game::JOB_MARK_POSSE, $markPosse);
        }

        $this->clearShootoutState();
        $this->clearCallOutStaging();

        if ($jobActive) {
            $this->finishJobAfterShootout($leaderWon);
            return;
        }

        if ($callerId > 0) {
            $this->gamestate->changeActivePlayer($callerId);
        }
        $this->advanceHighNoonAfterPlay();
    }

    /**
     * Unbooted controlled Dudes that have at least one legal mark at their location.
     *
     * @return list<Dude>
     */
    public function getCallOutLeadersForPlayer(int $playerId): array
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
            if ($this->getCallOutMarksForLeader($dude) === []) {
                continue;
            }
            $leaders[] = $dude;
        }

        return $leaders;
    }

    /**
     * Opponent Dudes at the leader's location who are not at their own home.
     *
     * @return list<Dude>
     */
    public function getCallOutMarksForLeader(Dude $leader): array
    {
        $marks = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ($this->isLegalCallOutMark($leader, $dude)) {
                $marks[] = $dude;
            }
        }

        return $marks;
    }

    public function isLegalCallOutMark(Dude $leader, mixed $mark): bool
    {
        if (!$mark instanceof Dude) {
            return false;
        }
        if ((int) $mark->ControllerId === (int) $leader->ControllerId) {
            return false;
        }
        if ($mark->Location !== $leader->Location) {
            return false;
        }
        if (!$this->isValidPlayLocation($mark->Location)) {
            return false;
        }
        // WHY: Noon callouts cannot target a Dude at their own home (card effects can).
        $markHome = $this->getPlayerHomeName((int) $mark->ControllerId);
        if ($mark->Location === $markHome) {
            return false;
        }

        return true;
    }

    /**
     * Dudes the active player may still add to their posse.
     *
     * @return list<array{dudeId: int, needsBoot: bool, willMove: bool}>
     */
    public function getJoinablePosseOptions(int $playerId): array
    {
        $side = $this->getActivePosseSide($playerId);
        if ($side === null) {
            return [];
        }
        $posseKey = $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE;
        $posse = $this->getPosseIds($posseKey);
        $shootoutLocation = (string) $this->globals->get(Game::SHOOTOUT_LOCATION, '');
        $options = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            if (in_array($dude->Id, $posse, true)) {
                continue;
            }
            $info = $this->getPosseJoinInfo($dude, $shootoutLocation);
            if ($info === null) {
                continue;
            }
            $options[] = [
                'dudeId' => $dude->Id,
                'needsBoot' => $info['needsBoot'],
                'willMove' => $info['willMove'],
            ];
        }

        return $options;
    }

    /**
     * @return array{needsBoot: bool, willMove: bool}|null
     */
    public function getPosseJoinInfo(Dude $dude, string $shootoutLocation): ?array
    {
        if ($shootoutLocation === '' || !$this->isValidPlayLocation($dude->Location)) {
            return null;
        }
        if ($dude->Location === $shootoutLocation) {
            // At the location: join without booting (even if already booted).
            return ['needsBoot' => false, 'willMove' => false];
        }
        if (!$this->areLocationsAdjacent($dude->Location, $shootoutLocation)) {
            return null;
        }
        // Adjacent: must boot to join; already-booted Dudes cannot.
        if ($dude->Booted) {
            return null;
        }

        return ['needsBoot' => true, 'willMove' => true];
    }

    /**
     * Owner of a play location (home / deed). Town Square has no owner.
     */
    public function getLocationOwnerId(string $location): ?int
    {
        $homeOwner = $this->parseHomePlayerId($location);
        if ($homeOwner !== null) {
            return $homeOwner;
        }
        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId === null) {
            return null;
        }
        $deed = $this->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            return null;
        }

        return (int) $deed->OwnerId;
    }

    /**
     * Homes are Private; Town Square is Public; deeds use the Private keyword.
     */
    public function isPrivateLocation(string $location): bool
    {
        if ($this->isTownSquareLocation($location)) {
            return false;
        }
        if ($this->isHomeLocation($location)) {
            return true;
        }
        $deedId = $this->parseDeedIdFromLocation($location);
        if ($deedId === null) {
            return false;
        }
        $deed = $this->getCardObjectFromDb($deedId);
        if (!$deed instanceof Deed) {
            return false;
        }

        return $deed->hasKeyword('Private');
    }

    /**
     * The one way to set a Dude's bounty to an exact value.
     *
     * Persists, syncs the World RAM copy, refreshes attachment bonuses, and queues:
     * - EventDudeBountyChanged whenever the amount actually changes
     * - EventDudeBecameWanted on the 0 → positive Wanted edge
     * - EventDudeNoLongerWanted on the positive → 0 Wanted edge
     *
     * Callers drain (`world->runEvents(true)`) at the point that suits their flow and
     * send their own log notify (`dudeBountyChanged`) when needed.
     *
     * WHY central: Jessica `_24090` (Wanted count) and Miranda `_24082` (bounty ≥ N)
     * both need one choke point; hand-rolled `$dude->Bounty = n` skips the events.
     */
    public function setBountyOnDude(Dude $dude, int $bounty, int $sourceId = 0): void
    {
        if ($bounty < 0) {
            $bounty = 0;
        }

        $previous = (int) $dude->Bounty;
        if ($previous === $bounty) {
            return;
        }

        $dude->Bounty = $bounty;
        $dude->IsUpdated = true;
        // WHY refresh here: continuous "While bounty ≥ N" traits (Miranda _24082) need
        // ModifiedBullets updated on every amount change — Wanted events only fire 0↔positive.
        // sourceId threads to EventCardInfluenceChanged if a future While keys off bounty.
        $this->refreshDudeAttachmentBonuses($dude, $sourceId);

        // WHY buildWorld first: otherwise a later getCardById rebuilds RAM from the DB and
        // drops this instance (see Action_24085's note on the Allie/Baker wipe trap).
        $this->world->buildWorld();
        $this->world->addCardToWorld($dude);

        $controllerId = (int) $dude->ControllerId;
        $this->world->queueEvent(EventFactory::createDudeBountyChangedEvent(
            $dude->Id,
            $controllerId,
            $previous,
            $bounty,
            $sourceId
        ));
        if ($previous <= 0 && $bounty > 0) {
            $this->world->queueEvent(EventFactory::createDudeBecameWantedEvent(
                $dude->Id,
                $controllerId,
                $bounty,
                $sourceId
            ));
        } elseif ($previous > 0 && $bounty === 0) {
            $this->world->queueEvent(EventFactory::createDudeNoLongerWantedEvent(
                $dude->Id,
                $controllerId,
                $previous,
                $sourceId
            ));
        }
    }

    /**
     * Add bounty to a Dude (production path). Thin wrapper over setBountyOnDude.
     */
    public function addBountyToDude(Dude $dude, int $amount = 1, int $sourceId = 0): void
    {
        if ($amount <= 0) {
            return;
        }

        $this->setBountyOnDude($dude, (int) $dude->Bounty + $amount, $sourceId);
    }

    public function applyPrivateShootoutBounty(Dude $dude, string $shootoutLocation): void
    {
        if (!$this->isPrivateLocation($shootoutLocation)) {
            return;
        }
        $ownerId = $this->getLocationOwnerId($shootoutLocation);
        if ($ownerId !== null && (int) $dude->ControllerId === $ownerId) {
            return;
        }

        $this->addBountyToDude($dude, 1);
        // WHY drain here: Became-wanted must reach the hub (hand-cost sync) before the
        // shootout panel opens; skipTransitions because shootout begin drives its own states.
        $this->world->runEvents(true);

        $players = $this->loadPlayersBasicInfos();
        $controllerId = (int) $dude->ControllerId;
        $this->notifyAllPlayers(
            'dudeBountyChanged',
            clienttranslate('${card_inject_code} gains 1 bounty for joining a Private shootout (bounty: ${bounty})'),
            [
                'player_id' => $controllerId,
                'player_name' => $players[$controllerId]['player_name'] ?? '',
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'bounty' => $dude->Bounty,
                'dude' => $dude->getPropertyArray($this),
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getShootoutClientState(): array
    {
        $active = (int) $this->globals->get(Game::SHOOTOUT_ACTIVE, 0) === 1;
        // WHY: Job opposition reuses the shootout machine; panel must say so on
        // reconnect / state args, not only on shootoutStarted.
        $jobActive = (int) $this->globals->get(Game::JOB_ACTIVE, 0) === 1;
        $jobCard = $jobActive ? $this->getActiveJobCardPropertyArray() : null;
        $jobTitle = is_array($jobCard) ? (string) ($jobCard['title'] ?? '') : '';
        if (!$active) {
            return [
                'active' => false,
                'location' => '',
                'locationLabel' => '',
                'locationHomePlayerId' => 0,
                'locationHomePlayerName' => '',
                'leaderPlayerId' => 0,
                'markPlayerId' => 0,
                'leaderDudeId' => 0,
                'markDudeId' => 0,
                'leaderShooterId' => 0,
                'markShooterId' => 0,
                'leaderPosse' => [],
                'markPosse' => [],
                // WHY: Panel-only Stud/Draw reminders (Dave _24086); board seats stay printed.
                'allDrawRound' => false,
                'panelBulletTypes' => [],
                'job' => false,
                'jobTitle' => '',
                'jobCard' => null,
            ];
        }

        $location = (string) $this->globals->get(Game::SHOOTOUT_LOCATION, '');
        $leaderPlayerId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $locDesc = $this->describePublicPlayLocation($location);

        return [
            'active' => true,
            'location' => $location,
            'locationLabel' => $locDesc['label'],
            'locationHomePlayerId' => $locDesc['homePlayerId'],
            'locationHomePlayerName' => $locDesc['homePlayerName'],
            'leaderPlayerId' => $leaderPlayerId,
            'markPlayerId' => (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0),
            'leaderDudeId' => (int) $this->globals->get(Game::SHOOTOUT_LEADER_DUDE_ID, 0),
            'markDudeId' => (int) $this->globals->get(Game::SHOOTOUT_MARK_DUDE_ID, 0),
            'leaderShooterId' => (int) $this->globals->get(Game::SHOOTOUT_LEADER_SHOOTER_ID, 0),
            'markShooterId' => (int) $this->globals->get(Game::SHOOTOUT_MARK_SHOOTER_ID, 0),
            'leaderPosse' => $this->getPossePropertyArrays(
                $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE)
            ),
            'markPosse' => $this->getPossePropertyArrays(
                $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE)
            ),
            'allDrawRound' => (int) $this->globals->get(Game::SHOOTOUT_ALL_DRAW_ROUND, 0) === 1,
            'panelBulletTypes' => $this->getShootoutPanelBulletTypeOverrides(),
            'job' => $jobActive,
            'jobTitle' => $jobTitle,
            // WHY: Hand Jobs (Mugging) are not on the board — opponents need props for Tippy.
            'jobCard' => $jobCard,
        ];
    }

    /**
     * Printed title of the Action/Deed/Dude hosting the active Job (panel copy).
     */
    public function getActiveJobPanelTitle(): string
    {
        $props = $this->getActiveJobCardPropertyArray();

        return is_array($props) ? (string) ($props['title'] ?? '') : '';
    }

    /**
     * Property array for the active Job host card, or null when none.
     *
     * @return array<string, mixed>|null
     */
    public function getActiveJobCardPropertyArray(): ?array
    {
        $cardId = (int) $this->globals->get(Game::JOB_CARD_ID, 0);
        if ($cardId <= 0) {
            return null;
        }
        $card = $this->getCardObjectFromDb($cardId);
        if (!($card instanceof Card)) {
            return null;
        }

        return $card->getPropertyArray($this);
    }

    /**
     * Announce an issued callout (Noon callout or card-effect callout). Shared so both paths
     * log, animate, and tell clients the same thing.
     */
    public function announceCallOutIssued(Dude $leader, Dude $mark, int $playerId): void
    {
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();

        $this->notifyAllPlayers(
            'callOutIssued',
            clienttranslate('${player_name} calls out ${mark_inject_code} with ${leader_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'leader_id' => $leader->Id,
                'leader_inject_code' => $leader->getInjectCode(),
                'mark_id' => $mark->Id,
                'mark_inject_code' => $mark->getInjectCode(),
                'mark_controller_id' => (int) $mark->ControllerId,
                'location' => $mark->Location,
                'can_refuse' => !$mark->Booted,
            ]
        );

        if ($mark->Booted) {
            $this->notifyAllPlayers(
                'message',
                clienttranslate('${mark_inject_code} is booted and cannot refuse the callout'),
                [
                    'mark_inject_code' => $mark->getInjectCode(),
                ]
            );
        }
    }

    /**
     * Card-effect callout accepted (Bass Reeves _24077): when the mark is at an adjacent location,
     * boot the leader and move him to the mark's location before the shootout is seeded.
     *
     * WHY in stShootoutBegin: every accept path (respond accept, booted auto-accept, card effect)
     * lands in SHOOTOUT_BEGIN, and the posse, Private-location bounty, and panel all read the
     * leader's location. The move has to happen first. Refused callouts never reach here, and
     * clearCallOutStaging() drops the flag.
     */
    public function applyCardEffectCallOutLeaderMove(Dude $leader, Dude $mark): void
    {
        $sourceId = (int) $this->globals->get(Game::CALL_OUT_MOVE_LEADER_SOURCE_ID, 0);
        $this->globals->set(Game::CALL_OUT_MOVE_LEADER_SOURCE_ID, 0);
        if ($sourceId <= 0) {
            return;
        }

        $from = (string) $leader->Location;
        $to = (string) $mark->Location;
        // WHY: the printed text boots and moves only for an accepting dude at an adjacent location.
        if ($from === $to) {
            return;
        }

        $playerId = (int) $leader->ControllerId;
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getPlayerNameById($playerId);

        // Same ordering as actRefuseCallOut: persist the boot first, then move the same object.
        // WHY persistDudeBooted: Hustings (_24110) lifts if the leader boots at home.
        $this->persistDudeBooted($leader, true);
        $this->notifyAllPlayers(
            'cardBooted',
            clienttranslate('${player_name} boots ${card_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $leader->Id,
                'card_inject_code' => $leader->getInjectCode(),
            ]
        );

        $deedId = $this->parseDeedIdFromLocation($to);
        $this->moveCard($leader->Id, $to, $deedId ?? $playerId, $leader);
        $props = $leader->getPropertyArray($this);
        if ($deedId !== null) {
            $props['deedId'] = $deedId;
        }

        $args = [
            'player_id' => $playerId,
            'player_name' => $playerName,
            'card_id' => $leader->Id,
            'card_inject_code' => $leader->getInjectCode(),
            'destination' => $this->getPlayLocationLabel($to, $playerId),
            'from_location' => $from,
            'to_location' => $to,
            'booted' => true,
            'dude' => $props,
        ];
        $destDeed = $deedId !== null ? $this->getCardObjectFromDb($deedId) : null;
        if ($destDeed instanceof Deed) {
            $args['destination'] = $destDeed->getInjectCode();
        } else {
            $args['i18n'] = ['destination'];
        }

        $this->notifyAllPlayers(
            'moveDude',
            clienttranslate('${player_name} moves ${card_inject_code} to ${destination} for the callout'),
            $args
        );

        $this->refreshDeedControlAfterMove($from, $to);
    }

    public function clearCallOutStaging(): void
    {
        $this->globals->set(Game::CALL_OUT_LEADER_ID, 0);
        $this->globals->set(Game::CALL_OUT_MARK_ID, 0);
        $this->globals->set(Game::CALL_OUT_MOVE_LEADER_SOURCE_ID, 0);
    }

    public function clearShootoutState(): void
    {
        $this->globals->set(Game::SHOOTOUT_ACTIVE, 0);
        $this->globals->set(Game::SHOOTOUT_LOCATION, '');
        $this->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $this->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        $this->globals->set(Game::SHOOTOUT_LEADER_DUDE_ID, 0);
        $this->globals->set(Game::SHOOTOUT_MARK_DUDE_ID, 0);
        $this->globals->set(Game::SHOOTOUT_CALLER_PLAYER_ID, 0);
        $this->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $this->globals->set(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $this->globals->set(Game::PULL_CARD_ID, 0);
        $this->clearHexCastReactPending();
        // WHY: Restore all-Draw first so Stud-until-end dudes can fire Draw→Stud
        // before the shootout-end Stud flags drop them back.
        $this->setShootoutAllDrawRound(false);
        // WHY: Draw-until-end can override Stud-until-end; drop Draw first so a
        // remaining Stud flag can restore, then Stud clear restores printed type.
        $this->clearDrawUntilShootoutEnd();
        // WHY: Jacqueline-style Stud lasts the whole shootout — clear only here, not on chamber.
        $this->clearStudUntilShootoutEnd();
        $this->clearPinnedDownDudes();
        $this->clearAllShootoutBullets();
        // WHY: once-per-shootout Repeat abilities (Nabbe _24071) reset at shootout end only.
        $this->clearShootoutRepeatSpent();
        $this->globals->set(Game::SHOOTOUT_FORMING_SIDE, '');
        $this->setPosseIds(Game::SHOOTOUT_LEADER_POSSE, []);
        $this->setPosseIds(Game::SHOOTOUT_MARK_POSSE, []);
        $this->setPosseIds(Game::SHOOTOUT_JOIN_BOOTED_IDS, []);
        $this->globals->set(Game::SHOOTOUT_LEADER_SHOOTER_ID, 0);
        $this->globals->set(Game::SHOOTOUT_MARK_SHOOTER_ID, 0);
        $this->globals->set(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, '');
        $this->globals->set(Game::SHOOTOUT_LEADER_STUD_BONUS, 0);
        $this->globals->set(Game::SHOOTOUT_LEADER_DRAW_BONUS, 0);
        $this->globals->set(Game::SHOOTOUT_MARK_STUD_BONUS, 0);
        $this->globals->set(Game::SHOOTOUT_MARK_DRAW_BONUS, 0);
        $this->globals->set(Game::SHOOTOUT_DRAW_BONUS_USED, '[]');
        $this->globals->set(Game::SHOOTOUT_ROUND_WINNER_ID, 0);
        $this->globals->set(Game::SHOOTOUT_ROUND_LOSER_ID, 0);
        $this->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, 0);
        $this->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
        $this->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, 0);
        $this->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, '');
        $this->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
        $this->globals->set(Game::POINT_BLANK_CONTEXT, '');
        $this->clearShootoutHandRankMods();
        $this->clearDrawHandsConsideredLegal();
        $this->globals->set(Game::SHOOTOUT_FLEE_DONE, '[]');
        $this->clearCheatinRevealTraitQueue();
        $this->clearJoinPossePay24093();
        $this->globals->set(Game::JOIN_POSSE_24093_RESUME, '');
        // WHY after clearing SHOOTOUT_ACTIVE: Bowie Knife Stud / +1 returns when there
        // is no opposing posse.
        $this->refreshConditionalGoodsAttachmentBonuses();
    }

    public function isDudeInPlayerPosse(int $dudeId, int $playerId): bool
    {
        if ($dudeId <= 0 || $playerId <= 0) {
            return false;
        }
        $leaderId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        if ($playerId === $leaderId) {
            return in_array($dudeId, $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true);
        }
        if ($playerId === $markId) {
            return in_array($dudeId, $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE), true);
        }

        return false;
    }

    /**
     * Dude ids in the opposing posse for $playerId (leader↔mark). Empty if not a shootout side.
     *
     * @return list<int>
     */
    public function getOpposingPosseDudeIds(int $playerId): array
    {
        $side = $this->getShootoutSideForPlayer($playerId);
        if ($side === 'leader') {
            return $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE);
        }
        if ($side === 'mark') {
            return $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE);
        }

        return [];
    }

    /**
     * Whether a Shootout ability controlled by $actingPlayerId can target or affect $dude.
     * Hiding in the Shadows (_24226) prevents other players from targeting or affecting the dude
     * with Shootout abilities until Nightfall.
     */
    public function canOpposingShootoutAbilityAffectDude(Dude $dude, int $actingPlayerId): bool
    {
        if ((int) $dude->ControllerId === $actingPlayerId) {
            return true;
        }

        return !$dude->hasCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
    }

    /**
     * Send an opposing Dude home booted via a Shootout ability (not a casualty).
     * Returns true if a posse emptied and the shootout should end (no flee).
     */
    public function sendOpposingDudeHomeBootedByAbility(Dude $dude, string $reasonPhrase): bool
    {
        $side = $this->getPosseSideForDude($dude->Id);
        if ($side === null) {
            throw new UserException(clienttranslate('That Dude is not in a posse'));
        }

        $this->sendDudeHomeBootedFromPosse($dude, $side, $reasonPhrase);

        return $this->isAnyPosseEmpty();
    }

    /**
     * Ace an opposing Dude via a Shootout ability (not a casualty). Awards bounty.
     * Returns true if a posse emptied and the shootout should end (no flee).
     */
    public function aceOpposingDudeByAbility(Dude $dude): bool
    {
        $side = $this->getPosseSideForDude($dude->Id);
        if ($side === null) {
            throw new UserException(clienttranslate('That Dude is not in a posse'));
        }

        $this->aceDudeFromPosseAsCasualty($dude, $side);

        return $this->isAnyPosseEmpty();
    }

    /** @return 'leader'|'mark'|null */
    public function getPosseSideForDude(int $dudeId): ?string
    {
        if (in_array($dudeId, $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true)) {
            return 'leader';
        }
        if (in_array($dudeId, $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE), true)) {
            return 'mark';
        }

        return null;
    }

    /**
     * After a successful Shootout play: clear pass streak and advance, or end
     * the shootout if a posse was emptied by the ability (no flee window).
     */
    public function advanceShootoutPlaysAfterPlay(
        bool $endedByAbility = false,
        bool $fromReactResume = false
    ): void {
        if ($this->world->hasQueuedReactionTransition()) {
            // WHY stash: resume calls this again after the React window; without the
            // flag an ability that ended the fight would reopen Shootout Plays.
            $this->globals->set(Game::REACT_RESUME_SHOOTOUT_ENDED, $endedByAbility ? 1 : 0);
        }
        if ($this->openPendingReactWindow(Game::REACT_RESUME_SHOOTOUT_PLAYS_AFTER_PLAY)) {
            return;
        }

        $this->giveExtraTime((int) $this->getActivePlayerId());
        $this->globals->set(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $this->globals->set(Game::PULL_CARD_ID, 0);
        $this->globals->set(Game::CHOSEN_ACTION, '');

        if ($endedByAbility || $this->isAnyPosseEmpty()) {
            $this->gamestate->nextState($fromReactResume ? 'shootoutEnd' : 'end');
            return;
        }

        $this->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $this->activeNextPlayer();
        // WHY: PLAY_REACT_RESUME has no 'next' — Shootout Plays use 'next' → PLAYS_CHECK.
        $this->gamestate->nextState($fromReactResume ? 'shootoutPlaysCheck' : 'next');
    }

    /**
     * Player picked an in-play Shootout Action — enter that Action's GameState.
     */
    public function actShootoutPlayChosen(string $actionId): void
    {
        $this->checkAction('actShootoutPlayChosen');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $actionId = trim($actionId);
        if ($actionId === '') {
            throw new UserException(clienttranslate('Choose a Shootout Action'));
        }

        $action = $this->findAvailableShootoutActionById($playerId, $actionId);
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $this->globals->set(Game::CHOSEN_ACTION, $action->Id);
        $this->transitionToChosenShootoutAction($action);
    }

    /**
     * Evaluate the player's current GamblingHand (shootout / Lowball), or null if not 5 cards.
     * Honors Studio {@see Game::DEBUG_FORCE_CHEATIN_HANDS} and
     * {@see Game::DEBUG_FORCE_LEGAL_HANDS}.
     */
    public function evaluateGamblingHand(int $playerId, bool $lowball = false): ?PokerHand
    {
        $cards = $this->getGamblingHandCards($playerId);
        if (count($cards) !== 5) {
            return null;
        }

        $hand = PokerHand::fromCards($cards, $lowball);

        return $this->applyDrawHandLegalityOverrides($playerId, $hand);
    }

    /**
     * Studio overrides, then card effects that make a draw hand legal.
     * WHY effect last: "Your new hand is considered legal" must hold even when
     * the tester forced this player's hand to be cheatin'.
     */
    public function applyDrawHandLegalityOverrides(int $playerId, PokerHand $hand): PokerHand
    {
        $hand = $this->applyDebugGamblingHandOverrides($playerId, $hand);
        if ($this->isDrawHandConsideredLegal($playerId)) {
            return $hand->withCheatin(false);
        }

        return $hand;
    }

    /**
     * Swap two players' draw hands and raise EventDrawHandsExchanged.
     * Cards keep their OwnerId, so discardGamblingHand returns them to their owner.
     * WHY hand-rank deltas stay put: they belong to the player, not the cards.
     */
    public function exchangeDrawHands(
        int $playerId,
        int $otherPlayerId,
        int $sourceCardId = 0,
        bool $lowball = false,
        bool $playerHandConsideredLegal = false
    ): void {
        $mine = $this->getGamblingHandCards($playerId);
        $theirs = $this->getGamblingHandCards($otherPlayerId);
        $mineLegal = $this->isDrawHandConsideredLegal($playerId);
        $theirsLegal = $this->isDrawHandConsideredLegal($otherPlayerId);

        foreach ($mine as $card) {
            $this->moveCard($card->Id, $this->getPlayerGamblingHandName($otherPlayerId), $otherPlayerId, $card);
        }
        foreach ($theirs as $card) {
            $this->moveCard($card->Id, $this->getPlayerGamblingHandName($playerId), $playerId, $card);
        }

        // WHY swap flags: an earlier "considered legal" described that set of cards.
        $this->setDrawHandConsideredLegal($otherPlayerId, $mineLegal);
        $this->setDrawHandConsideredLegal($playerId, $playerHandConsideredLegal || $theirsLegal);

        // WHY clear before Lowball sync: Studio force-cheatin' is keyed to the player.
        // After the swap it would keep the cheatin' player's new hand cheatin', and
        // "considered legal" should drop the receiver's force-cheatin' the same way
        // setForcedLegalHand does.
        if ($playerHandConsideredLegal || $theirsLegal) {
            $this->setForcedCheatinHand($playerId, false);
            $this->setForcedCheatinHand($otherPlayerId, false);
        } elseif ($mineLegal) {
            $this->setForcedCheatinHand($otherPlayerId, false);
        }

        if ($lowball) {
            $this->syncGamblinHandLegality();
        } else {
            // WHY: reveal traits such as Tommy (_24067) already resolved. A later
            // EventCheatinHand must not grant that raise after the swap.
            $this->globals->set(Game::SHOOTOUT_DRAW_HANDS_EXCHANGED, 1);
        }

        $this->world->queueEvent(
            EventFactory::createDrawHandsExchangedEvent($playerId, $otherPlayerId, $sourceCardId, $lowball)
        );
        $this->world->runEvents(true);
    }

    /**
     * Refresh the Lowball legality snapshots from the live draw hands.
     * WHY: Coachwhip! _24224 and Philip _24066 read these lists.
     */
    public function syncGamblinHandLegality(): void
    {
        $cheatin = [];
        foreach ($this->getJsonIntList(Game::GAMBLIN_CHEATIN_PLAYERS) as $playerId) {
            $hand = $this->evaluateGamblingHand($playerId, true);
            if ($hand === null || $hand->isCheatin()) {
                $cheatin[] = $playerId;
            }
        }
        $legal = [];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $playerId = (int) $playerId;
            $hand = $this->evaluateGamblingHand($playerId, true);
            $isLegal = $hand !== null ? !$hand->isCheatin() : $this->isGamblinHandLegal($playerId);
            if ($isLegal) {
                $legal[] = $playerId;
            } elseif ($hand !== null && !in_array($playerId, $cheatin, true)) {
                $cheatin[] = $playerId;
            }
        }
        $this->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, json_encode($cheatin));
        $this->globals->set(Game::GAMBLIN_HAND_LEGAL, json_encode($legal));
    }

    /**
     * Apply Studio force-legal / force-cheatin' flags after a natural evaluation.
     * WHY legal first: the two flags are mutually exclusive on set, but a leftover
     * pair must still suppress Cheatin' Resolutions the tester just turned off.
     * Lowball resolution uses this instead of evaluateGamblingHand so a short
     * deck (fewer than 5 cards) still ranks.
     */
    public function applyDebugGamblingHandOverrides(int $playerId, PokerHand $hand): PokerHand
    {
        if ($this->isForcedLegalHand($playerId)) {
            return $hand->withCheatin(false);
        }
        if ($this->isForcedCheatinHand($playerId)) {
            return $hand->withCheatin(true);
        }

        return $hand;
    }

    /** Studio debug: treat this player's GamblingHand as cheatin' until cleared. */
    public function isForcedCheatinHand(int $playerId): bool
    {
        return $playerId > 0
            && in_array($playerId, $this->getJsonIntList(Game::DEBUG_FORCE_CHEATIN_HANDS), true);
    }

    /** Studio debug: treat this player's GamblingHand as legal until cleared. */
    public function isForcedLegalHand(int $playerId): bool
    {
        return $playerId > 0
            && in_array($playerId, $this->getJsonIntList(Game::DEBUG_FORCE_LEGAL_HANDS), true);
    }

    /**
     * Studio debug: add/remove a player from the force-cheatin' list.
     * Sticky across availability re-evals — clear explicitly or via debug_Clear.
     * Setting force-cheatin' also drops that player from the force-legal list.
     */
    public function setForcedCheatinHand(int $playerId, bool $force): void
    {
        if ($playerId <= 0) {
            return;
        }
        $this->setDebugPlayerIdFlag(Game::DEBUG_FORCE_CHEATIN_HANDS, $playerId, $force);
        if ($force) {
            $this->setDebugPlayerIdFlag(Game::DEBUG_FORCE_LEGAL_HANDS, $playerId, false);
        }
    }

    /**
     * Studio debug: add/remove a player from the force-legal list.
     * Sticky across availability re-evals — clear explicitly or via debug_Clear.
     * Setting force-legal also drops that player from the force-cheatin' list.
     */
    public function setForcedLegalHand(int $playerId, bool $force): void
    {
        if ($playerId <= 0) {
            return;
        }
        $this->setDebugPlayerIdFlag(Game::DEBUG_FORCE_LEGAL_HANDS, $playerId, $force);
        if ($force) {
            $this->setDebugPlayerIdFlag(Game::DEBUG_FORCE_CHEATIN_HANDS, $playerId, false);
        }
    }

    /** Studio debug: clear one player (or all when $playerId is 0). */
    public function clearForcedCheatinHands(int $playerId = 0): void
    {
        if ($playerId <= 0) {
            $this->globals->set(Game::DEBUG_FORCE_CHEATIN_HANDS, '[]');
            return;
        }
        $this->setForcedCheatinHand($playerId, false);
    }

    /** Studio debug: clear one player (or all when $playerId is 0). */
    public function clearForcedLegalHands(int $playerId = 0): void
    {
        if ($playerId <= 0) {
            $this->globals->set(Game::DEBUG_FORCE_LEGAL_HANDS, '[]');
            return;
        }
        $this->setForcedLegalHand($playerId, false);
    }

    /** Add or remove a player id from a JSON-list Studio debug global. */
    private function setDebugPlayerIdFlag(string $globalKey, int $playerId, bool $force): void
    {
        $ids = $this->getJsonIntList($globalKey);
        $has = in_array($playerId, $ids, true);
        if ($force && !$has) {
            $ids[] = $playerId;
            $this->globals->set($globalKey, json_encode(array_values($ids)));
        } elseif (!$force && $has) {
            $ids = array_values(array_filter(
                $ids,
                static fn(int $id): bool => $id !== $playerId
            ));
            $this->globals->set($globalKey, json_encode($ids));
        }
    }

    /**
     * Evaluate GamblingHand with this round's Resolution hand-rank modifiers applied.
     */
    public function evaluateGamblingHandWithMods(int $playerId): ?PokerHand
    {
        $hand = $this->evaluateGamblingHand($playerId);
        if ($hand === null) {
            return null;
        }

        $delta = $this->getShootoutHandRankDelta($playerId);
        if ($delta === 0 && !$this->isShootoutHandRankModified($playerId)) {
            return $hand;
        }

        return $hand->withHandRankDelta($delta);
    }

    /**
     * Raise (or lower) a player's shootout hand rank for this round. Returns the
     * resulting rank after clamping to 1–11, and raises EventShootoutHandRankChanged.
     */
    public function raiseShootoutHandRank(int $playerId, int $delta, int $sourceCardId = 0): int
    {
        $beforeHand = $this->evaluateGamblingHandWithMods($playerId);
        $oldRank = $beforeHand !== null ? $beforeHand->handRank : 1;

        $hand = $this->evaluateGamblingHand($playerId);
        $base = $hand !== null ? $hand->handRank : 1;
        $currentDelta = $this->getShootoutHandRankDelta($playerId);
        $newDelta = $currentDelta + $delta;

        $deltas = $this->getShootoutHandRankDeltaMap();
        $deltas[(string) $playerId] = $newDelta;
        $this->globals->set(Game::SHOOTOUT_HAND_RANK_DELTAS, json_encode($deltas));

        $modified = $this->getJsonIntList(Game::SHOOTOUT_HAND_RANK_MODIFIED);
        if (!in_array($playerId, $modified, true)) {
            $modified[] = $playerId;
            $this->globals->set(Game::SHOOTOUT_HAND_RANK_MODIFIED, json_encode(array_values($modified)));
        }

        $result = $base + $newDelta;
        if ($result < 1) {
            $result = 1;
        } elseif ($result > 11) {
            $result = 11;
        }

        $this->world->queueEvent(
            EventFactory::createShootoutHandRankChangedEvent($playerId, $oldRank, $result, $delta, $sourceCardId)
        );
        $this->world->runEvents(true);

        return $result;
    }

    public function clearShootoutHandRankMods(): void
    {
        $this->globals->set(Game::SHOOTOUT_HAND_RANK_DELTAS, '{}');
        $this->globals->set(Game::SHOOTOUT_HAND_RANK_MODIFIED, '[]');
        $this->globals->set(Game::SHOOTOUT_DRAW_HANDS_EXCHANGED, 0);
    }

    public function shootoutDrawHandsWereExchanged(): bool
    {
        return (int) $this->globals->get(Game::SHOOTOUT_DRAW_HANDS_EXCHANGED, 0) === 1;
    }

    public function clearShootoutCheatinResolutions(): void
    {
        $this->globals->set(Game::SHOOTOUT_CHEATIN_RESOLUTION_USED_AGAINST, '[]');
    }

    public function hasCheatinResolutionBeenUsedAgainst(int $playerId): bool
    {
        return in_array($playerId, $this->getJsonIntList(Game::SHOOTOUT_CHEATIN_RESOLUTION_USED_AGAINST), true);
    }

    public function markCheatinResolutionUsedAgainst(int $playerId): void
    {
        $used = $this->getJsonIntList(Game::SHOOTOUT_CHEATIN_RESOLUTION_USED_AGAINST);
        if (!in_array($playerId, $used, true)) {
            $used[] = $playerId;
            $this->globals->set(Game::SHOOTOUT_CHEATIN_RESOLUTION_USED_AGAINST, json_encode(array_values($used)));
        }
    }

    /**
     * Return the opposing player ID in the current shootout, or 0 if not participating.
     */
    public function getShootoutOpponentId(int $playerId): int
    {
        $leaderId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        if ($playerId === $leaderId && $markId > 0) {
            return $markId;
        }
        if ($playerId === $markId && $leaderId > 0) {
            return $leaderId;
        }

        return 0;
    }

    /**
     * Return the chosen shooter Dude ID for a shootout participant, or 0 if none.
     */
    public function getShootoutShooterIdForPlayer(int $playerId): int
    {
        $leaderId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        if ($playerId === $leaderId) {
            return (int) $this->globals->get(Game::SHOOTOUT_LEADER_SHOOTER_ID, 0);
        }
        if ($playerId === $markId) {
            return (int) $this->globals->get(Game::SHOOTOUT_MARK_SHOOTER_ID, 0);
        }

        return 0;
    }

    public function getShootoutHandRankDelta(int $playerId): int
    {
        $deltas = $this->getShootoutHandRankDeltaMap();

        return (int) ($deltas[(string) $playerId] ?? 0);
    }

    public function isShootoutHandRankModified(int $playerId): bool
    {
        return in_array($playerId, $this->getJsonIntList(Game::SHOOTOUT_HAND_RANK_MODIFIED), true);
    }

    /**
     * @return array<string, int>
     */
    protected function getShootoutHandRankDeltaMap(): array
    {
        $raw = $this->globals->get(Game::SHOOTOUT_HAND_RANK_DELTAS, '{}');
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $key => $value) {
            $out[(string) $key] = (int) $value;
        }

        return $out;
    }

    /**
     * @return 'leader'|'mark'|null
     */
    protected function getActivePosseSide(int $playerId): ?string
    {
        $side = (string) $this->globals->get(Game::SHOOTOUT_FORMING_SIDE, '');
        if ($side === 'leader'
            && $playerId === (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)
        ) {
            return 'leader';
        }
        if ($side === 'mark'
            && $playerId === (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0)
        ) {
            return 'mark';
        }

        return null;
    }

    /**
     * @return list<int>
     */
    public function getPosseIds(string $globalKey): array
    {
        $raw = $this->globals->get($globalKey, '[]');
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $ids = [];
        foreach ($decoded as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @param list<int> $ids
     */
    protected function setPosseIds(string $globalKey, array $ids): void
    {
        $this->globals->set($globalKey, json_encode(array_values($ids)));
    }

    /**
     * Announce that a Dude entered a posse so card traits can react.
     * WHY skipTransitions: join fires mid form-posse / shootout-begin; do not leave the state.
     */
    protected function fireDudeJoinedPosse(
        int $dudeId,
        int $playerId,
        string $side,
        string $context = 'shootout'
    ): void {
        $this->world->queueEvent(
            EventFactory::createDudeJoinedPosseEvent($dudeId, $playerId, $side, $context)
        );
        $this->world->runEvents(true);

        if ($side === 'leader' && (int) $this->globals->get(Game::JOB_ACTIVE, 0) === 1) {
            $jobAction = $this->getActiveJobAction();
            if ($jobAction !== null) {
                $dude = $this->getCardObjectFromDb($dudeId);
                if ($dude instanceof Dude) {
                    $jobAction->onDudeJoinedLeaderJobPosse($this, $dude);
                    // WHY drain: Kidnappin' queues bounty without running events.
                    $this->world->runEvents(true);
                }
            }
        }
    }

    public function queueJoinPossePay24093(int $dudeId, int $playerId): void
    {
        $this->globals->set(Game::JOIN_POSSE_PAY_24093, json_encode([
            'dudeId' => $dudeId,
            'playerId' => $playerId,
        ]));
    }

    /**
     * @return array{dudeId: int, playerId: int}|null
     */
    public function peekJoinPossePay24093(): ?array
    {
        $raw = (string) $this->globals->get(Game::JOIN_POSSE_PAY_24093, '');
        if ($raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }
        $dudeId = (int) ($decoded['dudeId'] ?? 0);
        $playerId = (int) ($decoded['playerId'] ?? 0);
        if ($dudeId <= 0 || $playerId <= 0) {
            return null;
        }

        return ['dudeId' => $dudeId, 'playerId' => $playerId];
    }

    public function clearJoinPossePay24093(): void
    {
        $this->globals->set(Game::JOIN_POSSE_PAY_24093, '');
    }

    /**
     * If Ramiro (_24093) needs a pay-or-discard choice, jump to that window.
     *
     * WHY jumpToState: join / job-begin callers sit on many GameStates that do not
     * share a '24093' transition. WHY before Reacts: traits resolve first.
     *
     * @return bool true when the caller must stop and wait for the choice
     */
    public function openPending24093Window(string $resume): bool
    {
        $offer = $this->peekJoinPossePay24093();
        if ($offer === null) {
            return false;
        }

        $dude = $this->getCardObjectFromDb((int) $offer['dudeId']);
        if (!$dude instanceof _24093
            || !$dude->isInPlay()
            || (int) $dude->ControllerId !== (int) $offer['playerId']
        ) {
            $this->clearJoinPossePay24093();
            return false;
        }

        $this->globals->set(Game::JOIN_POSSE_24093_RESUME, $resume);
        $this->gamestate->changeActivePlayer((int) $offer['playerId']);
        $this->gamestate->jumpToState(States::JOIN_POSSE_24093);

        return true;
    }

    /**
     * After the Ramiro choice, continue the interrupted join / begin / play flow.
     */
    public function st24093Resume(): void
    {
        $resume = (string) $this->globals->get(Game::JOIN_POSSE_24093_RESUME, '');
        $this->globals->set(Game::JOIN_POSSE_24093_RESUME, '');

        if ($resume === Game::RESUME_24093_SHOOTOUT_BEGIN_AFTER_LEADER) {
            $this->continueShootoutBeginAfterLeaderJoin('shootoutEnd');
            return;
        }
        if ($resume === Game::RESUME_24093_SHOOTOUT_BEGIN_AFTER_MARK) {
            $this->finishShootoutBeginAfterMarkJoin('shootoutEnd');
            return;
        }
        if ($resume === Game::RESUME_24093_SHOOTOUT_FORM_POSSE) {
            if ($this->openPendingReactWindow(Game::REACT_RESUME_SHOOTOUT_FORM_POSSE)) {
                return;
            }
            if ($this->endShootoutIfAnyPosseEmpty('shootoutEnd')) {
                return;
            }
            $side = (string) $this->globals->get(Game::SHOOTOUT_FORMING_SIDE, 'leader');
            $this->gamestate->nextState($side === 'mark' ? 'shootoutFormMark' : 'shootoutFormLeader');
            return;
        }
        if ($resume === Game::RESUME_24093_JOB_BEGIN) {
            $this->continueJobBeginAfterLeaderJoin();
            return;
        }
        if ($resume === Game::RESUME_24093_JOB_FORM_POSSE) {
            if ($this->openPendingReactWindow(Game::REACT_RESUME_JOB_FORM_POSSE)) {
                return;
            }
            $side = (string) $this->globals->get(Game::JOB_FORMING_SIDE, 'leader');
            $this->gamestate->nextState($side === 'mark' ? 'jobFormMark' : 'jobFormLeader');
            return;
        }
        if ($resume === Game::RESUME_24093_SHOOTOUT_PLAYS) {
            $ended = $this->isAnyPosseEmpty();
            $this->advanceShootoutPlaysAfterPlay($ended, true);
            return;
        }

        $this->gamestate->nextState('highNoon');
    }

    public function removeDudeFromJobPosseIfPresent(int $dudeId): bool
    {
        $removed = false;
        foreach ([Game::JOB_LEADER_POSSE, Game::JOB_MARK_POSSE] as $key) {
            $posse = $this->getJobPosseIds($key);
            if (!in_array($dudeId, $posse, true)) {
                continue;
            }
            $this->setJobPosseIds(
                $key,
                array_values(array_filter($posse, static fn(int $id): bool => $id !== $dudeId))
            );
            $removed = true;
        }

        return $removed;
    }

    /**
     * @param list<int> $ids
     * @return list<array<string, mixed>>
     */
    protected function getPossePropertyArrays(array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            $card = $this->getCardObjectFromDb((int) $id);
            if ($card instanceof Dude) {
                $out[] = $card->getPropertyArray($this);
            }
        }

        return $out;
    }

    /**
     * Dealer chooses shooter first when they are leader or mark; otherwise leader first.
     */
    public function beginChooseShooters(): void
    {
        $this->globals->set(Game::SHOOTOUT_LEADER_SHOOTER_ID, 0);
        $this->globals->set(Game::SHOOTOUT_MARK_SHOOTER_ID, 0);

        $dealerId = (int) $this->globals->get(Game::DEALER, 0);
        $leaderPlayerId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markPlayerId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);

        $firstSide = 'leader';
        $firstPlayerId = $leaderPlayerId;
        if ($dealerId === $markPlayerId) {
            $firstSide = 'mark';
            $firstPlayerId = $markPlayerId;
        } elseif ($dealerId === $leaderPlayerId) {
            $firstSide = 'leader';
            $firstPlayerId = $leaderPlayerId;
        }

        $this->globals->set(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, $firstSide);
        if ($firstPlayerId > 0) {
            $this->gamestate->changeActivePlayer($firstPlayerId);
            // WHY: First shooter choice opens a major decision window.
            $this->giveExtraTime($firstPlayerId);
        }
    }

    /**
     * @param list<int> $posseIds
     * @return array{stud: int, draw: int}
     */
    public function calculatePosseBulletBonuses(array $posseIds, int $shooterId): array
    {
        $stud = 0;
        $draw = 0;
        foreach ($posseIds as $id) {
            $dude = $this->getCardObjectFromDb((int) $id);
            if (!$dude instanceof Dude) {
                continue;
            }
            $type = $this->getEffectiveBulletType($dude);
            if ((int) $id === $shooterId) {
                $bullets = max(0, $dude->ModifiedBullets);
                if ($type === 'Stud') {
                    $stud += $bullets;
                } else {
                    $draw += $bullets;
                }
            } elseif ($type === 'Stud') {
                $stud += 1;
            } else {
                $draw += 1;
            }
        }

        return ['stud' => $stud, 'draw' => $draw];
    }

    /**
     * Stud/Draw after goods silver/draw bullets (Bonus does not change type).
     */
    public function getEffectiveBulletType(Dude $dude): string
    {
        // WHY: Dave (_24086) React — all posse dudes count as Draw for this round only.
        if ((int) $this->globals->get(Game::SHOOTOUT_ALL_DRAW_ROUND, 0) === 1) {
            return 'Draw';
        }

        // WHY: Sun in Yer Eyes (_24221) — per-dude Draw until shootout end.
        // Checked before Stud-until-end so a later "becomes a draw" wins.
        if ($this->isDudeDrawUntilShootoutEnd($dude->Id)) {
            return 'Draw';
        }

        // WHY: Jacqueline (_24103) — per-dude Stud until shootout end (not printed Shooter).
        if ($this->isDudeStudUntilShootoutEnd($dude->Id)) {
            return 'Stud';
        }

        return $this->normalizeBulletType($this->getDudeAttachmentBulletType($dude));
    }

    /**
     * Stud/Draw shown on the board seat and Dude hover.
     *
     * WHY: Players asked the board copy to follow the current type. Dave
     * all-Draw is posse-only (printed text). Stud-until-end still applies
     * during Job formation, before a shootout panel exists.
     */
    public function getDudeCurrentBulletType(Dude $dude): string
    {
        if (
            (int) $this->globals->get(Game::SHOOTOUT_ALL_DRAW_ROUND, 0) === 1
            && $this->isDudeInAnyShootoutPosse($dude->Id)
        ) {
            return 'Draw';
        }
        if ($this->isDudeDrawUntilShootoutEnd($dude->Id)) {
            return 'Draw';
        }
        if ($this->isDudeStudUntilShootoutEnd($dude->Id)) {
            return 'Stud';
        }

        return $this->normalizeBulletType($this->getDudeAttachmentBulletType($dude));
    }

    public function isDudeInAnyShootoutPosse(int $dudeId): bool
    {
        if ($dudeId <= 0) {
            return false;
        }

        return in_array($dudeId, $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true)
            || in_array($dudeId, $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE), true);
    }

    /**
     * Mark a Dude as Stud until clearShootoutState (survives rounds).
     * Panel notify is a no-op when the shootout is not active yet (job form).
     */
    public function markDudeStudUntilShootoutEnd(int $dudeId, int $sourceId = 0): void
    {
        if ($dudeId <= 0) {
            return;
        }

        $dude = $this->getCardObjectFromDb($dudeId);
        $previous = $dude instanceof Dude ? $this->getEffectiveBulletType($dude) : '';

        // WHY last-applied: a later "becomes a stud" must beat Draw-until-end.
        $this->removeDudeIdFromJsonList(Game::SHOOTOUT_DRAW_UNTIL_END, $dudeId);

        $ids = $this->getJsonIntList(Game::SHOOTOUT_STUD_UNTIL_END);
        if (!in_array($dudeId, $ids, true)) {
            $ids[] = $dudeId;
            $this->globals->set(Game::SHOOTOUT_STUD_UNTIL_END, json_encode(array_values($ids)));
        }

        if ($dude instanceof Dude) {
            $this->raiseShootoutBulletTypeChangedIfNeeded($dude, $previous, $sourceId);
        }

        // WHY: Panel badges only — board seats keep printed Stud/Draw.
        $this->notifyShootoutPanelBulletTypes();
        $this->drainShootoutBulletTypeEvents();
    }

    /**
     * Take one Dude back out of the Stud-until-end list (+ Condition), e.g. she is removed
     * from the opposing job posse while it is still forming. Idempotent.
     *
     * WHY: Her stud-ness is a consequence of *being in* a mark's / opposing posse; undoing
     * the join before any shootout exists must undo it (unlike join-time mills, which
     * already happened and are not rolled back).
     */
    public function unmarkDudeStudUntilShootoutEnd(int $dudeId, int $sourceId = 0): void
    {
        if ($dudeId <= 0) {
            return;
        }
        $ids = $this->getJsonIntList(Game::SHOOTOUT_STUD_UNTIL_END);
        if (!in_array($dudeId, $ids, true)) {
            return;
        }
        $dude = $this->getCardObjectFromDb($dudeId);
        $previous = $dude instanceof Dude ? $this->getEffectiveBulletType($dude) : '';
        $ids = array_values(array_filter($ids, static fn(int $id) => $id !== $dudeId));
        $this->globals->set(Game::SHOOTOUT_STUD_UNTIL_END, json_encode($ids));
        \Bga\Games\doomtown\cards\dt2\_24103::clearCondition24103ByDudeId($this, $dudeId);
        if ($dude instanceof Dude) {
            $this->raiseShootoutBulletTypeChangedIfNeeded($dude, $previous, $sourceId);
        }
        $this->notifyShootoutPanelBulletTypes();
        $this->drainShootoutBulletTypeEvents();
    }

    /**
     * Drop every Stud-until-end flag and its hover Condition (idempotent).
     * Called at shootout end, and when a Job ends without its shootout ever starting.
     */
    public function clearStudUntilShootoutEnd(): void
    {
        $ids = $this->getJsonIntList(Game::SHOOTOUT_STUD_UNTIL_END);
        $previousById = [];
        foreach ($ids as $id) {
            $dude = $this->getCardObjectFromDb($id);
            if ($dude instanceof Dude) {
                $previousById[$id] = $this->getEffectiveBulletType($dude);
            }
        }
        $this->globals->set(Game::SHOOTOUT_STUD_UNTIL_END, '[]');
        foreach ($ids as $id) {
            \Bga\Games\doomtown\cards\dt2\_24103::clearCondition24103ByDudeId($this, $id);
            $dude = $this->getCardObjectFromDb($id);
            if ($dude instanceof Dude && isset($previousById[$id])) {
                $this->raiseShootoutBulletTypeChangedIfNeeded($dude, $previousById[$id], 0);
            }
        }
        $this->drainShootoutBulletTypeEvents();
    }

    /**
     * Dave (_24086) all-Draw this round. Fires shootout-only type events for
     * every in-play Dude whose effective Stud/Draw actually changes.
     */
    public function setShootoutAllDrawRound(bool $on, int $sourceId = 0): void
    {
        $want = $on ? 1 : 0;
        if ((int) $this->globals->get(Game::SHOOTOUT_ALL_DRAW_ROUND, 0) === $want) {
            return;
        }

        $previousById = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            $previousById[$dude->Id] = $this->getEffectiveBulletType($dude);
        }

        $this->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, $want);

        foreach ($this->getAllInPlayDudes() as $dude) {
            $previous = $previousById[$dude->Id] ?? $this->getEffectiveBulletType($dude);
            $this->raiseShootoutBulletTypeChangedIfNeeded($dude, $previous, $sourceId);
        }

        // WHY: Panel badges only — board seats keep printed Stud/Draw.
        $this->notifyShootoutPanelBulletTypes();
        $this->drainShootoutBulletTypeEvents();
    }

    /**
     * Queue EventCardBulletTypeChanged when shootout math actually flips Stud/Draw.
     * WHY shootoutOnly: board ModifiedShooter stays printed; Reacts still need the edge.
     */
    private function raiseShootoutBulletTypeChangedIfNeeded(
        Dude $dude,
        string $previousBulletType,
        int $sourceId
    ): void {
        if (!isset($this->world) || $previousBulletType === '') {
            return;
        }
        $bulletType = $this->getEffectiveBulletType($dude);
        if ($previousBulletType === $bulletType) {
            return;
        }

        $this->world->queueEvent(EventFactory::createCardBulletTypeChangedEvent(
            $dude->Id,
            (int) $dude->ControllerId,
            $previousBulletType,
            $bulletType,
            $sourceId,
            true
        ));
    }

    /**
     * Drain so card handleEvent sees shootout type changes immediately.
     * Nested skipTransitions drains (Jacqueline join) leave the queue for the outer loop.
     */
    private function drainShootoutBulletTypeEvents(): void
    {
        if (!isset($this->world)) {
            return;
        }
        $this->world->runEvents(true);
    }

    public function isDudeStudUntilShootoutEnd(int $dudeId): bool
    {
        return $dudeId > 0
            && in_array($dudeId, $this->getJsonIntList(Game::SHOOTOUT_STUD_UNTIL_END), true);
    }

    /**
     * Mark a Dude as Draw until clearShootoutState (survives rounds).
     * Panel notify is a no-op when the shootout is not active yet.
     */
    public function markDudeDrawUntilShootoutEnd(int $dudeId, int $sourceId = 0): void
    {
        if ($dudeId <= 0) {
            return;
        }

        $dude = $this->getCardObjectFromDb($dudeId);
        $previous = $dude instanceof Dude ? $this->getEffectiveBulletType($dude) : '';

        // WHY last-applied: "becomes a draw" must beat Stud-until-end, including
        // Jacqueline's hover Condition (board badge backup paints Stud while present).
        if ($this->isDudeStudUntilShootoutEnd($dudeId)) {
            $studIds = array_values(array_filter(
                $this->getJsonIntList(Game::SHOOTOUT_STUD_UNTIL_END),
                static fn(int $id) => $id !== $dudeId
            ));
            $this->globals->set(Game::SHOOTOUT_STUD_UNTIL_END, json_encode($studIds));
            \Bga\Games\doomtown\cards\dt2\_24103::clearCondition24103ByDudeId($this, $dudeId);
        }

        $ids = $this->getJsonIntList(Game::SHOOTOUT_DRAW_UNTIL_END);
        if (!in_array($dudeId, $ids, true)) {
            $ids[] = $dudeId;
            $this->globals->set(Game::SHOOTOUT_DRAW_UNTIL_END, json_encode(array_values($ids)));
        }

        if ($dude instanceof Dude) {
            $this->raiseShootoutBulletTypeChangedIfNeeded($dude, $previous, $sourceId);
        }

        // WHY: Panel badges only — board seats follow getDudeCurrentBulletType().
        $this->notifyShootoutPanelBulletTypes();
        $this->drainShootoutBulletTypeEvents();
    }

    /**
     * Drop every Draw-until-end flag (idempotent). Cleared only in clearShootoutState.
     */
    public function clearDrawUntilShootoutEnd(): void
    {
        $ids = $this->getJsonIntList(Game::SHOOTOUT_DRAW_UNTIL_END);
        $previousById = [];
        foreach ($ids as $id) {
            $dude = $this->getCardObjectFromDb($id);
            if ($dude instanceof Dude) {
                $previousById[$id] = $this->getEffectiveBulletType($dude);
            }
        }
        $this->globals->set(Game::SHOOTOUT_DRAW_UNTIL_END, '[]');
        foreach ($ids as $id) {
            $dude = $this->getCardObjectFromDb($id);
            if ($dude instanceof Dude && isset($previousById[$id])) {
                $this->raiseShootoutBulletTypeChangedIfNeeded($dude, $previousById[$id], 0);
            }
        }
        $this->drainShootoutBulletTypeEvents();
    }

    public function isDudeDrawUntilShootoutEnd(int $dudeId): bool
    {
        return $dudeId > 0
            && in_array($dudeId, $this->getJsonIntList(Game::SHOOTOUT_DRAW_UNTIL_END), true);
    }

    /**
     * Drop one id from a JSON int-list global. Idempotent.
     */
    private function removeDudeIdFromJsonList(string $globalKey, int $dudeId): void
    {
        $ids = $this->getJsonIntList($globalKey);
        if (!in_array($dudeId, $ids, true)) {
            return;
        }
        $ids = array_values(array_filter($ids, static fn(int $id) => $id !== $dudeId));
        $this->globals->set($globalKey, json_encode($ids));
    }

    /**
     * Repeat (once per shootout): record that a printed ability was spent this shootout.
     * Idempotent per ability id. Cleared by clearShootoutRepeatSpent() at shootout end.
     */
    public function markShootoutRepeatSpent(string $abilityId): void
    {
        if ($abilityId === '') {
            return;
        }
        $ids = $this->getJsonStringList(Game::SHOOTOUT_REPEAT_SPENT);
        if (!in_array($abilityId, $ids, true)) {
            $ids[] = $abilityId;
            $this->globals->set(Game::SHOOTOUT_REPEAT_SPENT, json_encode(array_values($ids)));
        }
    }

    public function isShootoutRepeatSpent(string $abilityId): bool
    {
        return $abilityId !== ''
            && in_array($abilityId, $this->getJsonStringList(Game::SHOOTOUT_REPEAT_SPENT), true);
    }

    /**
     * Shootout end: every once-per-shootout Repeat becomes available again. Also clears the
     * hover strikethrough (Used) on each owner, since Used is set only for display.
     *
     * WHY the owner comes from the ability id: ids are "{ownerId}_{ClassId}" (setOwnerId),
     * so the owner can be found without keeping a second list in sync.
     */
    public function clearShootoutRepeatSpent(): void
    {
        $abilityIds = array_values(array_unique($this->getJsonStringList(Game::SHOOTOUT_REPEAT_SPENT)));
        $this->globals->set(Game::SHOOTOUT_REPEAT_SPENT, '[]');

        foreach ($abilityIds as $abilityId) {
            $ownerId = (int) explode('_', $abilityId, 2)[0];
            try {
                $owner = $this->getCardObjectFromDb($ownerId);
            } catch (\Throwable) {
                // Owner no longer exists; nothing to reset.
                continue;
            }
            $action = $owner->getActionById($abilityId);
            if ($action === null || !$action->Used) {
                continue;
            }

            $action->Used = false;
            $owner->IsUpdated = true;
            $this->updateCardObjectInDb($owner);
            if (isset($this->world)) {
                $this->world->addCardToWorld($owner);
            }

            $this->notifyAllPlayers('actionUsed', '', [
                'playerId' => (int) $owner->ControllerId,
                'ownerId' => $owner->Id,
                'actionId' => $abilityId,
                'used' => false,
            ]);
        }
    }

    /**
     * @return list<string>
     */
    protected function getJsonStringList(string $globalKey): array
    {
        $raw = $this->globals->get($globalKey, '[]');
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_map('strval', array_filter($decoded, 'is_scalar')));
    }

    /**
     * Pinned Down (_24236): mark a Dude as pinned down until shootout end.
     * Allows multiple entries for stacking (-3 bullets per copy if chosen as shooter).
     */
    public function markDudePinnedDown(Dude $dude): void
    {
        $ids = $this->getJsonIntList(Game::SHOOTOUT_PINNED_DOWN_DUDES);
        $ids[] = $dude->Id;
        $this->globals->set(Game::SHOOTOUT_PINNED_DOWN_DUDES, json_encode(array_values($ids)));

        if (!$dude->hasCondition(Game::PINNED_DOWN_CONDITION)) {
            $dude->addCondition(Game::PINNED_DOWN_CONDITION);
            $this->updateCardObjectInDb($dude);
            $this->notifyAllPlayers('condition24236Started', '', [
                'cardId' => $dude->Id,
                'condition' => Game::PINNED_DOWN_CONDITION,
            ]);
        }
    }

    /**
     * Pinned Down (_24236): if a pinned dude is chosen as shooter, they get -3 bullets
     * per copy (until end of shootout). Updates ModifiedBullets and notifies clients.
     */
    public function applyPinnedDownShooterPenalty(Dude $dude): void
    {
        $pinnedCount = $this->getPinnedDownCountForDude($dude->Id);
        if ($pinnedCount <= 0) {
            return;
        }

        $penalty = 3 * $pinnedCount;
        $this->addShootoutBulletsToDude($dude, -$penalty);

        $playerId = (int) $dude->ControllerId;
        // WHY message: EventHub already sent dudeBulletsChanged from the refresh.
        $this->notifyAllPlayers(
            'message',
            clienttranslate('${dude_inject_code} gets -${penalty} bullets from Pinned Down'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getPlayerNameById($playerId),
                'dude_inject_code' => $dude->getInjectCode(),
                'card_id' => $dude->Id,
                'penalty' => $penalty,
                'dude' => $dude->getPropertyArray($this),
            ]
        );
    }

    /**
     * Drop every Pinned Down flag, its hover Condition, and any shootout-duration
     * bullet modifiers at shootout end.
     */
    public function clearPinnedDownDudes(): void
    {
        $ids = array_values(array_unique($this->getJsonIntList(Game::SHOOTOUT_PINNED_DOWN_DUDES)));
        $this->globals->set(Game::SHOOTOUT_PINNED_DOWN_DUDES, '[]');
        foreach ($ids as $id) {
            \Bga\Games\doomtown\cards\dt2\actions\Action_24236::clearCondition24236ByDudeId($this, $id);
            $dude = $this->getCardObjectFromDb($id);
            if ($dude instanceof Dude && $dude->ShootoutBullets !== 0) {
                $this->clearShootoutBulletsOnDude($dude);
                if (!$this->isDiscardOrBootHillLocation($dude->Location)) {
                    $playerId = (int) $dude->ControllerId;
                    $this->notifyAllPlayers(
                        'message',
                        clienttranslate('${dude_inject_code}\'s shootout bullet modifiers end'),
                        [
                            'player_id' => $playerId,
                            'player_name' => $this->getPlayerNameById($playerId),
                            'dude_inject_code' => $dude->getInjectCode(),
                            'card_id' => $dude->Id,
                            'dude' => $dude->getPropertyArray($this),
                        ]
                    );
                }
            }
        }
    }

    /**
     * Clear any remaining shootout-duration bullet modifiers on in-play Dudes
     * (e.g. Pistol Whip _24228 -1 bullets) at shootout end.
     */
    public function clearAllShootoutBullets(): void
    {
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ($dude->ShootoutBullets === 0) {
                continue;
            }
            $this->clearShootoutBulletsOnDude($dude);
            $playerId = (int) $dude->ControllerId;
            $this->notifyAllPlayers(
                'message',
                clienttranslate('${dude_inject_code}\'s shootout bullet modifiers end'),
                [
                    'player_id' => $playerId,
                    'player_name' => $this->getPlayerNameById($playerId),
                    'dude_inject_code' => $dude->getInjectCode(),
                    'card_id' => $dude->Id,
                    'dude' => $dude->getPropertyArray($this),
                ]
            );
        }
    }

    public function getPinnedDownCountForDude(int $dudeId): int
    {
        if ($dudeId <= 0) {
            return 0;
        }
        $count = 0;
        foreach ($this->getJsonIntList(Game::SHOOTOUT_PINNED_DOWN_DUDES) as $id) {
            if ($id === $dudeId) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * @return list<int>
     */
    public function getPinnedDownPosseDudeIds(string $side): array
    {
        $pinned = $this->getJsonIntList(Game::SHOOTOUT_PINNED_DOWN_DUDES);
        if (empty($pinned)) {
            return [];
        }
        $posseKey = $side === 'mark' ? Game::SHOOTOUT_MARK_POSSE : Game::SHOOTOUT_LEADER_POSSE;
        $posse = $this->getPosseIds($posseKey);
        return array_values(array_intersect($posse, array_unique($pinned)));
    }

    /**
     * Temporary Stud/Draw overrides for Shootout *panel* badges only (not board seats).
     * Keys are string dude ids → "Stud" | "Draw". Empty when no temporary effect is active.
     *
     * WHY: Future shootout abilities that change bullet type must call
     * notifyShootoutPanelBulletTypes() after mutating the source of truth
     * (globals / getEffectiveBulletType) so posse clones remind players.
     *
     * @return array<string, string>
     */
    public function getShootoutPanelBulletTypeOverrides(): array
    {
        $posseIds = [
            ...$this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE),
            ...$this->getPosseIds(Game::SHOOTOUT_MARK_POSSE),
        ];
        $overrides = [];

        // Per-dude Stud until shootout end (Jacqueline) — then Draw-until-end, then blanket Draw.
        foreach ($this->getJsonIntList(Game::SHOOTOUT_STUD_UNTIL_END) as $id) {
            if (in_array($id, $posseIds, true)) {
                $overrides[(string) $id] = 'Stud';
            }
        }

        foreach ($this->getJsonIntList(Game::SHOOTOUT_DRAW_UNTIL_END) as $id) {
            if (in_array($id, $posseIds, true)) {
                $overrides[(string) $id] = 'Draw';
            }
        }

        if ((int) $this->globals->get(Game::SHOOTOUT_ALL_DRAW_ROUND, 0) === 1) {
            foreach ($posseIds as $id) {
                $overrides[(string) (int) $id] = 'Draw';
            }
        }

        return $overrides;
    }

    /**
     * Push panel-only bullet-type reminders to clients (board seats unchanged).
     * Call whenever a shootout ability changes effective Stud/Draw for posse dudes.
     */
    public function notifyShootoutPanelBulletTypes(): void
    {
        if ((int) $this->globals->get(Game::SHOOTOUT_ACTIVE, 0) !== 1) {
            return;
        }

        $this->notifyAllPlayers(
            'shootoutPanelBulletTypes',
            '',
            [
                'all_draw_round' => (int) $this->globals->get(Game::SHOOTOUT_ALL_DRAW_ROUND, 0) === 1,
                'bullet_types' => $this->getShootoutPanelBulletTypeOverrides(),
            ]
        );
    }

    /**
     * After a Shootout Hex cast resolves: offer card Reacts, or advance plays.
     * WHY: Shared so every Hex finishCast offers the same window (Dave first).
     */
    public function finishShootoutHexCast(int $playerId, int $dudeId, int $hexId, bool $success, int $margin, bool $ended): void
    {
        $this->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0);
        $this->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_HEX_ID, 0);

        // WHY: Emptied posse ends the shootout — Draw-for-round is moot; skip React.
        if (!$ended) {
            $this->world->queueEvent(
                EventFactory::createHexCastResolvedEvent($playerId, $dudeId, $hexId, $success, $margin)
            );
            $this->world->runEvents(true);

            $reactDudeId = (int) $this->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0);
            if ($reactDudeId > 0) {
                $this->gamestate->nextState('24086');
                return;
            }
        }

        $this->advanceShootoutPlaysAfterPlay($ended);
    }

    public function clearHexCastReactPending(): void
    {
        $this->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0);
        $this->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_HEX_ID, 0);
    }

    protected function normalizeBulletType(string $shooter): string
    {
        if (stripos($shooter, 'Draw') !== false) {
            return 'Draw';
        }
        if (stripos($shooter, 'Stud') !== false) {
            return 'Stud';
        }

        // WHY: Printed dudes are Stud or Draw; empty/Bonus defaults to Stud for backups.
        return 'Stud';
    }

    /** @return 'leader'|'mark'|null */
    public function getShootoutSideForPlayer(int $playerId): ?string
    {
        if ($playerId === (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)) {
            return 'leader';
        }
        if ($playerId === (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0)) {
            return 'mark';
        }

        return null;
    }

    /**
     * @return list<Card>
     */
    protected function getGamblingHandCards(int $playerId): array
    {
        $cards = [];
        foreach ($this->cards->getCardsInLocation($this->getPlayerGamblingHandName($playerId)) as $row) {
            $cards[] = $this->getCardObjectFromDb((int) $row['id']);
        }

        return $cards;
    }

    /**
     * Queue an optional cheatin'-reveal trait offer (Philip _24066).
     *
     * @param array{dudeId:int,playerId:int,cheaterId:int} $offer
     */
    public function queueCheatinRevealTraitOffer(array $offer): void
    {
        $queue = $this->getCheatinRevealTraitQueue();
        $queue[] = [
            'dudeId' => (int) ($offer['dudeId'] ?? 0),
            'playerId' => (int) ($offer['playerId'] ?? 0),
            'cheaterId' => (int) ($offer['cheaterId'] ?? 0),
        ];
        $this->globals->set(Game::CHEATIN_REVEAL_TRAIT_QUEUE, json_encode(array_values($queue)));
    }

    /**
     * @return list<array{dudeId:int,playerId:int,cheaterId:int}>
     */
    public function getCheatinRevealTraitQueue(): array
    {
        $raw = $this->globals->get(Game::CHEATIN_REVEAL_TRAIT_QUEUE, '[]');
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $queue = [];
        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }
            $dudeId = (int) ($row['dudeId'] ?? 0);
            $playerId = (int) ($row['playerId'] ?? 0);
            if ($dudeId <= 0 || $playerId <= 0) {
                continue;
            }
            $queue[] = [
                'dudeId' => $dudeId,
                'playerId' => $playerId,
                'cheaterId' => (int) ($row['cheaterId'] ?? 0),
            ];
        }

        return $queue;
    }

    public function clearCheatinRevealTraitQueue(): void
    {
        $this->globals->set(Game::CHEATIN_REVEAL_TRAIT_QUEUE, '[]');
    }

    /**
     * Dealer-order the pending offers. Gamblin' uses the previous turn's Dealer;
     * shootout uses the current Dealer.
     */
    public function sortCheatinRevealTraitQueue(): void
    {
        $queue = $this->getCheatinRevealTraitQueue();
        if ($queue === []) {
            return;
        }

        $order = $this->getCheatinRevealTraitPlayerOrder();
        $rank = [];
        foreach ($order as $i => $playerId) {
            $rank[(int) $playerId] = $i;
        }

        usort(
            $queue,
            static function (array $a, array $b) use ($rank): int {
                $ra = $rank[(int) $a['playerId']] ?? 99;
                $rb = $rank[(int) $b['playerId']] ?? 99;
                if ($ra !== $rb) {
                    return $ra <=> $rb;
                }

                return ((int) $a['dudeId']) <=> ((int) $b['dudeId']);
            }
        );

        $this->globals->set(Game::CHEATIN_REVEAL_TRAIT_QUEUE, json_encode(array_values($queue)));
    }

    /**
     * @return list<int>
     */
    public function getCheatinRevealTraitPlayerOrder(): array
    {
        $context = (string) $this->globals->get(Game::CHEATIN_REVEAL_TRAIT_CONTEXT, '');
        $startId = $context === 'gamblin'
            ? (int) $this->globals->get(Game::GAMBLIN_TRAIT_DEALER, 0)
            : (int) $this->globals->get(Game::DEALER, 0);

        $players = $this->loadPlayersBasicInfos();
        $count = count($players);
        if ($count === 0) {
            return [];
        }
        if ($startId <= 0 || !isset($players[$startId])) {
            return array_map('intval', array_keys($players));
        }

        $order = [];
        $current = $startId;
        do {
            $order[] = $current;
            $current = (int) $this->getPlayerAfter($current);
        } while ($current !== $startId && count($order) < $count);

        return $order;
    }

    /**
     * @return array{dudeId:int,playerId:int,cheaterId:int}|null
     */
    public function peekCheatinRevealTraitOffer(): ?array
    {
        $queue = $this->getCheatinRevealTraitQueue();

        return $queue[0] ?? null;
    }

    public function isGamblinHandLegal(int $playerId): bool
    {
        return $playerId > 0
            && in_array($playerId, $this->getJsonIntList(Game::GAMBLIN_HAND_LEGAL), true);
    }

    public function popCheatinRevealTraitOffer(): void
    {
        $queue = $this->getCheatinRevealTraitQueue();
        array_shift($queue);
        $this->globals->set(Game::CHEATIN_REVEAL_TRAIT_QUEUE, json_encode(array_values($queue)));
    }

    /**
     * After cheatin'-reveal events: open the next legal optional trait, or resume
     * Gamblin' Cheatin' Resolutions / shootout Resolution.
     */
    public function stCheatinRevealTraitsCheck(): void
    {
        $this->sortCheatinRevealTraitQueue();

        while (true) {
            $offer = $this->peekCheatinRevealTraitOffer();
            if ($offer === null) {
                $context = (string) $this->globals->get(Game::CHEATIN_REVEAL_TRAIT_CONTEXT, '');
                $this->globals->set(Game::CHEATIN_REVEAL_TRAIT_CONTEXT, '');
                $this->gamestate->nextState($context === 'shootout' ? 'shootout' : 'gamblin');
                return;
            }

            $dude = $this->getCardObjectFromDb((int) $offer['dudeId']);
            $playerId = (int) $offer['playerId'];
            $handCount = $this->cards->countCardsInLocation($this->getPlayerHandName($playerId));
            $stillLegal = $dude instanceof Dude
                && $dude->isInPlay()
                && (int) $dude->ControllerId === $playerId
                && $handCount > 0;
            if ($stillLegal) {
                $this->gamestate->changeActivePlayer($playerId);
                $this->gamestate->nextState('play');
                return;
            }

            $this->popCheatinRevealTraitOffer();
        }
    }

    /**
     * @return list<int>
     */
    protected function getJsonIntList(string $globalKey): array
    {
        $raw = $this->globals->get($globalKey, '[]');
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $ids = [];
        foreach ($decoded as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @return list<int>
     */
    protected function parseShootoutCardIds(string $cardIds): array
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

    /**
     * Start casualty resolution: loser first, else leader when identical.
     */
    protected function beginCasualtySide(): void
    {
        $loserId = (int) $this->globals->get(Game::SHOOTOUT_ROUND_LOSER_ID, 0);
        $leaderPlayerId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markPlayerId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        $leaderCas = (int) $this->globals->get(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
        $markCas = (int) $this->globals->get(Game::SHOOTOUT_MARK_CASUALTIES, 0);

        $side = 'leader';
        if ($loserId === $markPlayerId && $markCas > 0) {
            $side = 'mark';
        } elseif ($loserId === $leaderPlayerId && $leaderCas > 0) {
            $side = 'leader';
        } elseif ($leaderCas <= 0 && $markCas > 0) {
            $side = 'mark';
        }

        $this->activateCasualtySide($side);
    }

    protected function activateCasualtySide(string $side): void
    {
        $remaining = $side === 'leader'
            ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_CASUALTIES, 0)
            : (int) $this->globals->get(Game::SHOOTOUT_MARK_CASUALTIES, 0);
        $playerId = $side === 'leader'
            ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)
            : (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);

        $this->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, $side);
        $this->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, $remaining);
        if ($playerId > 0) {
            $this->gamestate->changeActivePlayer($playerId);
            // WHY: Taking casualties is a major shootout decision — bank thinking time.
            $this->giveExtraTime($playerId);
        }
    }

    /**
     * @return bool true if another side still owes casualties
     */
    protected function advanceCasualtySide(): bool
    {
        $current = (string) $this->globals->get(Game::SHOOTOUT_ACTIVE_SIDE, '');
        $leaderCas = (int) $this->globals->get(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
        $markCas = (int) $this->globals->get(Game::SHOOTOUT_MARK_CASUALTIES, 0);

        if ($current === 'leader' && $markCas > 0) {
            $this->activateCasualtySide('mark');
            return true;
        }
        if ($current === 'mark' && $leaderCas > 0) {
            $this->activateCasualtySide('leader');
            return true;
        }

        return false;
    }

    protected function beginFleeSide(): void
    {
        $this->globals->set(Game::SHOOTOUT_FLEE_DONE, '[]');

        $loserId = (int) $this->globals->get(Game::SHOOTOUT_ROUND_LOSER_ID, 0);
        $leaderPlayerId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markPlayerId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);

        $side = 'leader';
        if ($loserId === $markPlayerId) {
            $side = 'mark';
        } elseif ($loserId === $leaderPlayerId) {
            $side = 'leader';
        }

        // Skip empty posses when deciding flee order.
        if ($this->getPosseIds(
            $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE
        ) === []) {
            $side = $side === 'leader' ? 'mark' : 'leader';
        }

        // Both empty → shootout already over (caller should have ended).
        if ($this->getPosseIds(
            $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE
        ) === []) {
            $this->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, '');
            return;
        }

        $this->activateFleeSide($side);
    }

    protected function activateFleeSide(string $side): void
    {
        $playerId = $side === 'leader'
            ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)
            : (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        $this->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, $side);
        if ($playerId > 0) {
            $this->gamestate->changeActivePlayer($playerId);
            // WHY: Flee-or-fight is a major shootout decision — bank thinking time.
            $this->giveExtraTime($playerId);
        }
    }

    /**
     * @return bool true if the other side still needs to decide flee/fight
     */
    protected function advanceFleeSide(): bool
    {
        $current = (string) $this->globals->get(Game::SHOOTOUT_ACTIVE_SIDE, '');
        $other = $current === 'leader' ? 'mark' : 'leader';
        $otherPosse = $this->getPosseIds(
            $other === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE
        );

        $doneRaw = $this->globals->get(Game::SHOOTOUT_FLEE_DONE, '[]');
        $doneSides = is_string($doneRaw) ? (json_decode($doneRaw, true) ?: []) : [];
        if (!is_array($doneSides)) {
            $doneSides = [];
        }
        $doneSides[] = $current;
        $doneSides = array_values(array_unique($doneSides));
        $this->globals->set(Game::SHOOTOUT_FLEE_DONE, json_encode($doneSides));

        if ($otherPosse !== [] && !in_array($other, $doneSides, true)) {
            $this->activateFleeSide($other);
            return true;
        }

        $this->globals->set(Game::SHOOTOUT_FLEE_DONE, '[]');

        return false;
    }

    protected function isAnyPosseEmpty(): bool
    {
        return $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE) === []
            || $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE) === [];
    }

    /**
     * DT2e: a shootout ends as soon as either posse is empty (no flee window
     * unless casualties emptied it). Resume hubs pass 'shootoutEnd'; windows pass 'end'.
     */
    protected function endShootoutIfAnyPosseEmpty(string $transition = 'end'): bool
    {
        if ((int) $this->globals->get(Game::SHOOTOUT_ACTIVE, 0) !== 1) {
            return false;
        }
        if (!$this->isAnyPosseEmpty()) {
            return false;
        }

        $this->notifyAllPlayers(
            'message',
            clienttranslate('The shootout ends because a posse is empty'),
            []
        );
        $this->gamestate->nextState($transition);

        return true;
    }

    /**
     * @param 'discard'|'ace'|'sendHome' $mode
     */
    protected function applyShootoutCasualty(int $cardId, string $mode): void
    {
        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $side = (string) $this->globals->get(Game::SHOOTOUT_ACTIVE_SIDE, '');
        if ($side !== 'leader' && $side !== 'mark') {
            throw new UserException(clienttranslate('It is not your turn to suffer casualties'));
        }
        $sidePlayerId = $side === 'leader'
            ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)
            : (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        if ($playerId !== $sidePlayerId) {
            throw new UserException(clienttranslate('It is not your turn to suffer casualties'));
        }

        $remaining = (int) $this->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0);
        if ($remaining <= 0) {
            throw new UserException(clienttranslate('You have no casualties left to suffer'));
        }

        $card = $this->getCardObjectFromDb($cardId);
        $pinnedIds = $this->getPinnedDownPosseDudeIds($side);
        if (!empty($pinnedIds) && (!$card instanceof Dude || !in_array($card->Id, $pinnedIds, true))) {
            throw new UserException(clienttranslate('A Pinned Down Dude must be selected as the first casualty'));
        }
        $cover = 0;
        $aceBonus = 0;

        if ($card instanceof Dude) {
            $posseKey = $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE;
            $posse = $this->getPosseIds($posseKey);
            if (!in_array($card->Id, $posse, true)) {
                throw new UserException(clienttranslate('That Dude is not in your posse'));
            }
            $harrowed = $card->hasKeyword('Harrowed');
            if ($mode === 'discard') {
                $cover = $harrowed ? 2 : 1;
                if ($cover > $remaining) {
                    throw new UserException(clienttranslate('That would suffer excess casualties'));
                }
                $this->assertCasualtyChoiceMaximizes($side, $remaining, $cover, $card->Id, null);
                $this->discardDudeFromPosseAsCasualty($card, $side);
            } elseif ($mode === 'ace') {
                $cover = $harrowed ? 3 : 2;
                $aceBonus = max(0, $card->getCasualtyAceRemainingReduction());
                if ($cover > $remaining) {
                    throw new UserException(clienttranslate('That would suffer excess casualties'));
                }
                // WHY effective cover for maximize: Brute-style ace clears base + bonus
                // remaining, but excess gate above still uses base cover only.
                $effectiveCover = min($cover + $aceBonus, $remaining);
                $this->assertCasualtyChoiceMaximizes($side, $remaining, $effectiveCover, $card->Id, null);
                $this->aceDudeFromPosseAsCasualty($card, $side);
            } elseif ($mode === 'sendHome') {
                if (!$harrowed) {
                    throw new UserException(clienttranslate('Only a Harrowed Dude can be sent home as a casualty'));
                }
                $cover = 1;
                if ($cover > $remaining) {
                    throw new UserException(clienttranslate('That would suffer excess casualties'));
                }
                $this->assertCasualtyChoiceMaximizes($side, $remaining, $cover, $card->Id, null);
                $this->sendDudeHomeBootedFromPosse(
                    $card,
                    $side,
                    clienttranslate('is sent home as a casualty')
                );
            } else {
                throw new UserException(clienttranslate('Invalid casualty choice'));
            }
        } elseif ($card instanceof Goods && $card->hasKeyword('Sidekick') && $mode === 'discard') {
            $cover = 1;
            if ($cover > $remaining) {
                throw new UserException(clienttranslate('That would suffer excess casualties'));
            }
            if (!$this->isSidekickInActivePosse($card, $side)) {
                throw new UserException(clienttranslate('That Sidekick is not in your posse'));
            }
            $this->assertCasualtyChoiceMaximizes($side, $remaining, $cover, null, $card->Id);
            $this->discardSidekickAsCasualty($card);
        } else {
            throw new UserException(clienttranslate('Choose a Dude or Sidekick in your posse'));
        }

        $remaining -= $cover;
        // Printed "reduce remaining casualties by N" after acing to cover lumps (The Brute).
        if ($aceBonus > 0 && $remaining > 0) {
            $reduced = min($aceBonus, $remaining);
            $remaining -= $reduced;
            $this->notifyAllPlayers(
                'message',
                clienttranslate('${card_inject_code} reduces remaining casualties by ${amount}'),
                [
                    'card_inject_code' => $card->getInjectCode(),
                    'amount' => $reduced,
                ]
            );
        }
        $this->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, $remaining);
        if ($side === 'leader') {
            $this->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, $remaining);
        } else {
            $this->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, $remaining);
        }

        if ($remaining > 0 && $this->maxCoverableCasualtiesForSide($side) > 0) {
            $this->gamestate->nextState('next');
            return;
        }

        // Nothing left that can cover more — clear leftover mandatory shortfall.
        $this->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, 0);
        if ($side === 'leader') {
            $this->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
        } else {
            $this->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, 0);
        }

        if ($this->advanceCasualtySide()) {
            $this->gamestate->nextState('next');
            return;
        }

        // Emptied by casualties: survivor still gets flee; emptied both → end.
        if ($this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE) === []
            && $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE) === []
        ) {
            $this->gamestate->nextState('end');
            return;
        }

        $this->beginFleeSide();
        if ((string) $this->globals->get(Game::SHOOTOUT_ACTIVE_SIDE, '') === '') {
            $this->gamestate->nextState('end');
            return;
        }
        $this->gamestate->nextState('flee');
    }

    protected function isSidekickInActivePosse(Goods $goods, string $side): bool
    {
        $posse = $this->getPosseIds(
            $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE
        );
        foreach ($posse as $dudeId) {
            foreach ($this->getGoodsAttachedToDude($dudeId) as $attached) {
                if ($attached->Id === $goods->Id) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Posse as a casualty-coverage model: one entry per Dude with how many of its
     * attached Sidekicks are still discardable.
     *
     * @return list<array{id: int, harrowed: bool, sidekicks: int, aceBonus: int}>
     */
    protected function getCasualtyPosseModel(string $side): array
    {
        $model = [];
        $posse = $this->getPosseIds(
            $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE
        );
        foreach ($posse as $id) {
            $dude = $this->getCardObjectFromDb($id);
            if (!$dude instanceof Dude) {
                continue;
            }
            $sidekicks = 0;
            foreach ($this->getGoodsAttachedToDude($dude->Id) as $goods) {
                if ($goods->hasKeyword('Sidekick')) {
                    $sidekicks++;
                }
            }
            $model[] = [
                'id' => (int) $dude->Id,
                'harrowed' => $dude->hasKeyword('Harrowed'),
                'sidekicks' => $sidekicks,
                'aceBonus' => max(0, $dude->getCasualtyAceRemainingReduction()),
            ];
        }

        return $model;
    }

    /**
     * Largest total casualty coverage a posse can reach without exceeding $limit.
     *
     * Each Dude contributes either (a) it stays and discards 0..N of its Sidekicks
     * (1 each), or (b) it leaves: discard / send-home exact covers, or ace where
     * the base ace (2 / Harrowed 3) must fit entirely and aceBonus may partially
     * fill up to $limit (The Brute — cannot ace for 1 remaining, but can ace for 3
     * when bonus would have been 4).
     *
     * @param list<array{id: int, harrowed: bool, sidekicks: int, aceBonus?: int}> $model
     */
    public function maxCasualtyCoverage(array $model, int $limit): int
    {
        if ($limit <= 0) {
            return 0;
        }
        $reach = [0 => true];
        foreach ($model as $dude) {
            $aceBonus = max(0, (int) ($dude['aceBonus'] ?? 0));
            $baseAce = !empty($dude['harrowed']) ? 3 : 2;
            $exactLeaves = !empty($dude['harrowed']) ? [1, 2] : [1];
            $sidekickOpts = range(0, (int) $dude['sidekicks']);
            $next = [];
            foreach (array_keys($reach) as $sum) {
                foreach ($sidekickOpts as $sidekicks) {
                    $total = $sum + $sidekicks;
                    if ($total <= $limit) {
                        $next[$total] = true;
                    }
                }
                foreach ($exactLeaves as $leave) {
                    $total = $sum + $leave;
                    if ($total <= $limit) {
                        $next[$total] = true;
                    }
                }
                // Ace: base cover cannot partially apply (excess rule); bonus can.
                if ($sum + $baseAce <= $limit) {
                    $next[min($limit, $sum + $baseAce + $aceBonus)] = true;
                }
            }
            $reach = $next;
        }

        return max(array_keys($reach));
    }

    /**
     * Rulebook (Take Your Lumps): "You are required to do all that you can to suffer
     * all of your casualties" without suffering excess. A choice is only legal if the
     * posse can still reach the best achievable total afterwards — so a lone Dude
     * facing 2 casualties must be aced, not discarded.
     */
    protected function assertCasualtyChoiceMaximizes(
        string $side,
        int $remaining,
        int $cover,
        ?int $removedDudeId,
        ?int $removedSidekickId
    ): void {
        $model = $this->getCasualtyPosseModel($side);
        $best = $this->maxCasualtyCoverage($model, $remaining);

        $after = [];
        foreach ($model as $entry) {
            if ($removedDudeId !== null && $entry['id'] === $removedDudeId) {
                continue;
            }
            if ($removedSidekickId !== null) {
                foreach ($this->getGoodsAttachedToDude($entry['id']) as $goods) {
                    if ($goods->Id === $removedSidekickId) {
                        $entry['sidekicks'] = max(0, $entry['sidekicks'] - 1);
                    }
                }
            }
            $after[] = $entry;
        }

        if ($cover + $this->maxCasualtyCoverage($after, $remaining - $cover) < $best) {
            throw new UserException(clienttranslate(
                'You must suffer as many casualties as you can — choose a different option'
            ));
        }
    }

    /**
     * Which casualty modes are legal for each posse Dude right now (client buttons).
     *
     * @return array<int, list<string>> dude id => subset of discard / ace / sendHome
     */
    protected function getCasualtyAllowedModes(string $side, int $remaining): array
    {
        $allowed = [];
        $pinnedIds = $this->getPinnedDownPosseDudeIds($side);
        foreach ($this->getCasualtyPosseModel($side) as $entry) {
            if (!empty($pinnedIds) && !in_array($entry['id'], $pinnedIds, true)) {
                $allowed[$entry['id']] = [];
                continue;
            }
            $modes = [];
            $aceBonus = max(0, (int) ($entry['aceBonus'] ?? 0));
            // Excess gate uses base ace cover; maximize uses effective (base + bonus).
            $options = $entry['harrowed']
                ? ['sendHome' => [1, 1], 'discard' => [2, 2], 'ace' => [3, 3 + $aceBonus]]
                : ['discard' => [1, 1], 'ace' => [2, 2 + $aceBonus]];
            foreach ($options as $mode => [$baseCover, $effectiveCover]) {
                if ($baseCover > $remaining) {
                    continue;
                }
                try {
                    $this->assertCasualtyChoiceMaximizes(
                        $side,
                        $remaining,
                        min($effectiveCover, $remaining),
                        $entry['id'],
                        null
                    );
                    $modes[] = $mode;
                } catch (UserException $e) {
                    // Not legal under the "suffer all you can" rule.
                }
            }
            $allowed[$entry['id']] = $modes;
        }

        return $allowed;
    }

    protected function maxCoverableCasualtiesForSide(string $side): int
    {
        $max = 0;
        $posse = $this->getPosseIds(
            $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE
        );
        foreach ($posse as $id) {
            $dude = $this->getCardObjectFromDb($id);
            if (!$dude instanceof Dude) {
                continue;
            }
            $baseAce = $dude->hasKeyword('Harrowed') ? 3 : 2;
            $max = max($max, $baseAce + max(0, $dude->getCasualtyAceRemainingReduction()));
            foreach ($this->getGoodsAttachedToDude($dude->Id) as $goods) {
                if ($goods->hasKeyword('Sidekick')) {
                    $max = max($max, 1);
                }
            }
        }

        return $max;
    }

    protected function discardDudeFromPosseAsCasualty(Dude $dude, string $side): void
    {
        $this->awardBountyForCasualty($dude);
        $this->removeDudeFromPosse($dude->Id, $side);
        $this->discardAttachmentsToOwnersDiscard($dude);
        $ownerId = $dude->OwnerId > 0 ? $dude->OwnerId : (int) $dude->ControllerId;
        $from = $dude->Location;
        $this->world->queueEvent(EventFactory::createDudeDiscardedEvent(
            $ownerId,
            $dude->Id,
            $from,
            0,
            false
        ));
        // Apply immediately so posse / board stay consistent within the casualty click.
        // skipTransitions: shootoutCasualties has no endOfEvents (GS1).
        $this->world->runEvents(true);
        $this->notifyPosseSync();
    }

    protected function aceDudeFromPosseAsCasualty(Dude $dude, string $side): void
    {
        $this->awardBountyForCasualty($dude);
        $this->removeDudeFromPosse($dude->Id, $side);
        $this->discardAttachmentsToOwnersDiscard($dude);

        $ownerId = $dude->OwnerId > 0 ? $dude->OwnerId : (int) $dude->ControllerId;
        $from = $dude->Location;
        $this->world->queueEvent(EventFactory::createDudeAcedEvent(
            $ownerId,
            $dude->Id,
            $from,
            0,
            false
        ));
        // Apply immediately so posse / board stay consistent within the casualty click.
        // skipTransitions: shootoutCasualties has no endOfEvents (GS1).
        $this->world->runEvents(true);
        $this->notifyPosseSync();
    }

    protected function discardSidekickAsCasualty(Goods $goods): void
    {
        $ownerId = $goods->OwnerId > 0 ? $goods->OwnerId : (int) $goods->ControllerId;
        $from = $goods->Location;
        $this->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
            $ownerId,
            $goods->Id,
            $from,
            0,
            false
        ));
        // skipTransitions: shootoutCasualties has no endOfEvents (GS1).
        $this->world->runEvents(true);

        // Refresh host Dude modified stats if still in play.
        if (preg_match('/^Dude-(\d+)$/', $from, $m) === 1) {
            $host = $this->getCardObjectFromDb((int) $m[1]);
            if ($host instanceof Dude) {
                $this->refreshDudeAttachmentBonuses($host, $goods->Id);
            }
        }
    }

    protected function sendDudeHomeBootedFromPosse(
        Dude $dude,
        string $side,
        string $reasonPhrase
    ): void {
        $playerId = (int) $dude->ControllerId;
        $home = $this->getPlayerHomeName($playerId);
        $from = $dude->Location;
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? '';

        $this->removeDudeFromPosse($dude->Id, $side);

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
            $props = $dude->getPropertyArray($this);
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
                    'dude' => $props,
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

        $this->notifyPosseSync();
    }

    public function removeDudeFromShootoutPosseIfPresent(int $dudeId): bool
    {
        $removed = false;
        if (in_array($dudeId, $this->getJsonIntList(Game::SHOOTOUT_LEADER_POSSE), true)) {
            $this->removeDudeFromPosse($dudeId, 'leader');
            $removed = true;
        }
        if (in_array($dudeId, $this->getJsonIntList(Game::SHOOTOUT_MARK_POSSE), true)) {
            $this->removeDudeFromPosse($dudeId, 'mark');
            $removed = true;
        }

        return $removed;
    }

    protected function removeDudeFromPosse(int $dudeId, string $side): void
    {
        $posseKey = $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE;
        $posse = array_values(array_filter(
            $this->getPosseIds($posseKey),
            static fn(int $id) => $id !== $dudeId
        ));
        $this->setPosseIds($posseKey, $posse);

        if ((int) $this->globals->get(Game::SHOOTOUT_LEADER_SHOOTER_ID, 0) === $dudeId) {
            $this->globals->set(Game::SHOOTOUT_LEADER_SHOOTER_ID, 0);
        }
        if ((int) $this->globals->get(Game::SHOOTOUT_MARK_SHOOTER_ID, 0) === $dudeId) {
            $this->globals->set(Game::SHOOTOUT_MARK_SHOOTER_ID, 0);
        }
    }

    protected function discardAttachmentsToOwnersDiscard(Dude $dude): void
    {
        // WHY: goods AND spells — both live under Dude-{id}; spells left behind would be
        // stranded in a location no board seat renders once the host leaves play.
        foreach ($this->getCardsAttachedToDude($dude->Id) as $goods) {
            $ownerId = $goods->OwnerId > 0 ? $goods->OwnerId : (int) $dude->OwnerId;
            $discard = $this->getPlayerDiscardName($ownerId);
            $from = $goods->Location;
            $this->moveCard($goods->Id, $discard, $ownerId, $goods);
            $goods->resetCard();
            $goods->Location = $discard;
            $goods->IsUpdated = true;
            $this->updateCardObjectInDb($goods);

            // WHY cardDiscardedFromPlay (not the log-only notif): these attachments left
            // play silently, so the client never removed their board/panel faces or
            // bumped the discard count. The same notif the sidekick-casualty path uses
            // logs the line AND syncs the UI.
            $this->notifyAllPlayers(
                'cardDiscardedFromPlay',
                clienttranslate('${player_name} discards ${card_inject_code} from play'),
                [
                    'player_id' => $ownerId,
                    'player_name' => $this->getPlayerNameById($ownerId),
                    'card_id' => $goods->Id,
                    'card_inject_code' => $goods->getInjectCode(),
                    'from_location' => $from,
                    'card' => $goods->getPropertyArray($this),
                    'discard' => $this->getCardPropertiesInPlayerDiscard($ownerId),
                ]
            );
        }
    }

    protected function awardBountyForCasualty(Dude $dude): void
    {
        $bounty = (int) $dude->Bounty;
        if ($bounty <= 0) {
            return;
        }

        $victimId = (int) $dude->ControllerId;
        $leaderId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        $collectorId = $victimId === $leaderId ? $markId : $leaderId;
        if ($collectorId <= 0 || $collectorId === $victimId) {
            return;
        }

        $row = $this->getObjectFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$collectorId}"
        );
        $stash = (int) ($row['player_stash'] ?? 0) + $bounty;
        $this->DbQuery(
            "UPDATE player SET player_stash = {$stash} WHERE player_id = {$collectorId}"
        );

        $players = $this->loadPlayersBasicInfos();
        $this->notifyAllPlayers(
            'bountyCollected',
            clienttranslate('${player_name} collects ${bounty} Ghost Rock bounty from ${card_inject_code} (Stash: ${stash})'),
            [
                'player_id' => $collectorId,
                'player_name' => $players[$collectorId]['player_name'] ?? '',
                'bounty' => $bounty,
                'stash' => $stash,
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
            ]
        );
    }

    /**
     * Spawn a 2-stud Gunslinger token (_24261) into $playerId's active shootout posse at $shootoutLocation.
     */
    public function spawnGunslingerTokenInPosse(int $playerId, string $shootoutLocation): Dude
    {
        $side = $this->getShootoutSideForPlayer($playerId);
        if ($side === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $token = $this->createCardInLocation('24261', $shootoutLocation, $playerId, $playerId);
        if (!$token instanceof Dude) {
            throw new UserException(clienttranslate('Unable to create Gunslinger token'));
        }
        $this->world->addCardToWorld($token);

        $posseKey = $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE;
        $posseIds = $this->getPosseIds($posseKey);
        if (!in_array($token->Id, $posseIds, true)) {
            $posseIds[] = $token->Id;
            $this->setPosseIds($posseKey, $posseIds);
        }

        $this->notifyAllPlayers(
            'tokenEnteredPlay',
            '',
            [
                'player_id' => $playerId,
                'card_id' => $token->Id,
                'location' => $shootoutLocation,
                'dude' => $token->getPropertyArray($this),
            ]
        );
        $this->notifyPosseSync();
        $this->fireDudeJoinedPosse($token->Id, $playerId, $side, 'shootout');

        return $token;
    }

    /**
     * Spawn a 2-stud Gunslinger token (_24261) at a play location, unbooted, not yet in a posse.
     *
     * WHY a Noon entry: spawnGunslingerTokenInPosse requires an active shootout side, and
     * spawnGunslingerTokenInJobLeaderPosse requires a forming job. Bounty Hunter (_24238)
     * enters the token at a wanted dude's location, then issues a callout; stShootoutBegin
     * seeds the posse from CALL_OUT_LEADER_ID.
     */
    public function spawnGunslingerTokenAtLocation(int $playerId, string $location): Dude
    {
        if (!$this->isValidPlayLocation($location)) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $token = $this->createCardInLocation('24261', $location, $playerId, $playerId);
        if (!$token instanceof Dude) {
            throw new UserException(clienttranslate('Unable to create Gunslinger token'));
        }
        $this->world->addCardToWorld($token);

        $players = $this->loadPlayersBasicInfos();
        $this->notifyAllPlayers(
            'tokenEnteredPlay',
            clienttranslate('${player_name} brings ${card_inject_code} into play'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? '',
                'card_id' => $token->Id,
                'card_inject_code' => $token->getInjectCode(),
                'location' => $location,
                'dude' => $token->getPropertyArray($this),
            ]
        );

        return $token;
    }

    /**
     * Spawn a 2-stud Gunslinger token into the forming job leader posse (Harry _24073).
     *
     * WHY a separate entry: spawnGunslingerTokenInPosse requires an active shootout side.
     * Harry's token enters during Job formation, before any shootout exists. The token
     * enters at the leader's current location so it rides the later move to the mark.
     */
    public function spawnGunslingerTokenInJobLeaderPosse(int $playerId): Dude
    {
        $leaderId = (int) $this->globals->get(Game::JOB_LEADER_ID, 0);
        $leader = $leaderId > 0 ? $this->getCardObjectFromDb($leaderId) : null;
        if (!$leader instanceof Dude || (int) $leader->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $location = (string) $leader->Location;
        $token = $this->createCardInLocation('24261', $location, $playerId, $playerId);
        if (!$token instanceof Dude) {
            throw new UserException(clienttranslate('Unable to create Gunslinger token'));
        }
        // Printed: "enters play booted".
        $token->Booted = true;
        $token->IsUpdated = true;
        $this->updateCardObjectInDb($token);
        $this->world->addCardToWorld($token);

        $posseIds = $this->getJobPosseIds(Game::JOB_LEADER_POSSE);
        if (!in_array($token->Id, $posseIds, true)) {
            $posseIds[] = $token->Id;
            $this->setJobPosseIds(Game::JOB_LEADER_POSSE, $posseIds);
        }

        $players = $this->loadPlayersBasicInfos();
        $this->notifyAllPlayers(
            'tokenEnteredPlay',
            clienttranslate('${player_name} brings ${card_inject_code} into play booted'),
            [
                'player_id' => $playerId,
                'player_name' => $players[$playerId]['player_name'] ?? '',
                'card_id' => $token->Id,
                'card_inject_code' => $token->getInjectCode(),
                'location' => $location,
                'dude' => $token->getPropertyArray($this),
            ]
        );
        $this->notifyAllPlayers(
            'jobPosseUpdated',
            '',
            [
                'side' => 'leader',
                'leader_posse' => $this->getJobPosseIds(Game::JOB_LEADER_POSSE),
                'mark_posse' => $this->getJobPosseIds(Game::JOB_MARK_POSSE),
            ]
        );
        $this->fireDudeJoinedPosse($token->Id, $playerId, 'leader', 'job');

        return $token;
    }

    /**
     * Join a Dude to $playerId's posse via a card ability (e.g. La Quema _24145
     * "This dude joins your posse (moving if necessary)").
     *
     * Moves the Dude to the shootout location if needed (without booting them —
     * ability costs are paid by the caller), applies Private deed shootout bounty,
     * updates the posse list + panel, and fires EventDudeJoinedPosse.
     *
     * @return bool true if the Dude joined the posse; false if already in posse or not a participant
     */
    public function joinDudeToPosseByAbility(Dude $dude, int $playerId): bool
    {
        $leaderPlayerId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $markPlayerId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
        $side = null;
        if ($playerId === $leaderPlayerId) {
            $side = 'leader';
        } elseif ($playerId === $markPlayerId) {
            $side = 'mark';
        }
        if ($side === null) {
            return false;
        }

        $posseKey = $side === 'leader' ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE;
        $posse = $this->getPosseIds($posseKey);
        if (in_array($dude->Id, $posse, true)) {
            return false;
        }

        $shootoutLocation = (string) $this->globals->get(Game::SHOOTOUT_LOCATION, '');
        $players = $this->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $this->getActivePlayerName();
        $from = $dude->Location;

        if ($shootoutLocation !== '' && $from !== $shootoutLocation) {
            $locationArg = $this->parseDeedIdFromLocation($shootoutLocation) ?? $playerId;
            $this->moveCard($dude->Id, $shootoutLocation, $locationArg, $dude);
            $props = $dude->getPropertyArray($this);
            $deedId = $this->parseDeedIdFromLocation($shootoutLocation);
            if ($deedId !== null) {
                $props['deedId'] = $deedId;
            }
            $destArgs = [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'destination' => $this->getPlayLocationLabel($shootoutLocation, $playerId),
                'from_location' => $from,
                'to_location' => $shootoutLocation,
                'booted' => $dude->Booted,
                'dude' => $props,
            ];
            if ($deedId !== null) {
                $destDeed = $this->getCardObjectFromDb($deedId);
                if ($destDeed instanceof Deed) {
                    $destArgs['destination'] = $destDeed->getInjectCode();
                } else {
                    $destArgs['i18n'] = ['destination'];
                }
            } else {
                $destArgs['i18n'] = ['destination'];
            }
            $this->notifyAllPlayers(
                'moveDude',
                clienttranslate('${player_name} moves ${card_inject_code} into the shootout'),
                $destArgs
            );
            $this->refreshDeedControlAfterMove($from, $shootoutLocation);
        }

        if ($shootoutLocation !== '') {
            $this->applyPrivateShootoutBounty($dude, $shootoutLocation);
        }

        $posse[] = $dude->Id;
        $this->setPosseIds($posseKey, $posse);

        $this->notifyAllPlayers(
            'posseJoined',
            clienttranslate('${player_name} adds ${card_inject_code} to their posse'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $dude->Id,
                'card_inject_code' => $dude->getInjectCode(),
                'side' => $side,
                'dude' => $dude->getPropertyArray($this),
                'leader_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE)
                ),
                'mark_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE)
                ),
            ]
        );
        $this->notifyPosseSync();

        // WHY: Join-triggered card abilities (Mahogany mill, Jacqueline Stud, …) run after
        // the posse list + public join notif so clients see the join first.
        $this->fireDudeJoinedPosse($dude->Id, $playerId, $side, 'shootout');

        return true;
    }

    public function notifyPosseSync(): void
    {
        // WHY before shipping posse props: a dude joining with an unbooted gun can
        // shut off Bowie Knife on the other side.
        $this->refreshConditionalGoodsAttachmentBonuses();
        $this->notifyAllPlayers(
            'posseFormed',
            '',
            [
                'player_id' => 0,
                'player_name' => '',
                'side' => '',
                'leader_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_LEADER_POSSE)
                ),
                'mark_posse' => $this->getPossePropertyArrays(
                    $this->getPosseIds(Game::SHOOTOUT_MARK_POSSE)
                ),
            ]
        );
    }
}
