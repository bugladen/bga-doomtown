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
        ];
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
