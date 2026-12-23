<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\StatesTraitGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Outfit;

class ChooseStartingDudes_Test extends TestCase
{
    public function name(): string
    {
        return 'ChooseStartingDudes';
    }

    private function gameReadyForChoice(): StatesTraitGame
    {
        $game = new StatesTraitGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
        $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
        $game->buildDecks();
        $game->notify->messages = [];
        $game->gamestate->transitions = [];
        return $game;
    }

    private function actionsAfterChoiceSetup(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
        $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
        $game->buildDecks();

        // Mirror stChooseStartingDudes: pull eligible cards from each chosen deck.
        foreach ([1, 2] as $playerId) {
            $hand = $game->getPlayerHandName($playerId);
            foreach ($game->getStartingChoiceCardsFromDeck($playerId) as $card) {
                $game->moveCard($card->Id, $hand, $playerId, $card);
            }
        }
        $game->globals->set(Game::PENDING_CORE_DEEDS, '{}');
        $game->notify->messages = [];
        $game->gamestate->nonMultiactive = [];
        $game->currentPlayerId = 1;
        return $game;
    }

    /** @return list<Dude> */
    private function handDudes(FrameworkActionsGame $game, int $playerId): array
    {
        $dudes = [];
        foreach ($game->cards->getCardsInLocation($game->getPlayerHandName($playerId)) as $row) {
            $card = $game->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Dude) {
                $dudes[] = $card;
            }
        }
        return $dudes;
    }

    public function tests(): array
    {
        return [
            'stChooseStartingDudes pulls only from each player chosen deck' => function () {
                $game = $this->gameReadyForChoice();
                $deckBefore = $game->cards->countCardsInLocation('Deck-1');

                $game->stChooseStartingDudes();

                $hand = $game->getCardPropertiesInPlayerHand(1);
                Assert::true(count($hand) > 0, 'hand filled from deck');
                Assert::true(
                    $game->cards->countCardsInLocation('Deck-1') < $deckBefore,
                    'cards left the chosen deck'
                );
                $dudeTitles = [];
                foreach ($hand as $card) {
                    Assert::true(
                        $card['type'] === 'dude' || $card['type'] === 'deed',
                        'dude or core deed'
                    );
                    $obj = $game->getCardObjectFromDb((int) $card['id']);
                    if ($card['type'] === 'deed') {
                        Assert::true($obj->hasKeyword('Core'), 'deed must be Core');
                    }
                    if ($obj instanceof Dude) {
                        Assert::true($obj->canBeInStartingGang(), 'illegal starting dude filtered');
                        Assert::true(
                            $game->dudeMatchesOutfitOrDrifter(
                                $obj,
                                $game->getOutfitGangCode(1)
                            ),
                            'own faction or drifter only'
                        );
                        if ($obj->isUnique()) {
                            Assert::true(
                                !isset($dudeTitles[$obj->Title]),
                                'unique dude title offered once'
                            );
                            $dudeTitles[$obj->Title] = true;
                        }
                    }
                }
                Assert::same(1, $game->gamestate->allMultiactiveCalls, 'multiactive');
                $handNotifs = $game->notifsOfType('startingChoiceHand');
                Assert::count(2, $handNotifs, 'one private notif per player');
                foreach ($handNotifs as $notif) {
                    Assert::true(str_starts_with($notif['channel'], 'player:'), 'private channel');
                    Assert::true(count($notif['args']['hand']) > 0, 'notif hand payload');
                    Assert::true(
                        array_key_exists('stash', $notif['args']),
                        'notif GR budget'
                    );
                    Assert::true(
                        array_key_exists('deckCount', $notif['args']),
                        'notif deck count after staging'
                    );
                    Assert::same(
                        $game->cards->countCardsInLocation(
                            'Deck-' . (int) $notif['args']['player_id']
                        ),
                        (int) $notif['args']['deckCount'],
                        'private notif deckCount is post-staging'
                    );
                }
                $deckCountNotifs = $game->notifsOfType('playerDeckCount');
                Assert::count(2, $deckCountNotifs, 'public playerDeckCount per player');
                foreach ($deckCountNotifs as $notif) {
                    $pid = (int) $notif['args']['player_id'];
                    $expected = $game->cards->countCardsInLocation('Deck-' . $pid);
                    Assert::same($expected, (int) $notif['args']['deckCount'], 'deckCount matches Deck-' . $pid);
                    Assert::true((int) $notif['args']['deckCount'] < $deckBefore, 'count dropped after staging');
                }
            },

            'getStartingChoiceCardsFromDeck omits illegal, off-faction, and duplicate Unique dudes' => function () {
                $game = $this->gameReadyForChoice();
                // Law Dogs starter includes two Judge Harry Somerset (Exp.1) copies
                // plus off-faction dudes (e.g. Lawrence Blackwood / Outlaws).
                $deckDudes = [];
                foreach ($game->cards->getCardsInLocation('Deck-2') as $row) {
                    $card = $game->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof Dude) {
                        $deckDudes[] = $card;
                    }
                }
                $harryInDeck = array_values(array_filter(
                    $deckDudes,
                    static fn(Dude $d) => $d->Code === '24073'
                ));
                Assert::same(2, count($harryInDeck), 'Harry x2 in Law Dogs deck');
                $outfitGang = $game->getOutfitGangCode(2);
                Assert::same('lawdogs', $outfitGang, 'Law Dogs outfit');
                $offFactionInDeck = array_values(array_filter(
                    $deckDudes,
                    static fn(Dude $d) => !$game->dudeMatchesOutfitOrDrifter($d, $outfitGang)
                ));
                Assert::true($offFactionInDeck !== [], 'starter has off-faction dudes');

                $offered = $game->getStartingChoiceCardsFromDeck(2);
                $offeredDudes = array_values(array_filter(
                    $offered,
                    static fn($c) => $c instanceof Dude
                ));
                foreach ($offeredDudes as $dude) {
                    Assert::true($dude->canBeInStartingGang(), 'Harry / illegal omitted');
                    Assert::true($dude->Code !== '24073', 'Harry code omitted');
                    Assert::true(
                        $game->dudeMatchesOutfitOrDrifter($dude, $outfitGang),
                        'off-faction omitted'
                    );
                }

                $uniqueTitles = [];
                $duplicateUniqueOffered = 0;
                foreach ($offeredDudes as $dude) {
                    if (!$dude->isUnique()) {
                        continue;
                    }
                    if (isset($uniqueTitles[$dude->Title])) {
                        $duplicateUniqueOffered++;
                    }
                    $uniqueTitles[$dude->Title] = true;
                }
                Assert::same(0, $duplicateUniqueOffered, 'no duplicate Unique titles offered');
                Assert::true(
                    count($offeredDudes) < count($deckDudes),
                    'extra Unique / illegal / off-faction copies remain in deck'
                );
            },

            'actChooseStartingDudes rejects duplicate Unique titles' => function () {
                $game = $this->actionsAfterChoiceSetup();
                $template = null;
                foreach ($this->handDudes($game, 1) as $dude) {
                    if ($dude->canBeInStartingGang()
                        && $dude->isUnique()
                        && ($dude->GangCode === 'neutral' || $dude->GangCode === 'outlaws')
                    ) {
                        $template = $dude;
                        break;
                    }
                }
                Assert::true($template instanceof Dude, 'need a Unique legal dude');

                // Force a second copy into the hand pool (offered list normally dedupes).
                $clone = $game->createCardInLocation(
                    $template->Code,
                    $game->getPlayerHandName(1),
                    1,
                    1
                );
                Assert::true($clone instanceof Dude, 'clone is dude');
                $game->players[1]['player_stash'] = 999;
                Assert::throws(
                    fn() => $game->actChooseStartingDudes($template->Id . ',' . $clone->Id),
                    'more than one copy',
                    'duplicate Unique'
                );
            },

            'actChooseStartingDudes places dudes on home and spends Ghost Rock' => function () {
                $game = $this->actionsAfterChoiceSetup();
                $dudes = $this->handDudes($game, 1);
                Assert::true(count($dudes) >= 2, 'need dudes in hand');

                $pick = [];
                $cost = 0;
                foreach ($dudes as $dude) {
                    if (!$dude->canBeInStartingGang()) {
                        continue;
                    }
                    if ($dude->GangCode !== 'neutral' && $dude->GangCode !== 'outlaws') {
                        continue;
                    }
                    $pick[] = $dude;
                    $cost += (int) ($dude->Cost ?? 0);
                    if (count($pick) >= 2) {
                        break;
                    }
                }
                Assert::same(2, count($pick), 'picked two legal dudes');

                $stashBefore = (int) $game->players[1]['player_stash'];
                $ids = implode(',', array_map(static fn(Dude $d) => (string) $d->Id, $pick));
                $game->actChooseStartingDudes($ids);

                foreach ($pick as $dude) {
                    Assert::same(
                        'Home-1',
                        $game->getCardObjectFromDb($dude->Id)->Location,
                        'dude at home'
                    );
                }
                Assert::same(
                    $stashBefore - $cost,
                    (int) $game->players[1]['player_stash'],
                    'spent'
                );
                Assert::count(0, $game->notifsOfType('startingGang'), 'no public announce yet');
                $private = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['channel'] === 'player:1'
                        && $m['type'] === 'startingGangConfirmed'
                ));
                Assert::count(1, $private, 'private confirm');
                $confirmArgs = $private[0]['args'] ?? [];
                $pickIdSet = array_fill_keys(
                    array_map(static fn(Dude $d) => (int) $d->Id, $pick),
                    true
                );
                $returnedIds = array_map('intval', $confirmArgs['returned_ids'] ?? []);
                Assert::true($returnedIds !== [], 'returned unpicked ids for deck slide');
                foreach ($returnedIds as $rid) {
                    Assert::false(isset($pickIdSet[$rid]), 'hired dude not in returned_ids');
                    Assert::same(
                        'Deck-1',
                        $game->getCardObjectFromDb($rid)->Location,
                        'unpicked back in deck'
                    );
                }
                foreach ($dudes as $dude) {
                    if (isset($pickIdSet[(int) $dude->Id])) {
                        continue;
                    }
                    Assert::true(
                        in_array((int) $dude->Id, $returnedIds, true),
                        'every unpicked dude listed in returned_ids'
                    );
                }
                $deckCount = (int) $game->cards->countCardsInLocation('Deck-1');
                Assert::same($deckCount, (int) ($confirmArgs['deckCount'] ?? -1), 'deckCount on confirm');
                Assert::count(1, $game->notifsOfType('playerDeckCount'), 'public deck count after return');
                Assert::same(
                    [['playerId' => 1, 'transition' => 'startingDudesChosen']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },

            'actChooseStartingDudes rejects more than five dudes' => function () {
                $game = $this->actionsAfterChoiceSetup();
                $dudes = array_values(array_filter(
                    $this->handDudes($game, 1),
                    static fn(Dude $d) => $d->canBeInStartingGang()
                        && ($d->GangCode === 'neutral' || $d->GangCode === 'outlaws')
                ));
                Assert::true(count($dudes) >= 6, 'need six legal dudes');
                $ids = implode(',', array_map(
                    static fn(Dude $d) => (string) $d->Id,
                    array_slice($dudes, 0, 6)
                ));
                // Raise wealth so cost is not the failure mode.
                $game->players[1]['player_stash'] = 999;
                Assert::throws(
                    fn() => $game->actChooseStartingDudes($ids),
                    'at most five',
                    'too many'
                );
            },

            'actChooseStartingDudes rejects overspending Stash' => function () {
                $game = $this->actionsAfterChoiceSetup();
                $dudes = array_values(array_filter(
                    $this->handDudes($game, 1),
                    static fn(Dude $d) => $d->canBeInStartingGang()
                        && ($d->GangCode === 'neutral' || $d->GangCode === 'outlaws')
                        && (int) ($d->Cost ?? 0) > 0
                ));
                Assert::true($dudes !== [], 'need a costly dude');
                $game->players[1]['player_stash'] = 0;
                Assert::throws(
                    fn() => $game->actChooseStartingDudes((string) $dudes[0]->Id),
                    'Stash',
                    'overspend'
                );
            },

            'actChooseStartingDudes rejects cards not from the hand pool' => function () {
                $game = $this->actionsAfterChoiceSetup();
                Assert::throws(
                    fn() => $game->actChooseStartingDudes('999999'),
                    'not available from your deck',
                    'foreign id'
                );
            },

            'actChooseStartingDudes + side places Core deed from chosen deck' => function () {
                $game = $this->actionsAfterChoiceSetup();

                // Mark one Neutral deed already in this player's hand pool as Core.
                // Starter decks lack Core keywords in catalog data today.
                $core = null;
                foreach ($game->cards->getCardsInLocation($game->getPlayerDeckName(1)) as $row) {
                    $card = $game->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof Deed) {
                        $card->Keywords[] = 'Core';
                        $game->updateCardObjectInDb($card);
                        $game->moveCard($card->Id, $game->getPlayerHandName(1), 1, $card);
                        $core = $card;
                        break;
                    }
                }
                Assert::true($core instanceof Deed, 'seeded Core deed from deck');
                $core->Control = 2;
                $game->updateCardObjectInDb($core);

                $game->players[1]['player_stash'] = 99;
                $game->actChooseStartingDudes((string) $core->Id);

                Assert::same([$core->Id], array_values($game->getPendingCoreDeeds()), 'pending');
                Assert::same(
                    $game->getPlayerHandName(1),
                    $game->getCardObjectFromDb($core->Id)->Location,
                    'deed waits in hand'
                );

                $game->actChooseCoreDeedSide('left');
                Assert::same(
                    'StreetLeft-1',
                    $game->getCardObjectFromDb($core->Id)->Location,
                    'left of outfit'
                );
                Assert::same([], $game->getPendingCoreDeeds(), 'cleared');
                $playDeed = $game->notifsOfType('playDeed');
                Assert::count(1, $playDeed, 'deed notif');
                Assert::same(
                    $core->Control,
                    (int) $playDeed[0]['args']['control'],
                    'control after Core deed enters play'
                );
                Assert::same(
                    $core->Control,
                    (int) $playDeed[0]['args']['control_gained'],
                    'control gained from Core deed'
                );
                Assert::contains('Control', $playDeed[0]['message'], 'log announces control');
            },

            'stAfterStartingDudes reveals gangs then routes to side choice when pending' => function () {
                $game = $this->gameReadyForChoice();
                $pendingDeedId = null;
                foreach ($game->cards->getCardsInLocation($game->getPlayerDeckName(1)) as $row) {
                    $card = $game->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof Deed) {
                        $pendingDeedId = $card->Id;
                        break;
                    }
                }
                Assert::true($pendingDeedId !== null, 'need a deed id');
                $game->setPendingCoreDeed(1, $pendingDeedId);
                $game->stAfterStartingDudes();
                Assert::count(2, $game->notifsOfType('startingGang'), 'public reveal both players');
                Assert::same(1, (int) $game->globals->get(Game::STARTING_GANGS_REVEALED, 0), 'flag');
                Assert::same(['needSide'], $game->gamestate->transitions, 'need side');
            },

            'stAfterStartingDudes reveals gangs then done when no pending deeds' => function () {
                $game = $this->gameReadyForChoice();
                $game->globals->set(Game::PENDING_CORE_DEEDS, '{}');
                $game->stAfterStartingDudes();
                Assert::count(2, $game->notifsOfType('startingGang'), 'public reveal both players');
                Assert::same(['done'], $game->gamestate->transitions, 'done');
            },

            'stAfterStartingDudes does not re-announce on re-entry' => function () {
                $game = $this->gameReadyForChoice();
                $game->globals->set(Game::PENDING_CORE_DEEDS, '{}');
                $game->stAfterStartingDudes();
                $game->notify->messages = [];
                $game->gamestate->transitions = [];
                $game->stAfterStartingDudes();
                Assert::count(0, $game->notifsOfType('startingGang'), 'no second reveal');
                Assert::same(['done'], $game->gamestate->transitions, 'done again');
            },

            'stAfterStartingDudes announces spent Ghost Rock from hired dudes' => function () {
                $game = $this->actionsAfterChoiceSetup();
                $dudes = $this->handDudes($game, 1);
                $pick = [];
                $cost = 0;
                foreach ($dudes as $dude) {
                    if (!$dude->canBeInStartingGang()) {
                        continue;
                    }
                    if ($dude->GangCode !== 'neutral' && $dude->GangCode !== 'outlaws') {
                        continue;
                    }
                    $pick[] = $dude;
                    $cost += (int) ($dude->Cost ?? 0);
                    if (count($pick) >= 2) {
                        break;
                    }
                }
                Assert::same(2, count($pick), 'picked two legal dudes');
                $stashBefore = (int) $game->players[1]['player_stash'];
                $ids = implode(',', array_map(static fn(Dude $d) => (string) $d->Id, $pick));
                $game->actChooseStartingDudes($ids);

                // Bob also finishes with an empty gang so we can enter after-state.
                $game->currentPlayerId = 2;
                $game->actChooseStartingDudes('');
                $game->notify->messages = [];
                $game->gamestate->transitions = [];
                $game->stAfterStartingDudes();

                $reveals = $game->notifsOfType('startingGang');
                Assert::count(2, $reveals, 'both players');
                $alice = null;
                foreach ($reveals as $notif) {
                    if ((int) $notif['args']['player_id'] === 1) {
                        $alice = $notif;
                    }
                }
                Assert::true($alice !== null, 'alice reveal');
                Assert::same($cost, (int) $alice['args']['cost'], 'cost in log');
                Assert::contains('Stash:', $alice['message'], 'log announces stash');
                Assert::same(
                    $stashBefore - $cost,
                    (int) $alice['args']['stash'],
                    'stash in log'
                );
                Assert::count(2, $alice['args']['dudes'], 'dudes on board');
            },

            'stAfterStartingDudes updates control totals from hired dudes' => function () {
                $game = $this->actionsAfterChoiceSetup();
                $dudes = $this->handDudes($game, 1);
                $pick = null;
                foreach ($dudes as $dude) {
                    if (!$dude->canBeInStartingGang()) {
                        continue;
                    }
                    if ($dude->GangCode !== 'neutral' && $dude->GangCode !== 'outlaws') {
                        continue;
                    }
                    $pick = $dude;
                    break;
                }
                Assert::true($pick instanceof Dude, 'legal dude');
                $pick->Control = 2;
                $pick->ModifiedControl = 2;
                $game->updateCardObjectInDb($pick);

                $game->players[1]['player_stash'] = 99;
                $game->actChooseStartingDudes((string) $pick->Id);
                $game->currentPlayerId = 2;
                $game->actChooseStartingDudes('');
                $game->notify->messages = [];
                $game->gamestate->transitions = [];
                $game->stAfterStartingDudes();

                $alice = null;
                foreach ($game->notifsOfType('startingGang') as $notif) {
                    if ((int) $notif['args']['player_id'] === 1) {
                        $alice = $notif;
                    }
                }
                Assert::true($alice !== null, 'alice reveal');
                Assert::same(2, (int) $alice['args']['control'], 'control from hired dude');
                Assert::true(isset($alice['args']['influence']), 'influence still sent');
            },

            'stChooseCoreDeedSide activates only pending players' => function () {
                $game = $this->gameReadyForChoice();
                $game->setPendingCoreDeed(2, 55);
                $game->stChooseCoreDeedSide();
                Assert::same(
                    [[
                        'players' => [2],
                        'nextState' => 'coreDeedPlaced',
                        'bClear' => true,
                    ]],
                    $game->gamestate->playersMultiactiveCalls,
                    'only bob'
                );
            },

            'refresh during CHOOSE_STARTING_DUDES hides unrevealed dudes from home and keeps them in confirming player hand' => function () {
                $game = $this->actionsAfterChoiceSetup();
                $game->gamestate->currentMainStateId = States::CHOOSE_STARTING_DUDES;

                $dudes = $this->handDudes($game, 1);
                $pick = [];
                foreach ($dudes as $dude) {
                    if (!$dude->canBeInStartingGang()) {
                        continue;
                    }
                    if ($dude->GangCode !== 'neutral' && $dude->GangCode !== 'outlaws') {
                        continue;
                    }
                    $pick[] = $dude;
                    if (count($pick) === 2) {
                        break;
                    }
                }
                Assert::count(2, $pick, 'two legal dudes');
                $pick[0]->Control = 1;
                $pick[0]->ModifiedControl = 1;
                $game->updateCardObjectInDb($pick[0]);

                $outfitId = (int) $game->players[1]['outfit_card_id'];
                $outfit = $game->getCardObjectFromDb($outfitId);
                Assert::true($outfit instanceof Outfit, 'alice outfit');
                $startingWealth = (int) $outfit->Wealth;

                $game->currentPlayerId = 1;
                $game->actChooseStartingDudes(implode(',', array_map(static fn($d) => $d->Id, $pick)));

                // Alice (confirmed) refreshes while Bob has not yet chosen.
                $game->currentPlayerId = 1;
                $aliceData = $game->getAllDatas();
                $homeTypes = array_map(static fn($c) => $c['type'], $aliceData['homeCards']);
                Assert::true(!in_array('Dude', $homeTypes, true), 'no hired dudes leaked to homeCards for Alice');
                $aliceHandIds = array_map(static fn($c) => (int) $c['id'], $aliceData['hand']);
                Assert::true(in_array($pick[0]->Id, $aliceHandIds, true), 'Alice hand still has first hired dude');
                Assert::true(in_array($pick[1]->Id, $aliceHandIds, true), 'Alice hand still has second hired dude');
                Assert::same(0, $aliceData['players'][1]['influence'], 'Alice influence hidden before reveal');
                Assert::same(0, $aliceData['players'][1]['control'], 'Alice control hidden before reveal');
                Assert::same($startingWealth, $aliceData['players'][1]['stash'], 'Alice stash stays at starting wealth before reveal');

                // Bob (waiting) refreshes — cannot see Alice's hired dudes or spend.
                $game->currentPlayerId = 2;
                $bobData = $game->getAllDatas();
                $bobHomeTypes = array_map(static fn($c) => $c['type'], $bobData['homeCards']);
                Assert::true(!in_array('Dude', $bobHomeTypes, true), 'no hired dudes leaked to homeCards for Bob');
                Assert::same(0, $bobData['players'][1]['influence'], 'Alice influence hidden from Bob');
                Assert::same(0, $bobData['players'][1]['control'], 'Alice control hidden from Bob');
                Assert::same($startingWealth, $bobData['players'][1]['stash'], 'Alice stash hidden from Bob');
                Assert::true(count($bobData['hand']) > 0, 'Bob still sees his own candidate pool');

                // argChooseStartingDudes also returns Alice's hired dudes privately for Alice.
                $args = $game->argChooseStartingDudes();
                $argAliceHandIds = array_map(static fn($c) => (int) $c['id'], $args['_private'][1]['hand']);
                Assert::true(in_array($pick[0]->Id, $argAliceHandIds, true), 'argChooseStartingDudes has Alice dude 1');
                Assert::true(in_array($pick[1]->Id, $argAliceHandIds, true), 'argChooseStartingDudes has Alice dude 2');

                // Once state leaves CHOOSE_STARTING_DUDES, hired dudes appear at Home with live totals.
                $game->gamestate->currentMainStateId = States::HIGH_NOON;
                $afterData = $game->getAllDatas();
                $afterHomeIds = array_map(static fn($c) => (int) $c['id'], $afterData['homeCards']);
                Assert::true(in_array($pick[0]->Id, $afterHomeIds, true), 'dude 1 on Outfit after reveal');
                Assert::true(in_array($pick[1]->Id, $afterHomeIds, true), 'dude 2 on Outfit after reveal');
                Assert::same(1, $afterData['players'][1]['control'], 'Alice control visible after reveal');
                Assert::true($afterData['players'][1]['stash'] < $startingWealth, 'Alice spent stash visible after reveal');
            },
        ];
    }
}
