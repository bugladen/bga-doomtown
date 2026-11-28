<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\DebugTraitHost;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;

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
        ];
    }

    private function seedLegalGamblingHand(DebugTraitHost $game, int $playerId): void
    {
        $loc = $game->getPlayerGamblingHandName($playerId);
        $faces = [
            ['Clubs', 6], ['Spades', 6], ['Hearts', 2], ['Diams', 3], ['Clubs', 4],
        ];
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
