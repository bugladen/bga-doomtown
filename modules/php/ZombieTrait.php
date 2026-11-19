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

                case 'highNoonBuyGoodsSelectGoods':
                case 'highNoonBuyGoodsSelectDude':
                    // Abort buy rather than inventing an attachment.
                    $this->globals->set(Game::BUY_GOODS_CARD_ID, 0);
                    $this->gamestate->nextState('back');
                    break;

                case 'highNoonRecruitDude':
                    // Abort recruit rather than inventing a hire.
                    $this->gamestate->nextState('back');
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

                default:
                    throw new \feException("Zombie mode not supported at this game state: \"{$stateName}\".");
            }
            return;
        }

        throw new \feException("Zombie mode not supported at this game state: \"{$stateName}\".");
    }
}
