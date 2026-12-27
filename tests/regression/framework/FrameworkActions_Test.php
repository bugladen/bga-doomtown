<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\world\events\EventCardDiscardedFromPlay;

class FrameworkActions_Test extends TestCase
{
    public function name(): string
    {
        return 'FrameworkActionsTrait';
    }

    private function gameWithDudeAtHome(int $playerId = 1): array
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
        $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
        $game->buildDecks();
        $dude = null;
        foreach ($game->cards->getCardsInLocation('Deck-' . $playerId) as $row) {
            $card = $game->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Dude) {
                $game->moveCard($card->Id, 'Home-' . $playerId, $playerId, $card);
                $dude = $card;
                break;
            }
        }
        Assert::true($dude instanceof Dude, 'dude seated');
        $game->currentPlayerId = $playerId;
        $game->eventRows = [];
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return [$game, $dude];
    }

    public function tests(): array
    {
        return [
            'actPickDeck success writes deck_source and releases player' => function () {
                $game = new FrameworkActionsGame();
                $game->currentPlayerId = 1;

                $game->actPickDeck('starter', 'SDSloaneGang');

                Assert::true($game->players[1]['deck_source'] !== null, 'deck_source set');
                $deck = json_decode($game->players[1]['deck_source']);
                Assert::same('SDSloaneGang', $deck->id, 'id');
                Assert::same('24012', $game->players[1]['player_outfit'], 'outfit');
                Assert::count(0, $game->notifsOfType('deckChosen'), 'no public announce yet');
                $private = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['channel'] === 'player:1' && $m['type'] === 'message'
                ));
                Assert::count(1, $private, 'private confirm');
                Assert::same(
                    [['playerId' => 1, 'transition' => 'deckPicked']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },

            'actPickDeck rejects when already chosen' => function () {
                $game = new FrameworkActionsGame();
                $game->currentPlayerId = 1;
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                Assert::throws(
                    fn() => $game->actPickDeck('starter', 'SDLawDogs'),
                    'already chose',
                    'already chosen'
                );
            },

            'actPickDeck rejects non-starter type' => function () {
                $game = new FrameworkActionsGame();
                Assert::throws(
                    fn() => $game->actPickDeck('custom', 'SDSloaneGang'),
                    'Invalid deck type',
                    'type'
                );
            },

            'actPickDeck rejects unknown starter id' => function () {
                $game = new FrameworkActionsGame();
                Assert::throws(
                    fn() => $game->actPickDeck('starter', 'SDMissing'),
                    'Invalid starter deck',
                    'id'
                );
            },

            'actPickDeck allows the same starter as another player' => function () {
                $game = new FrameworkActionsGame();
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->currentPlayerId = 2;

                $game->actPickDeck('starter', 'SDSloaneGang');

                $deck = json_decode($game->players[2]['deck_source']);
                Assert::same('SDSloaneGang', $deck->id, 'same starter');
                Assert::same('24012', $game->players[2]['player_outfit'], 'outfit');
            },

            'actConfirmGamblin releases the player toward gamblinDone' => function () {
                $game = new FrameworkActionsGame();
                $game->currentPlayerId = 1;
                $game->actConfirmGamblin();
                Assert::same(
                    [['playerId' => 1, 'transition' => 'gamblinDone']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },

            'actReactionForState refuses a missing source' => function () {
                $game = new FrameworkActionsGame();
                $game->globals->set(Game::TRANSITION_SOURCE_ID, 0);
                $game->globals->set(Game::TRANSITION_INTERNAL_ID, '');
                Assert::throws(
                    fn() => $game->actReactionForState('pass'),
                    'Unable to process React',
                    'no source'
                );
            },

            'actPayForReaction returns to events hub via paid' => function () {
                $game = new FrameworkActionsGame();
                $game->gamestate->transitions = [];
                $game->actPayForReaction('[]');
                Assert::same(['paid'], $game->gamestate->transitions, 'paid');
            },

            'actBack returns to reaction picker' => function () {
                $game = new FrameworkActionsGame();
                $game->gamestate->transitions = [];
                $game->actBack();
                Assert::same(['back'], $game->gamestate->transitions, 'back');
            },

            'actChooseNextReaction resumes events hub' => function () {
                $game = new FrameworkActionsGame();
                $game->gamestate->transitions = [];
                $game->actChooseNextReaction('[]');
                Assert::same([''], $game->gamestate->transitions, 'empty transition');
            },

            'actConfirmUpkeepDiscard queues discard events when remaining upkeep fits' => function () {
                [$game, $dude] = $this->gameWithDudeAtHome(1);
                $dude->ModifiedUpkeep = 3;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 0;

                $game->actConfirmUpkeepDiscard((string) $dude->Id);

                Assert::same(['discardEvents'], $game->gamestate->transitions, 'to events');
                Assert::count(1, $game->eventRows, 'one discard event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventCardDiscardedFromPlay::class, $event, 'discard event');
                Assert::same((int) $dude->Id, $event->cardId, 'card id');
                Assert::same('Home-1', $event->fromLocation, 'from home');
            },

            'actConfirmUpkeepDiscard rejects zero-upkeep Dude' => function () {
                [$game, $dude] = $this->gameWithDudeAtHome(1);
                $dude->ModifiedUpkeep = 0;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 0;
                Assert::throws(
                    fn() => $game->actConfirmUpkeepDiscard((string) $dude->Id),
                    'zero upkeep',
                    'rejects zero upkeep'
                );
            },

            'actConfirmUpkeepDiscard rejects when remaining upkeep still exceeds Stash' => function () {
                [$game, $expensive] = $this->gameWithDudeAtHome(1);
                $expensive->ModifiedUpkeep = 2;
                $game->updateCardObjectInDb($expensive);
                $other = null;
                foreach ($game->cards->getCardsInLocation('Deck-1') as $row) {
                    $card = $game->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof Dude && $card->Id !== $expensive->Id) {
                        $game->moveCard($card->Id, 'Home-1', 1, $card);
                        $other = $card;
                        break;
                    }
                }
                Assert::true($other instanceof Dude, 'second dude');
                $other->ModifiedUpkeep = 5;
                $game->updateCardObjectInDb($other);
                $game->players[1]['player_stash'] = 1;

                Assert::throws(
                    fn() => $game->actConfirmUpkeepDiscard((string) $expensive->Id),
                    'afford the remaining',
                    'must discard enough'
                );
            },

            'actConfirmUpkeepDiscard reserves bank debt when judging remaining upkeep' => function () {
                [$game, $dude] = $this->gameWithDudeAtHome(1);
                $dude->ModifiedUpkeep = 2;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 2;
                $game->players[1]['player_bank_debt'] = 1;

                Assert::throws(
                    fn() => $game->actConfirmUpkeepDiscard(''),
                    'afford the remaining',
                    'debt reserves GR'
                );
            },

            'Hand scanner only offers Action cards (HandAction), never Dudes or Deeds in hand' => function () {
                $game = new FrameworkActionsGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                ]);
                $game->players[1]['player_stash'] = 10;
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                // In-play dudes for both players so Mugging and Yan Li / Allie targets exist.
                $game->createCardInLocation('24070', Game::LOCATION_TOWN_SQUARE, 1, 1);
                $game->createCardInLocation('24070', $game->getPlayerHomeName(2), 2, 2);

                $hand = $game->getPlayerHandName(1);
                $deedInHand = $game->createCardInLocation('24112', $hand, 1, 1); // Yan Li's Tailoring
                $dudeInHand = $game->createCardInLocation('24078', $hand, 1, 1); // Allie Hensman
                $actionInHand = $game->createCardInLocation('24216', $hand, 1, 1); // Mugging (Action)

                $handCards = $game->getHandCardsWithActionsForPlayer(1);
                $handCodes = array_map(static fn($c) => $c->Code, $handCards);
                Assert::same(['24216'], $handCodes, 'only Action card returned from hand');

                foreach ($deedInHand->getActions() as $a) {
                    Assert::false($a->isAvailableToPlayer(1, $game), 'Deed CardAction unavailable in hand');
                }
                foreach ($dudeInHand->getActions() as $a) {
                    Assert::false($a->isAvailableToPlayer(1, $game), 'Dude CardAction unavailable in hand');
                }

                $noonCodes = array_map(
                    static fn(array $e) => $e['card']->Code,
                    $game->getAvailableNoonActionsForPlayer(1)
                );
                Assert::true(in_array($actionInHand->Code, $noonCodes, true), 'HandAction Action card offered');
                Assert::false(in_array($deedInHand->Code, $noonCodes, true), 'Deed in hand not offered');
                Assert::false(in_array($dudeInHand->Code, $noonCodes, true), 'Dude in hand not offered');
            },
        ];
    }
}
