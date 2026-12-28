<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\dt2\_24066;
use Bga\Games\doomtown\States\dt2\State_24066;

/**
 * _24066 Philip Swinford — optional play-hand discard/draw when an opponent
 * reveals a cheatin' hand and yours is legal.
 */
class _24066_Test extends TestCase
{
    public function name(): string
    {
        return '_24066 Philip Swinford';
    }

    private function game(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->clearShootoutState();
        $game->globals->set(Game::CHEATIN_REVEAL_TRAIT_QUEUE, '[]');
        $game->globals->set(Game::CHEATIN_REVEAL_TRAIT_CONTEXT, '');
        $game->globals->set(Game::GAMBLIN_HAND_LEGAL, '[]');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
    }

    private function putPhilip(FrameworkActionsGame $game, string $location, int $playerId = 1): _24066
    {
        $philip = $game->createCardInLocation('24066', $location, $playerId, $playerId);
        Assert::instanceOf(_24066::class, $philip, 'Philip seeded');
        $game->world->addCardToWorld($philip);

        return $philip;
    }

    /**
     * @param list<array{0:string,1:int}> $faces
     */
    private function seedGamblingHand(FrameworkActionsGame $game, int $playerId, array $faces): void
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

    /** @return list<array{0:string,1:int}> */
    private function legalFaces(): array
    {
        return [['Clubs', 6], ['Spades', 6], ['Hearts', 2], ['Diams', 3], ['Clubs', 4]];
    }

    /** @return list<array{0:string,1:int}> */
    private function cheatinFaces(): array
    {
        return [['Clubs', 6], ['Clubs', 6], ['Hearts', 6], ['Diams', 6], ['Hearts', 12]];
    }

    private function setupShootout(FrameworkActionsGame $game): void
    {
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
        $game->globals->set(Game::SHOOTOUT_HAND_RANK_DELTAS, '{}');
        $game->globals->set(Game::SHOOTOUT_HAND_RANK_MODIFIED, '[]');
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, '[]');
    }

    private function putPlayHandCard(FrameworkActionsGame $game, int $playerId): int
    {
        $card = $game->createCardInLocation('24070', $game->getPlayerHandName($playerId), $playerId, $playerId);

        return $card->Id;
    }

    private function putDeckCard(FrameworkActionsGame $game, int $playerId): int
    {
        $card = $game->createCardInLocation('24071', $game->getPlayerDeckName($playerId), $playerId, $playerId);

        return $card->Id;
    }

    public function tests(): array
    {
        return [
            'Printed stats match the card (2 Spades, Draw 1, Inf 1, Cost 3, Upkeep 0, Deputy)' => function () {
                $game = $this->game();
                $philip = $this->putPhilip($game, Game::LOCATION_TOWN_SQUARE);
                Assert::same('Spades', $philip->Suit, 'suit');
                Assert::same(2, $philip->Rank, 'rank');
                Assert::same('Spades2', $philip->Value, 'value token');
                Assert::same(3, $philip->Cost, 'cost');
                Assert::same(1, $philip->Bullets, 'bullets');
                Assert::same(1, $philip->Influence, 'influence');
                Assert::same(0, $philip->Upkeep, 'upkeep');
                Assert::same('Draw', $philip->Shooter, 'draw');
                Assert::true($philip->hasKeyword('Deputy'), 'deputy');
            },

            'shootout: opponent cheatin + own legal offers Philip even out of posse' => function () {
                $game = $this->game();
                $philip = $this->putPhilip($game, 'Home-1');
                $this->putPlayHandCard($game, 1);
                $this->setupShootout($game);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->stShootoutReveal();

                Assert::same(['traits'], $game->gamestate->transitions, 'pauses for traits');
                $queue = $game->getCheatinRevealTraitQueue();
                Assert::count(1, $queue, 'one offer');
                Assert::same($philip->Id, $queue[0]['dudeId'], 'philip');
                Assert::same(1, $queue[0]['playerId'], 'controller');

                $game->gamestate->transitions = [];
                $game->stCheatinRevealTraitsCheck();
                Assert::same(['play'], $game->gamestate->transitions, 'opens 24066');
                Assert::same(1, $game->activePlayerId, 'philip controller acts');
            },

            'shootout: no offer when own hand is also cheatin' => function () {
                $game = $this->game();
                $this->putPhilip($game, Game::LOCATION_TOWN_SQUARE);
                $this->putPlayHandCard($game, 1);
                $this->setupShootout($game);
                $this->seedGamblingHand($game, 1, $this->cheatinFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->stShootoutReveal();

                Assert::same([], $game->getCheatinRevealTraitQueue(), 'own cheatin blocks');
            },

            'shootout: no offer when opponent hand is legal' => function () {
                $game = $this->game();
                $this->putPhilip($game, Game::LOCATION_TOWN_SQUARE);
                $this->putPlayHandCard($game, 1);
                $this->setupShootout($game);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->legalFaces());

                $game->stShootoutReveal();

                Assert::same([], $game->getCheatinRevealTraitQueue(), 'legal opponent');
            },

            'no offer when Philip is in hand' => function () {
                $game = $this->game();
                $this->putPhilip($game, 'Hand-1');
                $this->putPlayHandCard($game, 1);
                $this->setupShootout($game);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->stShootoutReveal();

                Assert::same([], $game->getCheatinRevealTraitQueue(), 'hand Philip silent');
            },

            'no offer when play hand is empty' => function () {
                $game = $this->game();
                $this->putPhilip($game, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootout($game);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->stShootoutReveal();

                Assert::same([], $game->getCheatinRevealTraitQueue(), 'cannot discard');
            },

            'confirm discards from play hand and draws a card' => function () {
                $game = $this->game();
                $philip = $this->putPhilip($game, Game::LOCATION_TOWN_SQUARE);
                $discardId = $this->putPlayHandCard($game, 1);
                $drawId = $this->putDeckCard($game, 1);
                $this->setupShootout($game);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());
                $game->stShootoutReveal();
                $game->stCheatinRevealTraitsCheck();

                $state = new State_24066($game);
                $args = $state->getArgs();
                Assert::same($philip->Id, $args['dudeId'], 'args dude');
                Assert::same(1, count($args['_private'][1]['hand']), 'private play hand');

                $state->actConfirm24066($discardId);

                Assert::same(
                    $game->getPlayerDiscardName(1),
                    $game->getCardObjectFromDb($discardId)->Location,
                    'discarded from play hand'
                );
                Assert::same(
                    $game->getPlayerHandName(1),
                    $game->getCardObjectFromDb($drawId)->Location,
                    'drew into play hand'
                );
                Assert::same([], $game->getCheatinRevealTraitQueue(), 'offer consumed');
                Assert::same(['next'], array_slice($game->gamestate->transitions, -1), 'returns to check');
                Assert::count(1, $game->notifsOfType('cardDiscardedFromHand'), 'discard notif');
                Assert::count(1, $game->notifsOfType('drawCard'), 'private draw');
            },

            'decline leaves the play hand unchanged' => function () {
                $game = $this->game();
                $this->putPhilip($game, Game::LOCATION_TOWN_SQUARE);
                $handId = $this->putPlayHandCard($game, 1);
                $this->setupShootout($game);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());
                $game->stShootoutReveal();
                $game->stCheatinRevealTraitsCheck();

                $state = new State_24066($game);
                $state->actDecline24066();

                Assert::same('Hand-1', $game->getCardObjectFromDb($handId)->Location, 'still in play hand');
                Assert::same([], $game->getCheatinRevealTraitQueue(), 'offer consumed');
            },

            'confirm rejects a poker draw-hand card' => function () {
                $game = $this->game();
                $this->putPhilip($game, Game::LOCATION_TOWN_SQUARE);
                $this->putPlayHandCard($game, 1);
                $this->setupShootout($game);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());
                $game->stShootoutReveal();
                $game->stCheatinRevealTraitsCheck();

                $drawHandId = (int) array_values($game->cards->getCardsInLocation('GamblingHand-1'))[0]['id'];
                $state = new State_24066($game);
                Assert::throws(
                    fn () => $state->actConfirm24066($drawHandId),
                    'play hand',
                    'draw-hand card rejected'
                );
            },

            'gamblin: Lowball resolution snapshots legality then offers after events drain' => function () {
                $game = $this->game();
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDLawDogs'));
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDSloaneGang'));
                $game->buildDecks();
                $philip = $this->putPhilip($game, Game::LOCATION_TOWN_SQUARE);
                $this->putPlayHandCard($game, 1);
                $game->stGamblin();

                $force = function (int $playerId, array $faces) use ($game): void {
                    $rows = array_values($game->cards->getCardsInLocation('GamblingHand-' . $playerId));
                    foreach ($rows as $i => $row) {
                        $card = $game->getCardObjectFromDb((int) $row['id']);
                        $card->Rank = $faces[$i][1];
                        $card->Suit = $faces[$i][0];
                        $game->updateCardObjectInDb($card);
                    }
                };
                $force(1, $this->legalFaces());
                $force(2, $this->cheatinFaces());

                $game->stGamblinResolution();
                Assert::true($game->isGamblinHandLegal(1), 'alice legal snapshot');
                Assert::false($game->isGamblinHandLegal(2), 'bob cheatin snapshot');
                Assert::same(5, $game->cards->countCardsInLocation('GamblingHand-1'), 'Lowball held for Cheatin\' Resolutions');

                $game->world->runEvents(true);
                $queue = $game->getCheatinRevealTraitQueue();
                Assert::count(1, $queue, 'philip offered after drain');
                Assert::same($philip->Id, $queue[0]['dudeId'], 'philip id');
            },

            'gamblin: legal snapshot after Lowball discard still offers Philip' => function () {
                $game = $this->game();
                $philip = $this->putPhilip($game, Game::LOCATION_TOWN_SQUARE);
                $this->putPlayHandCard($game, 1);
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 0);
                $game->globals->set(Game::GAMBLIN_HAND_LEGAL, '[1]');
                $game->globals->set(Game::CHEATIN_REVEAL_TRAIT_CONTEXT, 'gamblin');
                $game->world->queueEvent(EventFactory::createCheatinHandEvent(2, 8));
                $game->world->runEvents(true);

                $queue = $game->getCheatinRevealTraitQueue();
                Assert::count(1, $queue, 'gamblin offer');
                Assert::same($philip->Id, $queue[0]['dudeId'], 'philip');

                $game->gamestate->transitions = [];
                $game->stCheatinRevealTraitsCheck();
                Assert::same(['play'], $game->gamestate->transitions, 'opens window');
            },

            'gamblin: own illegal snapshot does not offer' => function () {
                $game = $this->game();
                $this->putPhilip($game, Game::LOCATION_TOWN_SQUARE);
                $this->putPlayHandCard($game, 1);
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 0);
                $game->globals->set(Game::GAMBLIN_HAND_LEGAL, '[]');
                $game->world->queueEvent(EventFactory::createCheatinHandEvent(2, 8));
                $game->world->runEvents(true);

                Assert::same([], $game->getCheatinRevealTraitQueue(), 'own illegal');
            },

            'empty queue resumes shootout Resolution check' => function () {
                $game = $this->game();
                $game->globals->set(Game::CHEATIN_REVEAL_TRAIT_CONTEXT, 'shootout');
                $game->clearCheatinRevealTraitQueue();
                $game->gamestate->transitions = [];

                $game->stCheatinRevealTraitsCheck();

                Assert::same(['shootout'], $game->gamestate->transitions, 'resume shootout');
            },

            'empty queue resumes Gamblin Cheatin Resolution check' => function () {
                $game = $this->game();
                $game->globals->set(Game::CHEATIN_REVEAL_TRAIT_CONTEXT, 'gamblin');
                $game->clearCheatinRevealTraitQueue();
                $game->gamestate->transitions = [];

                $game->stCheatinRevealTraitsCheck();

                Assert::same(['gamblin'], $game->gamestate->transitions, 'resume gamblin');
            },
        ];
    }
}
