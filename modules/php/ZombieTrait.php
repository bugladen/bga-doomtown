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
 * ZombieTrait.php
 *
 * Auto-play for players who quit mid-table.
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\Games\doomtown\EventFactory;

trait ZombieTrait
{
    /**
     * Called each time it is the turn of a player who has quit (= "zombie").
     *
     * Important: this runs from the gameserver cron path, not a browser. There is
     * no current player — never use getCurrentPlayerId() / getCurrentPlayerName().
     *
     * @param array{ type: string, name: string } $state
     * @throws \feException if the zombie mode is not supported at this game state
     */
    protected function doZombieTurn(array $state, int $playerId): void
    {
        $stateName = $state['name'];

        if ($state['type'] === 'activeplayer') {
            switch ($stateName) {
                case 'playerReaction':
                    // Skip React; resume the event hub.
                    $this->gamestate->nextState('done');
                    break;

                case 'playerPayForReaction':
                    // Back out of pay UI rather than inventing a payment.
                    $this->gamestate->nextState('back');
                    break;

                case 'chooseNextReaction':
                    // Release nothing new; resume the event hub.
                    $this->gamestate->nextState('');
                    break;

                case 'highNoon':
                    // Prefer pass — zombie should not invent Noon plays.
                    $this->notifyAllPlayers(
                        'message',
                        clienttranslate('${player_name} passes'),
                        [
                            'player_id' => $playerId,
                            'player_name' => $this->getPlayerNameById($playerId),
                        ]
                    );
                    $this->advanceHighNoonAfterPass();
                    break;

                case 'highNoonBuildDeed':
                    // Abort deed choice rather than inventing a build.
                    $this->gamestate->nextState('back');
                    break;

                case 'highNoonMoveSelectDude':
                case 'highNoonMoveSelectDestination':
                    // Abort move rather than inventing a destination.
                    $this->globals->set(Game::MOVE_DUDE_CARD_ID, 0);
                    $this->gamestate->nextState('back');
                    break;

                case 'highNoonActinChooseAction':
                    // Abort Actin' list rather than inventing a pick.
                    $this->globals->set(Game::CHOSEN_ACTION, '');
                    $this->gamestate->nextState('back');
                    break;

                case 'highNoonInHandActionChooseLeader':
                    $this->globals->set(Game::CHOSEN_ACTION, '');
                    $this->clearJobState();
                    $this->gamestate->nextState('back');
                    break;

                case 'jobFormLeaderPosse':
                case 'jobFormMarkPosse':
                    // Advance formation without inventing joins.
                    $this->actDoneFormingJobPosse();
                    break;

                case 'highNoon24012':
                    // Abort Actin' rather than inventing a Sloane target.
                    $this->globals->set(Game::CHOSEN_ACTION, '');
                    $this->gamestate->nextState('back');
                    break;

                case 'nightfallBegin24012':
                    // Prefer Ghost Rock; permanent CP needs a valid pending Dude.
                    $this->gamestate->nextState('events');
                    break;

                case 'highNoonBuyGoodsSelectGoods':
                case 'highNoonBuyGoodsSelectDude':
                    // Abort buy rather than inventing an attachment.
                    $this->globals->set(Game::BUY_GOODS_CARD_ID, 0);
                    $this->gamestate->nextState('back');
                    break;

                case 'highNoonLearnSpellSelectSpell':
                case 'highNoonLearnSpellSelectDude':
                    // Abort learn rather than inventing an attachment.
                    $this->globals->set(Game::LEARN_SPELL_CARD_ID, 0);
                    $this->gamestate->nextState('back');
                    break;

                case 'highNoonInventGadgetSelectGadget':
                case 'highNoonInventGadgetSelectInventor':
                    $this->globals->set(Game::INVENT_GADGET_CARD_ID, 0);
                    $this->globals->set(Game::INVENT_GADGET_INVENTOR_ID, 0);
                    $this->gamestate->nextState('back');
                    break;

                case 'highNoonInventGadgetJoker':
                    $this->resolveInventGadgetJokerValueForPlayer($activePlayer, 13);
                    break;

                case 'highNoonInventGadgetPlaceDeed':
                    $this->placeInventedDeedForPlayer($activePlayer, 'left');
                    break;

                case 'highNoonRecruitDude':
                    // Abort recruit rather than inventing a hire.
                    $this->gamestate->nextState('back');
                    break;

                case 'highNoonCallOutSelectLeader':
                case 'highNoonCallOutSelectMark':
                    $this->clearCallOutStaging();
                    $this->gamestate->nextState('back');
                    break;

                case 'highNoonCallOutRespond':
                    // Prefer refuse when legal; otherwise accept. Avoid act* (no current player).
                    $markId = (int) $this->globals->get(Game::CALL_OUT_MARK_ID, 0);
                    $mark = $markId > 0 ? $this->getCardObjectFromDb($markId) : null;
                    if ($mark instanceof \Bga\Games\doomtown\cards\Dude && !$mark->Booted) {
                        $leaderId = (int) $this->globals->get(Game::CALL_OUT_LEADER_ID, 0);
                        $leader = $leaderId > 0 ? $this->getCardObjectFromDb($leaderId) : null;
                        $callerId = $leader instanceof \Bga\Games\doomtown\cards\Dude
                            ? (int) $leader->ControllerId
                            : 0;
                        $from = $mark->Location;
                        $home = $this->getPlayerHomeName($playerId);
                        // WHY persistDudeBooted: Hustings (_24110) lifts if the mark boots at home.
                        $this->persistDudeBooted($mark, true);
                        $this->notifyAllPlayers(
                            'cardBooted',
                            clienttranslate('${player_name} boots ${card_inject_code}'),
                            [
                                'player_id' => $playerId,
                                'player_name' => $this->getPlayerNameById($playerId),
                                'card_id' => $mark->Id,
                                'card_inject_code' => $mark->getInjectCode(),
                            ]
                        );
                        if ($from !== $home) {
                            $this->moveCard($mark->Id, $home, $playerId, $mark);
                            $this->notifyAllPlayers(
                                'moveDude',
                                clienttranslate('${player_name} refuses the callout; ${card_inject_code} runs home'),
                                [
                                    'player_id' => $playerId,
                                    'player_name' => $this->getPlayerNameById($playerId),
                                    'card_id' => $mark->Id,
                                    'card_inject_code' => $mark->getInjectCode(),
                                    'destination' => clienttranslate('home'),
                                    'i18n' => ['destination'],
                                    'from_location' => $from,
                                    'to_location' => $home,
                                    'booted' => true,
                                    'dude' => $mark->getPropertyArray($this),
                                ]
                            );
                            $this->refreshDeedControlAfterMove($from, $home);
                        }
                        $this->clearCallOutStaging();
                        if ($callerId > 0) {
                            $this->gamestate->changeActivePlayer($callerId);
                        }
                        $this->advanceHighNoonAfterPlay();
                    } else {
                        $this->gamestate->nextState('accept');
                    }
                    break;

                case 'shootoutFormLeaderPosse':
                case 'shootoutFormMarkPosse':
                    if ($this->endShootoutIfAnyPosseEmpty()) {
                        break;
                    }
                    // Finish with whoever already joined (leader/mark auto-joined).
                    $side = (string) $this->globals->get(Game::SHOOTOUT_FORMING_SIDE, '');
                    if ($side === 'leader') {
                        $markPlayerId = (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
                        $this->globals->set(Game::SHOOTOUT_FORMING_SIDE, 'mark');
                        $this->gamestate->changeActivePlayer($markPlayerId);
                        $this->gamestate->nextState('markPosse');
                    } else {
                        $this->globals->set(Game::SHOOTOUT_FORMING_SIDE, '');
                        $dealerId = (int) $this->globals->get(Game::DEALER, 0);
                        if ($dealerId > 0) {
                            $this->gamestate->changeActivePlayer($dealerId);
                        }
                        $this->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
                        $this->gamestate->nextState('plays');
                    }
                    break;

                case 'shootoutPlays':
                    if ($this->endShootoutIfAnyPosseEmpty()) {
                        break;
                    }
                    $passCount = (int) $this->globals->get(Game::SHOOTOUT_PASS_COUNT, 0) + 1;
                    $this->globals->set(Game::SHOOTOUT_PASS_COUNT, $passCount);
                    $playerCount = count($this->loadPlayersBasicInfos());
                    if ($passCount >= $playerCount) {
                        $this->beginChooseShooters();
                        $this->gamestate->nextState('done');
                    } else {
                        $this->activeNextPlayer();
                        $this->gamestate->nextState('next');
                    }
                    break;

                case 'shootoutChooseShooter':
                    if ($this->endShootoutIfAnyPosseEmpty()) {
                        break;
                    }
                    $side = (string) $this->globals->get(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, '');
                    $posse = $this->getPosseIds(
                        $side === 'mark' ? Game::SHOOTOUT_MARK_POSSE : Game::SHOOTOUT_LEADER_POSSE
                    );
                    if ($posse !== []) {
                        // Prefer first posse Dude without calling act* (current player).
                        $dudeId = $posse[0];
                        $shooterKey = $side === 'mark'
                            ? Game::SHOOTOUT_MARK_SHOOTER_ID
                            : Game::SHOOTOUT_LEADER_SHOOTER_ID;
                        $this->globals->set($shooterKey, $dudeId);
                        $shooterDude = $this->getCardObjectFromDb($dudeId);
                        if ($shooterDude instanceof \Bga\Games\doomtown\cards\Dude) {
                            $this->applyPinnedDownShooterPenalty($shooterDude);
                        }
                        $bonuses = $this->calculatePosseBulletBonuses($posse, $dudeId);
                        if ($side === 'leader') {
                            $this->globals->set(Game::SHOOTOUT_LEADER_STUD_BONUS, $bonuses['stud']);
                            $this->globals->set(Game::SHOOTOUT_LEADER_DRAW_BONUS, $bonuses['draw']);
                        } else {
                            $this->globals->set(Game::SHOOTOUT_MARK_STUD_BONUS, $bonuses['stud']);
                            $this->globals->set(Game::SHOOTOUT_MARK_DRAW_BONUS, $bonuses['draw']);
                        }
                        $otherSide = $side === 'leader' ? 'mark' : 'leader';
                        $otherKey = $otherSide === 'leader'
                            ? Game::SHOOTOUT_LEADER_SHOOTER_ID
                            : Game::SHOOTOUT_MARK_SHOOTER_ID;
                        if ((int) $this->globals->get($otherKey, 0) <= 0) {
                            $otherPlayerId = $otherSide === 'leader'
                                ? (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0)
                                : (int) $this->globals->get(Game::SHOOTOUT_MARK_PLAYER_ID, 0);
                            $this->globals->set(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, $otherSide);
                            $this->gamestate->changeActivePlayer($otherPlayerId);
                            $this->gamestate->nextState('next');
                        } else {
                            $this->globals->set(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, '');
                            $this->gamestate->nextState('draw');
                        }
                    } else {
                        $this->endShootoutIfAnyPosseEmpty();
                    }
                    break;

                case 'shootoutResolution':
                    if ($this->endShootoutIfAnyPosseEmpty()) {
                        break;
                    }
                    $passCount = (int) $this->globals->get(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0) + 1;
                    $this->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, $passCount);
                    $playerCount = count($this->loadPlayersBasicInfos());
                    if ($passCount >= $playerCount) {
                        $this->gamestate->nextState('done');
                    } else {
                        $this->activeNextPlayer();
                        $this->gamestate->nextState('next');
                    }
                    break;

                case 'shootoutCasualties':
                    $side = (string) $this->globals->get(Game::SHOOTOUT_ACTIVE_SIDE, '');
                    $posse = $this->getPosseIds(
                        $side === 'mark' ? Game::SHOOTOUT_MARK_POSSE : Game::SHOOTOUT_LEADER_POSSE
                    );
                    $remaining = (int) $this->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0);
                    if ($posse !== [] && $remaining > 0) {
                        // WHY: zombie must obey "suffer all you can, no excess" like a player —
                        // pick the first posse Dude with a legal mode, biggest cover first.
                        $dude = null;
                        $mode = '';
                        $cover = 0;
                        $allowed = $this->getCasualtyAllowedModes($side, $remaining);
                        foreach ($posse as $candidateId) {
                            $candidate = $this->getCardObjectFromDb($candidateId);
                            if (!$candidate instanceof \Bga\Games\doomtown\cards\Dude) {
                                continue;
                            }
                            $harrowed = $candidate->hasKeyword('Harrowed');
                            $covers = [
                                'ace' => $harrowed ? 3 : 2,
                                'discard' => $harrowed ? 2 : 1,
                                'sendHome' => 1,
                            ];
                            foreach ($covers as $candidateMode => $candidateCover) {
                                if (in_array($candidateMode, $allowed[$candidate->Id] ?? [], true)) {
                                    $dude = $candidate;
                                    $mode = $candidateMode;
                                    $cover = $candidateCover;
                                    break 2;
                                }
                            }
                        }
                        if ($dude !== null) {
                            if ($mode === 'ace') {
                                $this->aceDudeFromPosseAsCasualty($dude, $side);
                            } elseif ($mode === 'discard') {
                                $this->discardDudeFromPosseAsCasualty($dude, $side);
                            } else {
                                $this->sendDudeHomeBootedFromPosse(
                                    $dude,
                                    $side,
                                    clienttranslate('is sent home as a casualty')
                                );
                            }
                            $remaining = max(0, $remaining - $cover);
                            $this->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, $remaining);
                            if ($side === 'leader') {
                                $this->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, $remaining);
                            } else {
                                $this->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, $remaining);
                            }
                        } else {
                            // No legal Dude move — avoid looping on this state.
                            $remaining = 0;
                            $this->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, 0);
                        }
                    } else {
                        $remaining = 0;
                        $this->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, 0);
                        if ($side === 'leader') {
                            $this->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
                        } else {
                            $this->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, 0);
                        }
                    }
                    if ($remaining > 0 && $this->maxCoverableCasualtiesForSide($side) > 0) {
                        $this->gamestate->nextState('next');
                    } elseif ($this->advanceCasualtySide()) {
                        $this->gamestate->nextState('next');
                    } else {
                        $this->beginFleeSide();
                        $this->gamestate->nextState('flee');
                    }
                    break;

                case 'shootoutFleeOrFight':
                    // Stand and fight (no flee).
                    $side = (string) $this->globals->get(Game::SHOOTOUT_ACTIVE_SIDE, '');
                    if (!$this->advanceFleeSide()) {
                        if ($this->isAnyPosseEmpty()) {
                            $this->gamestate->nextState('end');
                        } else {
                            $this->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
                            $this->globals->set(Game::SHOOTOUT_LEADER_SHOOTER_ID, 0);
                            $this->globals->set(Game::SHOOTOUT_MARK_SHOOTER_ID, 0);
                            $dealerId = (int) $this->globals->get(Game::DEALER, 0);
                            if ($dealerId > 0) {
                                $this->gamestate->changeActivePlayer($dealerId);
                            }
                            $this->gamestate->nextState('round');
                        }
                    } else {
                        $this->gamestate->nextState('next');
                    }
                    unset($side);
                    break;

                case 'nightfallDiscard':
                    // Optional discard — zombies keep their cards.
                    $this->gamestate->nextState('discardEvents');
                    break;

                case 'nightfallDiscardDown':
                    // Discard from the end of the hand until at max size.
                    $handLocation = $this->getPlayerHandName($playerId);
                    $handIds = [];
                    foreach ($this->cards->getCardsInLocation($handLocation) as $row) {
                        $handIds[] = (int) $row['id'];
                    }
                    $maxSize = $this->getMaximumHandSize($playerId);
                    $needed = max(0, count($handIds) - $maxSize);
                    $discardIds = array_slice($handIds, -$needed);
                    $this->discardPlayHandCards($playerId, $discardIds);
                    $this->gamestate->nextState('discardEvents');
                    break;

                case 'upkeepDiscardDudes':
                    // Discard highest payable upkeep first until remaining fits Stash.
                    $stash = (int) $this->getUniqueValueFromDB(
                        "SELECT player_stash FROM player WHERE player_id = {$playerId}"
                    );
                    $dudes = $this->getInPlayDudesForPlayer($playerId);
                    $payableById = [];
                    foreach ($dudes as $dude) {
                        $payableById[$dude->Id] = $this->getPayableUpkeepForDude($dude, $playerId);
                    }
                    usort(
                        $dudes,
                        static fn ($a, $b) => $payableById[$b->Id] <=> $payableById[$a->Id]
                    );
                    $remaining = array_sum($payableById);
                    $discardIds = [];
                    foreach ($dudes as $dude) {
                        if ($remaining <= $stash) {
                            break;
                        }
                        $payable = $payableById[$dude->Id];
                        if ($payable <= 0) {
                            continue;
                        }
                        $discardIds[] = $dude->Id;
                        $remaining -= $payable;
                    }
                    foreach ($discardIds as $cardId) {
                        $dude = $this->getCardObjectFromDb($cardId);
                        $ownerId = $dude->OwnerId > 0 ? $dude->OwnerId : $playerId;
                        $this->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
                            $ownerId,
                            $dude->Id,
                            $dude->Location,
                            0,
                            false
                        ));
                    }
                    $this->gamestate->nextState('discardEvents');
                    break;

                default:
                    throw new \feException("Zombie mode not supported at this game state: \"{$stateName}\".");
            }
            return;
        }

        if ($state['type'] === 'multipleactiveplayer') {
            switch ($stateName) {
                case 'deckPicker':
                    // Must write deck_source before releasing — later setup reads it.
                    // Do not call actPickDeck (uses getCurrentPlayerId).
                    $available = $this->argDeckPicker()['availableDecks'];
                    if (!empty($available)) {
                        $choice = $available[0];
                        $deck = $this->findStarterDeckById($choice['id']);
                        if ($deck !== null) {
                            $deckJson = addslashes(json_encode($deck));
                            $safeOutfit = addslashes((string) $deck->outfit);
                            self::DbQuery(
                                "UPDATE player SET deck_source = '{$deckJson}', player_outfit = '{$safeOutfit}' WHERE player_id = {$playerId}"
                            );
                            // WHY: Do not announce mid-picker; buildDecks reveals all picks.
                        }
                    }

                    $this->gamestate->setPlayerNonMultiactive($playerId, 'deckPicked');
                    break;

                case 'chooseStartingDudes':
                    // Empty gang is legal ("up to five"); avoids getCurrentPlayerId.
                    // WHY: Do not announce mid-choice; stAfterStartingDudes reveals all.
                    $hand = $this->getPlayerHandName($playerId);
                    $deck = $this->getPlayerDeckName($playerId);
                    foreach ($this->cards->getCardsInLocation($hand) as $row) {
                        $card = $this->getCardObjectFromDb((int) $row['id']);
                        $this->moveCard($card->Id, $deck, 0, $card);
                    }
                    $this->setPendingCoreDeed($playerId, 0);
                    $this->gamestate->setPlayerNonMultiactive($playerId, 'startingDudesChosen');
                    break;

                case 'chooseCoreDeedSide':
                    $pending = $this->getPendingCoreDeeds();
                    if (isset($pending[$playerId])) {
                        $deed = $this->getCardObjectFromDb($pending[$playerId]);
                        $location = $this->getPlayerStreetLeftName($playerId);
                        $this->moveCard($deed->Id, $location, $playerId, $deed);
                        $this->setPendingCoreDeed($playerId, 0);
                        $props = $deed->getPropertyArray($this);
                        $props['streetSide'] = 'left';
                        $this->notifyAllPlayers(
                            'playDeed',
                            clienttranslate('${player_name} plays ${deed_inject_code} to the ${side} of their Outfit'),
                            [
                                'i18n' => ['side'],
                                'player_id' => $playerId,
                                'player_name' => $this->getPlayerNameById($playerId),
                                'deed_inject_code' => $deed->getInjectCode(),
                                'side' => clienttranslate('left'),
                                'deed' => $props,
                            ]
                        );
                    }
                    $this->gamestate->setPlayerNonMultiactive($playerId, 'coreDeedPlaced');
                    break;

                case 'gamblin':
                    $this->gamestate->setPlayerNonMultiactive($playerId, 'gamblinDone');
                    break;

                case 'shootoutPrepareHand':
                    $handIds = [];
                    foreach ($this->cards->getCardsInLocation($this->getPlayerGamblingHandName($playerId)) as $row) {
                        $handIds[] = (int) $row['id'];
                    }
                    // Keep first five; discard the rest.
                    $keep = array_slice($handIds, 0, 5);
                    $discardPile = $this->getPlayerDiscardName($playerId);
                    $discardedCards = [];
                    foreach ($handIds as $id) {
                        if (in_array($id, $keep, true)) {
                            continue;
                        }
                        $card = $this->getCardObjectFromDb($id);
                        $this->moveCard($id, $discardPile, $playerId, $card);
                        $discardedCards[] = $card;
                    }
                    $this->notifyCardsDiscarded($playerId, $discardedCards);
                    $this->gamestate->setPlayerNonMultiactive($playerId, 'handsReady');
                    break;

                default:
                    throw new \feException("Zombie mode not supported at this game state: \"{$stateName}\".");
            }
            return;
        }

        throw new \feException("Zombie mode not supported at this game state: \"{$stateName}\".");
    }
}
