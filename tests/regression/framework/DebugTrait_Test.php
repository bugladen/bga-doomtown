<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\DebugTraitHost;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;

class DebugTrait_Test extends TestCase
{
    public function name(): string
    {
        return 'DebugTrait';
    }

    public function tests(): array
    {
        return [
            'debug_SetStash updates player_stash and notifies' => function () {
                $game = new DebugTraitHost();
                $game->players[1]['player_stash'] = 3;

                $game->debug_SetStash(17, 1);

                Assert::same(17, (int) $game->players[1]['player_stash'], 'stash written');
                $notifs = $game->notifsOfType('stash');
                Assert::count(1, $notifs, 'one stash notif');
                Assert::same(1, (int) $notifs[0]['args']['player_id'], 'player_id');
                Assert::same(17, (int) $notifs[0]['args']['stash'], 'stash arg');
                Assert::same('Player One', $notifs[0]['args']['player_name'], 'player_name');
            },

            'debug_SetStash can zero a stash' => function () {
                $game = new DebugTraitHost();
                $game->players[2]['player_stash'] = 12;

                $game->debug_SetStash(0, 2);

                Assert::same(0, (int) $game->players[2]['player_stash'], 'zeroed');
                $notifs = $game->notifsOfType('stash');
                Assert::count(1, $notifs, 'notif');
                Assert::same(2, (int) $notifs[0]['args']['player_id'], 'player 2');
                Assert::same(0, (int) $notifs[0]['args']['stash'], 'zero arg');
            },

            'debug_AddCardToHand creates card in Hand-{id} and notifies' => function () {
                $game = new DebugTraitHost();

                $game->debug_AddCardToHand('24070', 1);

                Assert::same(1, $game->cards->countCardsInLocation('Hand-1'), 'in hand');
                $rows = $game->cards->getCardsInLocation('Hand-1');
                $row = reset($rows);
                $card = $game->getCardObjectFromDb((int) $row['id']);
                Assert::same('24070', $card->Code, 'code');
                Assert::same(1, $card->OwnerId, 'owner');
                Assert::same(1, $card->ControllerId, 'controller');
                Assert::same('Hand-1', $card->Location, 'location');

                $notifs = $game->notifsOfType('drawCard');
                Assert::count(1, $notifs, 'drawCard notif');
                Assert::same('player:1', $notifs[0]['channel'], 'private to player');
                Assert::same((int) $card->Id, (int) $notifs[0]['args']['card']['id'], 'card id');
                Assert::same($card->getInjectCode(), $notifs[0]['args']['card_inject_code'], 'card_inject_code');
            },

            'debug_AddCardToHand throws when card code unknown' => function () {
                $game = new DebugTraitHost();
                try {
                    $game->debug_AddCardToHand('99999', 1);
                    Assert::true(false, 'expected UserException');
                } catch (UserException $e) {
                    Assert::contains('Card not found', $e->getMessage(), 'message');
                }
                Assert::same(0, $game->cards->countCardsInLocation('Hand-1'), 'no card');
            },

            'debug_DiscardFromPlayHand discards leftmost cards in HandStock order' => function () {
                $game = new DebugTraitHost();
                // Seed deed first so id order would discard the deed; visual order
                // puts the later dude leftmost.
                $deed = $game->createCardInLocation('24113', 'Hand-1', 1, 1);
                $dudeA = $game->createCardInLocation('24095', 'Hand-1', 1, 1);
                $dudeB = $game->createCardInLocation('24070', 'Hand-1', 1, 1);
                $keep = $game->createCardInLocation('24156', 'Hand-1', 1, 1);
                $gambling = $game->createCardInLocation('24095', 'GamblingHand-1', 1, 1);
                $otherHand = $game->createCardInLocation('24095', 'Hand-2', 2, 2);
                $game->gamestate->transitions = [];

                $game->notify->messages = [];
                $game->debug_DiscardFromPlayHand(2, 1);

                Assert::same(2, $game->cards->countCardsInLocation('Hand-1'), 'two remain');
                Assert::same('Discard-1', $game->getCardObjectFromDb($dudeA->Id)->Location, 'first non-deed');
                Assert::same('Discard-1', $game->getCardObjectFromDb($dudeB->Id)->Location, 'second non-deed');
                Assert::same('Hand-1', $game->getCardObjectFromDb($keep->Id)->Location, 'goods stays');
                Assert::same('Hand-1', $game->getCardObjectFromDb($deed->Id)->Location, 'deed stays');
                Assert::same('GamblingHand-1', $game->getCardObjectFromDb($gambling->Id)->Location, 'draw hand untouched');
                Assert::same('Hand-2', $game->getCardObjectFromDb($otherHand->Id)->Location, 'other player untouched');
                Assert::same(2, $game->cards->countCardsInLocation('Discard-1'), 'discard pile');
                Assert::same([], $game->gamestate->transitions, 'skipTransitions');

                $notifs = $game->notifsOfType('cardDiscardedFromHand');
                Assert::count(2, $notifs, 'one notif per discarded card');
                Assert::same((int) $dudeA->Id, (int) $notifs[0]['args']['card_id'], 'first discard id');
                Assert::same($dudeA->getInjectCode(), $notifs[0]['args']['card_inject_code'], 'inject');
                Assert::same(1, (int) $notifs[0]['args']['player_id'], 'player_id');
                Assert::contains('DEBUG:', $notifs[0]['message'], 'debug log');
            },

            'debug_DiscardFromPlayHand discards remaining cards when count exceeds hand size' => function () {
                $game = new DebugTraitHost();
                $a = $game->createCardInLocation('24095', 'Hand-1', 1, 1);
                $b = $game->createCardInLocation('24070', 'Hand-1', 1, 1);

                $game->debug_DiscardFromPlayHand(9, 1);

                Assert::same(0, $game->cards->countCardsInLocation('Hand-1'), 'hand emptied');
                Assert::same('Discard-1', $game->getCardObjectFromDb($a->Id)->Location, 'a discarded');
                Assert::same('Discard-1', $game->getCardObjectFromDb($b->Id)->Location, 'b discarded');
                Assert::count(2, $game->notifsOfType('cardDiscardedFromHand'), 'two notifs');
            },

            'debug_DiscardFromPlayHand rejects invalid player, non-positive count, and empty hand' => function () {
                $game = new DebugTraitHost();
                $game->createCardInLocation('24095', 'Hand-1', 1, 1);

                foreach ([0, -1, 999] as $badId) {
                    try {
                        $game->debug_DiscardFromPlayHand(1, $badId);
                        Assert::true(false, "expected UserException for player {$badId}");
                    } catch (UserException $e) {
                        Assert::contains('Invalid player', $e->getMessage(), 'invalid player msg');
                    }
                }

                try {
                    $game->debug_DiscardFromPlayHand(0, 1);
                    Assert::true(false, 'expected UserException for zero count');
                } catch (UserException $e) {
                    Assert::contains('Count must be positive', $e->getMessage(), 'zero count msg');
                }

                $empty = new DebugTraitHost();
                try {
                    $empty->debug_DiscardFromPlayHand(1, 1);
                    Assert::true(false, 'expected UserException for empty hand');
                } catch (UserException $e) {
                    Assert::contains('Play hand is empty', $e->getMessage(), 'empty hand msg');
                }

                Assert::same(1, $game->cards->countCardsInLocation('Hand-1'), 'hand untouched after rejects');
                Assert::count(0, $game->notifsOfType('cardDiscardedFromHand'), 'no discard notif');
            },

            'debug_AddCardToShootoutHand creates card in GamblingHand-{id} and notifies full hand' => function () {
                $game = new DebugTraitHost();
                $existing = $game->createCardInLocation('24095', 'GamblingHand-1', 1, 1);

                $game->debug_AddCardToShootoutHand('24070', 1);

                Assert::same(2, $game->cards->countCardsInLocation('GamblingHand-1'), 'two cards in shootout hand');
                $notifs = $game->notifsOfType('gamblingHand');
                Assert::count(1, $notifs, 'one gamblingHand notif');
                Assert::same('player:1', $notifs[0]['channel'], 'private to player');
                Assert::same(2, (int) $notifs[0]['args']['count'], 'hand count');
                Assert::count(2, $notifs[0]['args']['hand'], 'hand props count');
                Assert::same('Shootout', $notifs[0]['args']['label'], 'label');

                $addedId = (int) $notifs[0]['args']['card']['id'];
                Assert::true($addedId !== (int) $existing->Id, 'new card id');
                $added = $game->getCardObjectFromDb($addedId);
                Assert::same('24070', $added->Code, 'code');
                Assert::same('GamblingHand-1', $added->Location, 'location');
                Assert::same($added->getInjectCode(), $notifs[0]['args']['card_inject_code'], 'card_inject_code');
            },

            'debug_AddCardToShootoutHand throws when card code unknown' => function () {
                $game = new DebugTraitHost();
                try {
                    $game->debug_AddCardToShootoutHand('99999', 1);
                    Assert::true(false, 'expected UserException');
                } catch (UserException $e) {
                    Assert::contains('Card not found', $e->getMessage(), 'message');
                }
                Assert::same(0, $game->cards->countCardsInLocation('GamblingHand-1'), 'no card');
            },

            'debug_AddCardToShootoutHand throws when player invalid' => function () {
                $game = new DebugTraitHost();
                try {
                    $game->debug_AddCardToShootoutHand('24070', 999);
                    Assert::true(false, 'expected UserException');
                } catch (UserException $e) {
                    Assert::contains('Invalid player', $e->getMessage(), 'message');
                }
                Assert::same(0, $game->cards->countCardsInLocation('GamblingHand-999'), 'no card');
            },

            'debug_AddCardToTopOfDiscard puts card on top of Discard-{id} and notifies' => function () {
                $game = new DebugTraitHost();
                $under = $game->createCardInLocation('24095', 'Discard-1', 1, 1);
                $game->cards->insertCardOnExtremePosition($under->Id, 'Discard-1', true);

                $game->notify->messages = [];
                $game->debug_AddCardToTopOfDiscard('24070', 1);

                Assert::same(2, $game->cards->countCardsInLocation('Discard-1'), 'discard size');
                $top = $game->getTopCardInPlayerDiscard(1);
                Assert::true($top !== null, 'has top');
                Assert::same('24070', $top->Code, 'seeded code on top');
                Assert::same(1, $top->OwnerId, 'owner');
                Assert::same(1, $top->ControllerId, 'controller');
                Assert::same('Discard-1', $top->Location, 'location');

                $notifs = $game->notifsOfType('cardDiscardedFromDeck');
                Assert::count(1, $notifs, 'one cardDiscardedFromDeck notif');
                Assert::same('all', $notifs[0]['channel'], 'public notif');
                Assert::same(1, (int) $notifs[0]['args']['player_id'], 'player_id');
                Assert::same((int) $top->Id, (int) $notifs[0]['args']['card_id'], 'card_id');
                Assert::same($top->getInjectCode(), $notifs[0]['args']['card_inject_code'], 'card_inject_code');
                Assert::count(2, $notifs[0]['args']['discard'], 'discard pile props');
            },

            'debug_AddCardToTopOfDiscard throws when card code unknown' => function () {
                $game = new DebugTraitHost();
                try {
                    $game->debug_AddCardToTopOfDiscard('99999', 1);
                    Assert::true(false, 'expected UserException');
                } catch (UserException $e) {
                    Assert::contains('Card not found', $e->getMessage(), 'message');
                }
                Assert::same(0, $game->cards->countCardsInLocation('Discard-1'), 'no card');
            },

            'debug_AddCardToTopOfDiscard throws when player invalid' => function () {
                $game = new DebugTraitHost();
                try {
                    $game->debug_AddCardToTopOfDiscard('24070', 999);
                    Assert::true(false, 'expected UserException');
                } catch (UserException $e) {
                    Assert::contains('Invalid player', $e->getMessage(), 'message');
                }
                Assert::same(0, $game->cards->countCardsInLocation('Discard-999'), 'no card');
            },

            'debug_AddCardToTopOfDeck puts card on top of Deck-{id} and notifies' => function () {
                $game = new DebugTraitHost();
                $under = $game->createCardInLocation('24095', 'Deck-1', 1, 1);
                $game->cards->insertCardOnExtremePosition($under->Id, 'Deck-1', true);

                $game->notify->messages = [];
                $game->debug_AddCardToTopOfDeck('24070', 1);

                Assert::same(2, $game->cards->countCardsInLocation('Deck-1'), 'deck size');
                $top = $game->cards->getCardOnTop('Deck-1');
                Assert::true($top !== null, 'has top');
                $card = $game->getCardObjectFromDb((int) $top['id']);
                Assert::same('24070', $card->Code, 'seeded code on top');
                Assert::same(1, $card->OwnerId, 'owner');
                Assert::same('Deck-1', $card->Location, 'location');

                $counts = $game->notifsOfType('playerDeckCount');
                Assert::count(1, $counts, 'deck count notif');
                Assert::same(2, (int) $counts[0]['args']['deckCount'], 'count arg');

                $msgs = $game->notifsOfType('message');
                Assert::count(1, $msgs, 'debug message');
                Assert::same($card->getInjectCode(), $msgs[0]['args']['card_inject_code'], 'inject');
            },

            'debug_AddCardToTopOfDeck throws when card code unknown' => function () {
                $game = new DebugTraitHost();
                try {
                    $game->debug_AddCardToTopOfDeck('99999', 1);
                    Assert::true(false, 'expected UserException');
                } catch (UserException $e) {
                    Assert::contains('Card not found', $e->getMessage(), 'message');
                }
                Assert::same(0, $game->cards->countCardsInLocation('Deck-1'), 'no card');
            },

            'debug_BootCard boots a dude and notifies' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);

                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->debug_BootCard($dude->Id, 1);

                $after = $game->getCardObjectFromDb($dude->Id);
                Assert::true($after->Booted, 'booted in db');
                $live = $game->world->getCardById($dude->Id);
                Assert::true($live->Booted, 'booted in world');
                $notifs = $game->notifsOfType('cardBooted');
                Assert::count(1, $notifs, 'boot notif');
                Assert::same((int) $dude->Id, (int) $notifs[0]['args']['card_id'], 'card id');
                Assert::same([], $game->gamestate->transitions, 'skipTransitions');
            },

            'debug_UnbootCard unboots a dude and notifies' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $dude->Booted = true;
                $game->updateCardObjectInDb($dude);
                $game->world->getAllCards();
                $game->world->getCardById($dude->Id)->Booted = true;

                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->debug_UnbootCard($dude->Id, 1);

                $after = $game->getCardObjectFromDb($dude->Id);
                Assert::false($after->Booted, 'unbooted in db');
                $notifs = $game->notifsOfType('cardUnbooted');
                Assert::count(1, $notifs, 'unboot notif');
                Assert::same((int) $dude->Id, (int) $notifs[0]['args']['card_id'], 'card id');
            },

            'debug_BootCard throws when card missing' => function () {
                $game = new DebugTraitHost();
                $game->world->getAllCards();
                try {
                    $game->debug_BootCard(999999, 1);
                    Assert::true(false, 'expected UserException');
                } catch (UserException $e) {
                    Assert::contains('Card not found', $e->getMessage(), 'message');
                }
            },

            'debug_SetBounty puts bounty on the dude and fires Became-wanted' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);

                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->debug_SetBounty($dude->Id, 1);

                Assert::same(1, (int) $game->getCardObjectFromDb($dude->Id)->Bounty, 'bounty in db');
                Assert::same(1, (int) $game->world->getCardById($dude->Id)->Bounty, 'bounty in world');
                Assert::same([], $game->eventRows, 'event queue fully drained');
                Assert::same([], $game->gamestate->transitions, 'skipTransitions');

                // dudeWantedChanged is emitted only by the hub handling EventDudeBecameWanted.
                $wanted = $game->notifsOfType('dudeWantedChanged');
                Assert::count(1, $wanted, 'exactly one Became-wanted status notify');
                Assert::true($wanted[0]['args']['wanted'], 'became wanted (not no-longer)');
                Assert::same((int) $dude->Id, (int) $wanted[0]['args']['card_id'], 'which dude');
                Assert::same(1, (int) $wanted[0]['args']['controller_id'], 'controller');
                Assert::same(1, (int) $wanted[0]['args']['bounty'], 'bounty in payload');

                // Downstream consumer of the event: Jessica's hand cost recount.
                $costs = $game->notifsOfType('handCostsChanged');
                Assert::count(1, $costs, 'hand costs resent to controller');
                Assert::same('player:1', $costs[0]['channel'], 'private');
                $byId = [];
                foreach ($costs[0]['args']['costs'] as $c) {
                    $byId[(int) $c['id']] = $c['effectiveCost'];
                }
                Assert::same(9, $byId[$jessica->Id], 'Jessica 10 → 9');

                $log = $game->notifsOfType('dudeBountyChanged');
                Assert::count(1, $log, 'debug log notify');
                Assert::same((int) $dude->Id, (int) $log[0]['args']['card_id'], 'log card id');
                Assert::same($dude->getInjectCode(), $log[0]['args']['card_inject_code'], 'inject code');
                Assert::same(1, (int) $log[0]['args']['amount'], 'amount set');
            },

            'debug_SetBounty sets an exact amount' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);

                $game->notify->messages = [];
                $game->debug_SetBounty($dude->Id, 3);

                Assert::same(3, (int) $game->getCardObjectFromDb($dude->Id)->Bounty, 'bounty');
                $wanted = $game->notifsOfType('dudeWantedChanged');
                Assert::count(1, $wanted, 'one edge');
                Assert::same(3, (int) $wanted[0]['args']['bounty'], 'payload bounty');
                Assert::same(3, (int) $game->notifsOfType('dudeBountyChanged')[0]['args']['amount'], 'amount in log');
            },

            'debug_SetBounty replaces prior bounty absolutely without re-firing Became-wanted' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $game->debug_SetBounty($dude->Id, 1);

                $game->notify->messages = [];
                $game->debug_SetBounty($dude->Id, 3);

                Assert::same(3, (int) $game->getCardObjectFromDb($dude->Id)->Bounty, 'replaced not stacked');
                Assert::count(0, $game->notifsOfType('dudeWantedChanged'), 'no second Became-wanted');
                $log = $game->notifsOfType('dudeBountyChanged');
                Assert::count(1, $log, 'set log notify');
                Assert::same(3, (int) $log[0]['args']['amount'], 'amount set');
                Assert::same(3, (int) $log[0]['args']['bounty'], 'total bounty');
            },

            'debug_SetBounty zero clears bounty and fires No-longer-wanted' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $game->debug_SetBounty($dude->Id, 2);

                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->debug_SetBounty($dude->Id, 0);

                Assert::same(0, (int) $game->getCardObjectFromDb($dude->Id)->Bounty, 'bounty cleared in db');
                Assert::same(0, (int) $game->world->getCardById($dude->Id)->Bounty, 'bounty cleared in world');
                Assert::same([], $game->eventRows, 'event queue fully drained');
                Assert::same([], $game->gamestate->transitions, 'skipTransitions');

                // dudeWantedChanged(wanted=false) is only emitted by the hub for EventDudeNoLongerWanted.
                $wanted = $game->notifsOfType('dudeWantedChanged');
                Assert::count(1, $wanted, 'exactly one status notify');
                Assert::false($wanted[0]['args']['wanted'], 'no longer wanted');
                Assert::same(0, (int) $wanted[0]['args']['bounty'], 'bounty 0 in payload');
                Assert::same((int) $dude->Id, (int) $wanted[0]['args']['card_id'], 'which dude');
                Assert::same(1, (int) $wanted[0]['args']['controller_id'], 'controller');

                $costs = $game->notifsOfType('handCostsChanged');
                Assert::count(1, $costs, 'hand costs resent');
                $byId = [];
                foreach ($costs[0]['args']['costs'] as $c) {
                    $byId[(int) $c['id']] = $c['effectiveCost'];
                }
                Assert::true($byId[$jessica->Id] === null, 'printed cost applies again');

                $log = $game->notifsOfType('dudeBountyChanged');
                Assert::count(1, $log, 'debug log notify');
                Assert::same(0, (int) $log[0]['args']['amount'], 'amount 0');
                Assert::same(0, (int) $log[0]['args']['bounty'], 'log bounty 0');
                Assert::same(0, (int) $log[0]['args']['dude']['bounty'], 'dude payload bounty 0');
            },

            'debug_SetBounty zero on already-clear is a no-op edge' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $game->world->getAllCards();

                $game->notify->messages = [];
                $game->debug_SetBounty($dude->Id, 0);

                Assert::same(0, (int) $game->getCardObjectFromDb($dude->Id)->Bounty, 'still 0');
                Assert::count(0, $game->notifsOfType('dudeWantedChanged'), 'no No-longer-wanted');
                Assert::count(1, $game->notifsOfType('dudeBountyChanged'), 'set notify still fires');
            },

            'debug_SetBounty rejects missing / non-dude cards and negative amount' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $outfit = $game->createCardInLocation('24012', $game->getPlayerHomeName(1), 1, 1);
                $game->world->getAllCards();

                foreach ([[999999, 1, 'Dude not found'], [(int) $outfit->Id, 1, 'Dude not found'], [(int) $dude->Id, -1, 'cannot be negative']] as [$id, $amount, $msg]) {
                    try {
                        $game->debug_SetBounty($id, $amount);
                        Assert::true(false, 'expected UserException');
                    } catch (UserException $e) {
                        Assert::contains($msg, $e->getMessage(), 'message');
                    }
                }
                Assert::same(0, (int) $game->getCardObjectFromDb($dude->Id)->Bounty, 'no bounty');
                Assert::count(0, $game->notifsOfType('dudeWantedChanged'), 'no event');
            },

            'debug_SetBounty works again after clearing to zero' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $game->debug_SetBounty($dude->Id, 1);
                $game->debug_SetBounty($dude->Id, 0);

                $game->notify->messages = [];
                $game->debug_SetBounty($dude->Id, 1);

                Assert::same(1, (int) $game->getCardObjectFromDb($dude->Id)->Bounty, 'wanted again');
                $wanted = $game->notifsOfType('dudeWantedChanged');
                Assert::count(1, $wanted, 'edge fires again');
                Assert::true($wanted[0]['args']['wanted'], 'became wanted');
            },

            'debug_SetControl sets BonusControl and notifies' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $printed = (int) $dude->Control;

                $game->notify->messages = [];
                $game->debug_SetControl($dude->Id, 1);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(1, (int) $fresh->BonusControl, 'bonus control in db');
                Assert::same($printed, (int) $fresh->Control, 'printed control unchanged');
                Assert::same($printed + 1, (int) $fresh->ModifiedControl, 'modified control');
                Assert::same(1, (int) $game->world->getCardById($dude->Id)->BonusControl, 'world');

                $cp = $game->notifsOfType('dudeControlChanged');
                Assert::count(1, $cp, 'one control notify');
                Assert::same((int) $dude->Id, (int) $cp[0]['args']['card_id'], 'card_id');
                Assert::same($dude->getInjectCode(), $cp[0]['args']['card_inject_code'], 'inject');
                Assert::same(1, (int) $cp[0]['args']['amount'], 'amount');
                Assert::same($printed + 1, (int) $cp[0]['args']['modified_control'], 'modified in log');
                Assert::same(1, (int) $cp[0]['args']['dude']['bonusControl'], 'dude payload');
                Assert::true(isset($cp[0]['args']['control']), 'panel control');
                Assert::true(isset($cp[0]['args']['influence']), 'panel influence');
            },

            'debug_SetControl replaces prior BonusControl absolutely' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $printed = (int) $dude->Control;

                $game->debug_SetControl($dude->Id, 3);
                Assert::same(3, (int) $game->getCardObjectFromDb($dude->Id)->BonusControl, 'set 3');

                $game->notify->messages = [];
                $game->debug_SetControl($dude->Id, 1);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(1, (int) $fresh->BonusControl, 'replaced not stacked');
                Assert::same($printed + 1, (int) $fresh->ModifiedControl, 'modified absolute');
                $cp = $game->notifsOfType('dudeControlChanged');
                Assert::count(1, $cp, 'set notify');
                Assert::same(1, (int) $cp[0]['args']['amount'], 'amount in log');
                Assert::same($printed + 1, (int) $cp[0]['args']['modified_control'], 'total modified');
            },

            'debug_SetControl zero clears BonusControl and TurnControl' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $printed = (int) $dude->Control;
                $game->debug_SetControl($dude->Id, 2);
                $dude = $game->getCardObjectFromDb($dude->Id);
                $dude->TurnControl = 1;
                $dude->TurnControlLocation = Game::LOCATION_TOWN_SQUARE;
                $game->refreshDudeAttachmentBonuses($dude);
                $game->world->addCardToWorld($dude);

                $game->notify->messages = [];
                $game->debug_SetControl($dude->Id, 0);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(0, (int) $fresh->BonusControl, 'bonus cleared');
                Assert::same(0, (int) $fresh->TurnControl, 'turn cleared');
                Assert::same('', (string) $fresh->TurnControlLocation, 'turn location cleared');
                Assert::same($printed, (int) $fresh->Control, 'printed unchanged');
                Assert::same($printed, (int) $fresh->ModifiedControl, 'modified = printed only');
                Assert::same(0, (int) $game->world->getCardById($dude->Id)->BonusControl, 'world');

                $cp = $game->notifsOfType('dudeControlChanged');
                Assert::count(1, $cp, 'one clear notify');
                Assert::same((int) $dude->Id, (int) $cp[0]['args']['card_id'], 'card_id');
                Assert::same(0, (int) $cp[0]['args']['amount'], 'amount 0');
                Assert::same($printed, (int) $cp[0]['args']['modified_control'], 'modified in log');
                Assert::same(0, (int) $cp[0]['args']['dude']['bonusControl'], 'dude payload');
                Assert::true(isset($cp[0]['args']['control']), 'panel control');
                Assert::true(isset($cp[0]['args']['influence']), 'panel influence');
            },

            'debug_SetControl rejects missing / non-dude cards and negative amount' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $outfit = $game->createCardInLocation('24012', $game->getPlayerHomeName(1), 1, 1);
                $game->world->getAllCards();

                foreach ([[999999, 1, 'Dude not found'], [(int) $outfit->Id, 1, 'Dude not found'], [(int) $dude->Id, -1, 'cannot be negative']] as [$id, $amount, $msg]) {
                    try {
                        $game->debug_SetControl($id, $amount);
                        Assert::true(false, 'expected UserException');
                    } catch (UserException $e) {
                        Assert::contains($msg, $e->getMessage(), 'message');
                    }
                }
                Assert::same(0, (int) $game->getCardObjectFromDb($dude->Id)->BonusControl, 'no bonus');
                Assert::count(0, $game->notifsOfType('dudeControlChanged'), 'no notify');
            },

            'debug_ForceCheatinHand makes a legal GamblingHand evaluate as cheatin\'' => function () {
                $game = new DebugTraitHost();
                $this->seedLegalGamblingHand($game, 1);

                $before = $game->evaluateGamblingHand(1);
                Assert::true($before !== null && !$before->isCheatin(), 'legal before force');

                $game->debug_ForceCheatinHand(1);

                Assert::true($game->isForcedCheatinHand(1), 'flag set');
                $after = $game->evaluateGamblingHand(1);
                Assert::true($after !== null && $after->isCheatin(), 'forced cheatin\'');
                Assert::true($game->isForcedCheatinHand(1), 'sticky after evaluate');

                $notifs = $game->notifsOfType('message');
                Assert::true(count($notifs) >= 1, 'debug message');
                Assert::contains('cheatin', strtolower((string) $notifs[0]['message']), 'log mentions cheatin\'');
            },

            'debug_ClearForcedCheatinHand removes the force flag' => function () {
                $game = new DebugTraitHost();
                $this->seedLegalGamblingHand($game, 1);
                $game->debug_ForceCheatinHand(1);
                $game->debug_ForceCheatinHand(2);

                $game->notify->messages = [];
                $game->debug_ClearForcedCheatinHand(1);

                Assert::false($game->isForcedCheatinHand(1), 'player 1 cleared');
                Assert::true($game->isForcedCheatinHand(2), 'player 2 kept');
                $hand = $game->evaluateGamblingHand(1);
                Assert::true($hand !== null && !$hand->isCheatin(), 'legal again');

                $game->debug_ClearForcedCheatinHand(0);
                Assert::false($game->isForcedCheatinHand(2), 'all cleared');
            },

            'debug_ForceCheatinHand rejects invalid player' => function () {
                $game = new DebugTraitHost();
                try {
                    $game->debug_ForceCheatinHand(0);
                    Assert::true(false, 'expected UserException');
                } catch (UserException $e) {
                    Assert::contains('Invalid player', $e->getMessage(), 'message');
                }
            },

            'debug_ForceLegalHand makes a cheatin\' GamblingHand evaluate as legal' => function () {
                $game = new DebugTraitHost();
                $this->seedCheatinGamblingHand($game, 1);

                $before = $game->evaluateGamblingHand(1);
                Assert::true($before !== null && $before->isCheatin(), 'cheatin\' before force');

                $game->debug_ForceLegalHand(1);

                Assert::true($game->isForcedLegalHand(1), 'flag set');
                $after = $game->evaluateGamblingHand(1);
                Assert::true($after !== null && !$after->isCheatin(), 'forced legal');
                Assert::same($before->handRank, $after->handRank, 'rank unchanged');
                Assert::true($game->isForcedLegalHand(1), 'sticky after evaluate');

                $notifs = $game->notifsOfType('message');
                Assert::true(count($notifs) >= 1, 'debug message');
                Assert::contains('legal', strtolower((string) $notifs[0]['message']), 'log mentions legal');
            },

            'debug_ClearForcedLegalHand removes the force flag' => function () {
                $game = new DebugTraitHost();
                $this->seedCheatinGamblingHand($game, 1);
                $this->seedCheatinGamblingHand($game, 2);
                $game->debug_ForceLegalHand(1);
                $game->debug_ForceLegalHand(2);

                $game->notify->messages = [];
                $game->debug_ClearForcedLegalHand(1);

                Assert::false($game->isForcedLegalHand(1), 'player 1 cleared');
                Assert::true($game->isForcedLegalHand(2), 'player 2 kept');
                $hand = $game->evaluateGamblingHand(1);
                Assert::true($hand !== null && $hand->isCheatin(), 'cheatin\' again');

                $game->debug_ClearForcedLegalHand(0);
                Assert::false($game->isForcedLegalHand(2), 'all cleared');
            },

            'debug_ForceLegalHand rejects invalid player' => function () {
                $game = new DebugTraitHost();
                try {
                    $game->debug_ForceLegalHand(0);
                    Assert::true(false, 'expected UserException');
                } catch (UserException $e) {
                    Assert::contains('Invalid player', $e->getMessage(), 'message');
                }
            },

            'debug_ForceLegalHand clears an existing force-cheatin\' flag' => function () {
                $game = new DebugTraitHost();
                $this->seedLegalGamblingHand($game, 1);
                $game->debug_ForceCheatinHand(1);
                Assert::true($game->isForcedCheatinHand(1), 'cheatin\' forced first');

                $game->debug_ForceLegalHand(1);

                Assert::false($game->isForcedCheatinHand(1), 'cheatin\' flag dropped');
                Assert::true($game->isForcedLegalHand(1), 'legal flag set');
                $hand = $game->evaluateGamblingHand(1);
                Assert::true($hand !== null && !$hand->isCheatin(), 'evaluates legal');
            },

            'debug_ForceCheatinHand clears an existing force-legal flag' => function () {
                $game = new DebugTraitHost();
                $this->seedCheatinGamblingHand($game, 1);
                $game->debug_ForceLegalHand(1);
                Assert::true($game->isForcedLegalHand(1), 'legal forced first');

                $game->debug_ForceCheatinHand(1);

                Assert::false($game->isForcedLegalHand(1), 'legal flag dropped');
                Assert::true($game->isForcedCheatinHand(1), 'cheatin\' flag set');
                $hand = $game->evaluateGamblingHand(1);
                Assert::true($hand !== null && $hand->isCheatin(), 'evaluates cheatin\'');
            },

            'debug_SetDealer updates DEALER global and notifies dealer' => function () {
                $game = new DebugTraitHost();
                $game->globals->set(Game::DEALER, 1);

                $game->debug_SetDealer(2);

                Assert::same(2, (int) $game->globals->get(Game::DEALER, 0), 'dealer updated');
                $notifs = $game->notifsOfType('dealer');
                Assert::count(1, $notifs, 'one dealer notif');
                Assert::same(2, (int) $notifs[0]['args']['player_id'], 'player_id');
                Assert::same('Player Two', $notifs[0]['args']['player_name'], 'player_name');
                Assert::same('Dealer', $notifs[0]['args']['role'], 'role');
                Assert::same(['role'], $notifs[0]['args']['i18n'], 'i18n');
            },

            'debug_SetDealer rejects unknown or non-positive player' => function () {
                $game = new DebugTraitHost();
                $game->globals->set(Game::DEALER, 1);

                foreach ([0, 999] as $badId) {
                    try {
                        $game->debug_SetDealer($badId);
                        Assert::true(false, "expected UserException for {$badId}");
                    } catch (UserException $e) {
                        Assert::contains('Invalid player', $e->getMessage(), 'message');
                    }
                }

                Assert::same(1, (int) $game->globals->get(Game::DEALER, 0), 'dealer unchanged');
                Assert::count(0, $game->notifsOfType('dealer'), 'no dealer notif');
            },

            'debug_PlayDude seats a Dude at Home-{id} and notifies recruitDude' => function () {
                $game = new DebugTraitHost();
                $game->players[1]['player_stash'] = 5;

                $game->debug_PlayDude('24095', 1);

                Assert::same(1, $game->cards->countCardsInLocation('Home-1'), 'seated at home');
                $rows = $game->cards->getCardsInLocation('Home-1');
                $row = reset($rows);
                $dude = $game->getCardObjectFromDb((int) $row['id']);
                Assert::true($dude instanceof Dude, 'is a Dude');
                Assert::same('24095', $dude->Code, 'code');
                Assert::same(1, $dude->OwnerId, 'owner');
                Assert::same(1, $dude->ControllerId, 'controller');
                Assert::same('Home-1', $dude->Location, 'location');
                Assert::false($dude->Booted, 'unbooted');
                Assert::same(5, (int) $game->players[1]['player_stash'], 'stash untouched');

                $notifs = $game->notifsOfType('recruitDude');
                Assert::count(1, $notifs, 'one recruitDude notif');
                Assert::same(1, (int) $notifs[0]['args']['player_id'], 'player_id');
                Assert::same('Player One', $notifs[0]['args']['player_name'], 'player_name');
                Assert::same($dude->getInjectCode(), $notifs[0]['args']['dude_inject_code'], 'inject code');
                Assert::same((int) $dude->Id, (int) $notifs[0]['args']['dude']['id'], 'dude id');
                Assert::false(isset($notifs[0]['args']['stash']), 'stash omitted');
                Assert::same($game->getTotalInfluenceForPlayer(1), (int) $notifs[0]['args']['influence'], 'influence');
                Assert::same($game->getTotalControlForPlayer(1), (int) $notifs[0]['args']['control'], 'control');
            },

            'debug_PlayDude rejects invalid player, unknown card, and non-Dude' => function () {
                $game = new DebugTraitHost();

                foreach ([0, -1, 999] as $badId) {
                    try {
                        $game->debug_PlayDude('24095', $badId);
                        Assert::true(false, "expected UserException for player {$badId}");
                    } catch (UserException $e) {
                        Assert::contains('Invalid player', $e->getMessage(), 'invalid player msg');
                    }
                }

                try {
                    $game->debug_PlayDude('99999', 1);
                    Assert::true(false, 'expected UserException for unknown card');
                } catch (UserException $e) {
                    Assert::contains('Card not found', $e->getMessage(), 'unknown card msg');
                }

                // 24113 is a Deed (B & B Attorneys), not a Dude.
                try {
                    $game->debug_PlayDude('24113', 1);
                    Assert::true(false, 'expected UserException for non-Dude');
                } catch (UserException $e) {
                    Assert::contains('Card is not a Dude', $e->getMessage(), 'non-Dude msg');
                }

                Assert::same(0, $game->cards->countCardsInLocation('Home-1'), 'no card seated');
                Assert::count(0, $game->notifsOfType('recruitDude'), 'no recruitDude notif');
            },

            'debug_DiscardAttachedGoods unequips goods, discards it, and refreshes host' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $revolver = $this->attachRevolver($game, $dude);
                $hostBefore = $game->getCardObjectFromDb($dude->Id);
                Assert::same('Stud', $game->getDudeAttachmentBulletType($hostBefore), 'host Stud while equipped');

                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->debug_DiscardAttachedGoods($revolver->Id);

                $discarded = $game->getCardObjectFromDb($revolver->Id);
                Assert::same('Discard-1', $discarded->Location, 'owner discard');
                Assert::same(0, $game->cards->countCardsInLocation('Dude-' . $dude->Id), 'unequipped');
                Assert::same([], $game->eventRows, 'event queue fully drained');
                Assert::same([], $game->gamestate->transitions, 'skipTransitions');

                $hostAfter = $game->getCardObjectFromDb($dude->Id);
                Assert::same('Draw', $game->getDudeAttachmentBulletType($hostAfter), 'host back to Draw');

                $notifs = $game->notifsOfType('cardDiscardedFromPlay');
                Assert::count(1, $notifs, 'discard notif');
                Assert::same((int) $revolver->Id, (int) $notifs[0]['args']['card_id'], 'card_id');
                Assert::same($revolver->getInjectCode(), $notifs[0]['args']['card_inject_code'], 'inject');
                Assert::same('Dude-' . $dude->Id, $notifs[0]['args']['from_location'], 'from attachment');
                Assert::true(isset($notifs[0]['args']['dude']), 'host dude props');
                Assert::same((int) $dude->Id, (int) $notifs[0]['args']['dude_id'], 'dude_id');
                Assert::same('Draw', (string) $notifs[0]['args']['dude']['shooter'], 'client shooter');
                Assert::count(0, $game->notifsOfType('posseFormed'), 'no posse sync outside shootout');
            },

            'debug_DiscardAttachedGoods syncs posse when a shootout is active' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $revolver = $this->attachRevolver($game, $dude);
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$dude->Id]));

                $game->notify->messages = [];
                $game->debug_DiscardAttachedGoods($revolver->Id);

                Assert::same('Discard-1', $game->getCardObjectFromDb($revolver->Id)->Location, 'discarded');
                $sync = $game->notifsOfType('posseFormed');
                Assert::count(1, $sync, 'posse sync');
            },

            'debug_DiscardAttachedGoods rejects missing, non-goods, and unequipped cards' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $inHand = $game->createCardInLocation('24156', $game->getPlayerHandName(1), 1, 1);
                $game->world->getAllCards();

                foreach (
                    [
                        [999999, 'Goods not found'],
                        [(int) $dude->Id, 'Goods not found'],
                        [(int) $inHand->Id, 'not attached to a Dude'],
                    ] as [$id, $msg]
                ) {
                    try {
                        $game->debug_DiscardAttachedGoods($id);
                        Assert::true(false, 'expected UserException');
                    } catch (UserException $e) {
                        Assert::contains($msg, $e->getMessage(), 'message');
                    }
                }

                Assert::same('Hand-1', $game->getCardObjectFromDb($inHand->Id)->Location, 'hand untouched');
                Assert::count(0, $game->notifsOfType('cardDiscardedFromPlay'), 'no discard');
            },

            'debug_AddKeywordToCard grants a Dude keyword and notifies hover props' => function () {
                $game = new DebugTraitHost();
                $game->seedPlayers([1 => ['player_name' => 'A']]);
                $dude = $game->createCardInLocation('24078', 'Home-1', 1, 1);
                $printed = $dude->Keywords;

                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->debug_AddKeywordToCard($dude->Id, 'Deputy');

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::true($fresh instanceof Dude, 'still a Dude');
                Assert::same($printed, $fresh->Keywords, 'printed keywords unchanged');
                Assert::same(['Deputy'], $fresh->GrantedKeywords, 'grant stored');
                Assert::true($fresh->hasKeyword('Deputy'), 'hasKeyword');
                Assert::true(in_array('Deputy', $fresh->getPropertyArray($game)['keywords'], true), 'hover labels');
                Assert::same([], $game->eventRows, 'event queue fully drained');
                Assert::same([], $game->gamestate->transitions, 'skipTransitions');

                $notifs = $game->notifsOfType('cardKeywordsChanged');
                Assert::count(1, $notifs, 'one keyword notif');
                Assert::same('all', $notifs[0]['channel'], 'public');
                Assert::same((int) $dude->Id, (int) $notifs[0]['args']['card_id'], 'card_id');
                Assert::same($fresh->getInjectCode(), $notifs[0]['args']['card_inject_code'], 'inject');
                Assert::same('Deputy', $notifs[0]['args']['keyword'], 'keyword arg');
                Assert::true(in_array('Deputy', $notifs[0]['args']['card']['keywords'], true), 'card payload keywords');
            },

            'debug_AddKeywordToCard Huckster grant drains Bobo bullet refresh' => function () {
                $game = new DebugTraitHost();
                $game->seedPlayers([
                    1 => ['player_name' => 'A'],
                    2 => ['player_name' => 'B'],
                ]);
                $bobo = $game->createCardInLocation('24045', Game::LOCATION_TOWN_SQUARE, 1, 1);
                $plain = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 2, 2);
                $game->world->addCardToWorld($bobo);
                $game->refreshDudeAttachmentBonuses($bobo);
                Assert::same(1, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'printed until grant');

                $game->notify->messages = [];
                $game->debug_AddKeywordToCard($plain->Id, 'Huckster 2');

                Assert::true($game->getCardObjectFromDb($plain->Id)->hasKeyword('Huckster'), 'grant stuck');
                Assert::same(3, $game->getCardObjectFromDb($bobo->Id)->ModifiedBullets, 'Bobo +2 after drain');
                Assert::count(1, $game->notifsOfType('dudeBulletsChanged'), 'bullet badge notify');
                Assert::count(1, $game->notifsOfType('cardKeywordsChanged'), 'keyword hover notify');
            },

            'debug_AddKeywordToCard grants a keyword on a non-Dude in play' => function () {
                $game = new DebugTraitHost();
                $game->seedPlayers([1 => ['player_name' => 'A']]);
                $deed = $game->createCardInLocation('24113', 'StreetLeft-1', 1, 1);
                $printed = $deed->Keywords;

                $game->notify->messages = [];
                $game->debug_AddKeywordToCard($deed->Id, '  Rowdy  ');

                $fresh = $game->getCardObjectFromDb($deed->Id);
                Assert::same($printed, $fresh->Keywords, 'printed unchanged');
                Assert::same(['Rowdy'], $fresh->GrantedKeywords, 'trimmed grant');
                Assert::true($fresh->hasKeyword('Rowdy'), 'hasKeyword');
                $notifs = $game->notifsOfType('cardKeywordsChanged');
                Assert::count(1, $notifs, 'notif');
                Assert::true(in_array('Rowdy', $notifs[0]['args']['card']['keywords'], true), 'hover');
            },

            'debug_AddKeywordToCard grants a keyword on attached Goods' => function () {
                $game = new DebugTraitHost();
                $dude = $this->seatDudeAtHome($game);
                $revolver = $this->attachRevolver($game, $dude);

                $game->notify->messages = [];
                $game->debug_AddKeywordToCard($revolver->Id, 'Mystical');

                $fresh = $game->getCardObjectFromDb($revolver->Id);
                Assert::same(['Mystical'], $fresh->GrantedKeywords, 'goods grant');
                Assert::true($fresh->hasKeyword('Mystical'), 'hasKeyword');
                Assert::count(1, $game->notifsOfType('cardKeywordsChanged'), 'notif');
            },

            'debug_AddKeywordToCard rejects missing, out-of-play, and empty keyword' => function () {
                $game = new DebugTraitHost();
                $game->seedPlayers([1 => ['player_name' => 'A']]);
                $inHand = $game->createCardInLocation('24078', $game->getPlayerHandName(1), 1, 1);
                $dude = $game->createCardInLocation('24078', 'Home-1', 1, 1);
                $game->world->getAllCards();

                foreach (
                    [
                        [999999, 'Deputy', 'Card not found'],
                        [(int) $inHand->Id, 'Deputy', 'not in play'],
                        [(int) $dude->Id, '   ', 'cannot be empty'],
                    ] as [$id, $keyword, $msg]
                ) {
                    try {
                        $game->debug_AddKeywordToCard($id, $keyword);
                        Assert::true(false, 'expected UserException');
                    } catch (UserException $e) {
                        Assert::contains($msg, $e->getMessage(), 'message');
                    }
                }

                Assert::same([], $game->getCardObjectFromDb($dude->Id)->GrantedKeywords, 'in-play untouched');
                Assert::same([], $game->getCardObjectFromDb($inHand->Id)->GrantedKeywords, 'hand untouched');
                Assert::count(0, $game->notifsOfType('cardKeywordsChanged'), 'no notif');
            },
        ];
    }

    private function attachRevolver(DebugTraitHost $game, Dude $dude): Goods
    {
        $revolver = $game->createCardInLocation('24156', $game->getDudeAttachmentLocationName($dude->Id), 1, 1);
        $game->refreshDudeAttachmentBonuses($dude, $revolver->Id);
        $game->world->addCardToWorld($dude);
        $game->world->addCardToWorld($revolver);
        Assert::true($revolver instanceof Goods, 'revolver is goods');
        /** @var Goods $revolver */
        return $revolver;
    }

    private function seedLegalGamblingHand(DebugTraitHost $game, int $playerId): void
    {
        $this->seedGamblingHandFaces($game, $playerId, [
            ['Clubs', 6], ['Spades', 6], ['Hearts', 2], ['Diams', 3], ['Clubs', 4],
        ]);
    }

    /** Cheatin' four of a kind: duplicate 6♣. */
    private function seedCheatinGamblingHand(DebugTraitHost $game, int $playerId): void
    {
        $this->seedGamblingHandFaces($game, $playerId, [
            ['Clubs', 6], ['Clubs', 6], ['Hearts', 6], ['Diams', 6], ['Hearts', 12],
        ]);
    }

    /**
     * @param list<array{0:string,1:int}> $faces
     */
    private function seedGamblingHandFaces(DebugTraitHost $game, int $playerId, array $faces): void
    {
        $loc = $game->getPlayerGamblingHandName($playerId);
        $i = 1;
        foreach ($faces as [$suit, $rank]) {
            $card = $game->createCardInLocation('24095', $loc, $playerId, $playerId);
            $card->Suit = $suit;
            $card->Rank = $rank;
            $game->updateCardObjectInDb($card);
            $game->moveCard($card->Id, $loc, $i++, $card);
        }
    }

    private function seatDudeAtHome(DebugTraitHost $game): Dude
    {
        $game->seedPlayers([1 => ['player_name' => 'A']]);
        $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
        $game->buildDecks();
        $dude = null;
        foreach ($game->cards->getCardsInLocation('Deck-1') as $row) {
            $card = $game->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Dude) {
                $game->moveCard($card->Id, 'Home-1', 1, $card);
                $dude = $card;
                break;
            }
        }
        Assert::true($dude !== null, 'dude seated');
        /** @var Dude $dude */
        return $dude;
    }
}
