<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardInfluenceChanged;

/**
 * EventCardInfluenceChanged — ModifiedInfluence amount deltas via
 * refreshDudeAttachmentBonuses (goods + continuous ability bonuses / Miranda).
 */
class CardInfluence_Test extends TestCase
{
    public function name(): string
    {
        return 'CardInfluence events';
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
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $outfit = $game->createCardInLocation('24012', $game->getPlayerHomeName(1), 1, 1);
        $game->players[1]['outfit_card_id'] = $outfit->Id;

        return $game;
    }

    private function putDude(FrameworkActionsGame $game, string $code, int $playerId, string $location): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    /**
     * @return Dude&object{influenceChanged: list<EventCardInfluenceChanged>}
     */
    private function influenceSpy(FrameworkActionsGame $game): Dude
    {
        $spy = new class extends Dude {
            /** @var list<EventCardInfluenceChanged> */
            public array $influenceChanged = [];

            public function handleEvent(Event $event): void
            {
                parent::handleEvent($event);
                if ($event instanceof EventCardInfluenceChanged) {
                    $this->influenceChanged[] = $event;
                }
            }
        };
        $spy->Id = 999092;
        $spy->ControllerId = 1;
        $spy->OwnerId = 1;
        $spy->Location = Game::LOCATION_TOWN_SQUARE;
        // WHY: build first — an unbuilt world wipes ad-hoc cards on commit / queueEvent.
        $game->world->buildWorld();
        $game->world->addCardToWorld($spy);

        return $spy;
    }

    private function putGoodsOnDude(FrameworkActionsGame $game, Dude $dude, string $code): Goods
    {
        $goods = $game->createCardInLocation(
            $code,
            $game->getDudeAttachmentLocationName($dude->Id),
            1,
            1
        );
        Assert::instanceOf(Goods::class, $goods, 'goods');
        $game->updateCardObjectInDb($goods);

        return $goods;
    }

    public function tests(): array
    {
        return [
            'Fancy New Hat attach fires InfluenceChanged' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24070', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->influenceSpy($game);
                $printed = (int) $dude->Influence;
                $hat = $this->putGoodsOnDude($game, $dude, '24179');

                $game->refreshDudeAttachmentBonuses($dude, $hat->Id);
                $game->world->runEvents(true);

                Assert::same($printed + 1, (int) $game->getCardObjectFromDb($dude->Id)->ModifiedInfluence, 'hat +1');
                Assert::count(1, $spy->influenceChanged, 'InfluenceChanged once');
                Assert::same($printed, $spy->influenceChanged[0]->previousInfluence, 'from printed');
                Assert::same($printed + 1, $spy->influenceChanged[0]->influence, 'to +1');
                Assert::same($dude->Id, $spy->influenceChanged[0]->cardId, 'card');
                Assert::same($hat->Id, $spy->influenceChanged[0]->sourceId, 'source is hat');
            },

            'refresh with no influence delta is a no-op for InfluenceChanged' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24070', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->influenceSpy($game);

                $game->refreshDudeAttachmentBonuses($dude);
                $game->world->runEvents(true);

                Assert::count(0, $spy->influenceChanged, 'no delta');
            },

            'Hat detach restores influence and re-fires InfluenceChanged' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24070', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->influenceSpy($game);
                $printed = (int) $dude->Influence;
                $hat = $this->putGoodsOnDude($game, $dude, '24179');
                $game->refreshDudeAttachmentBonuses($dude, $hat->Id);
                $game->world->runEvents(true);
                $spy->influenceChanged = [];

                $game->moveCard($hat->Id, $game->getPlayerDiscardName(1), 0, $hat);
                $game->refreshDudeAttachmentBonuses($game->getCardObjectFromDb($dude->Id), $hat->Id);
                $game->world->runEvents(true);

                Assert::same($printed, (int) $game->getCardObjectFromDb($dude->Id)->ModifiedInfluence, 'restored');
                Assert::count(1, $spy->influenceChanged, 'detach fires');
                Assert::same($printed + 1, $spy->influenceChanged[0]->previousInfluence, 'from +1');
                Assert::same($printed, $spy->influenceChanged[0]->influence, 'to printed');
            },

            'Miranda CP grant fires InfluenceChanged via commitCardControlChange' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24082', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->influenceSpy($game);
                Assert::same(1, (int) $dude->ModifiedInfluence, 'printed');

                $game->addBonusControlToDude($dude, 1, $dude->Id);
                $game->world->runEvents(true);

                Assert::same(2, (int) $game->getCardObjectFromDb($dude->Id)->ModifiedInfluence, 'While +1');
                Assert::count(1, $spy->influenceChanged, 'InfluenceChanged');
                Assert::same(1, $spy->influenceChanged[0]->previousInfluence, 'from 1');
                Assert::same(2, $spy->influenceChanged[0]->influence, 'to 2');
                Assert::same($dude->Id, $spy->influenceChanged[0]->sourceId, 'source from CP grant');
            },

            'Miranda CP clear drops influence and fires InfluenceChanged' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24082', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->influenceSpy($game);
                $game->addBonusControlToDude($dude, 1, $dude->Id);
                $game->world->runEvents(true);
                $spy->influenceChanged = [];

                $game->setBonusControlOnDude($game->getCardObjectFromDb($dude->Id), 0, 0, true);
                $game->world->runEvents(true);

                Assert::same(1, (int) $game->getCardObjectFromDb($dude->Id)->ModifiedInfluence, 'While off');
                Assert::count(1, $spy->influenceChanged, 'loss fires');
                Assert::same(2, $spy->influenceChanged[0]->previousInfluence, 'from 2');
                Assert::same(1, $spy->influenceChanged[0]->influence, 'to 1');
            },

            'moveAttachedGoodsToDude transfers influence events both ways' => function () {
                $game = $this->game();
                $from = $this->putDude($game, '24070', 1, Game::LOCATION_TOWN_SQUARE);
                $to = $this->putDude($game, '24071', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->influenceSpy($game);
                $hat = $this->putGoodsOnDude($game, $from, '24179');
                $game->refreshDudeAttachmentBonuses($from, $hat->Id);
                $game->world->runEvents(true);
                $spy->influenceChanged = [];

                $game->moveAttachedGoodsToDude($hat, $to, 1);
                $game->world->runEvents(true);

                $fromPrinted = (int) $game->getCardObjectFromDb($from->Id)->Influence;
                $toPrinted = (int) $game->getCardObjectFromDb($to->Id)->Influence;
                Assert::same($fromPrinted, (int) $game->getCardObjectFromDb($from->Id)->ModifiedInfluence, 'from restored');
                Assert::same($toPrinted + 1, (int) $game->getCardObjectFromDb($to->Id)->ModifiedInfluence, 'to +1');
                Assert::count(2, $spy->influenceChanged, 'from loss + to gain');
                Assert::same($hat->Id, $spy->influenceChanged[0]->sourceId, 'from source');
                Assert::same($hat->Id, $spy->influenceChanged[1]->sourceId, 'to source');
            },

            'Negative influence modifier floors ModifiedInfluence at 0 and stacks raw modifiers' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24070', 1, Game::LOCATION_TOWN_SQUARE);
                $printed = (int) $dude->Influence;

                // Drop below 0 by subtracting printed + 1
                $game->addTurnInfluenceToDude($dude, -($printed + 1), 0);
                $game->world->runEvents(true);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(-($printed + 1), (int) $fresh->TurnInfluence, 'raw TurnInfluence preserved');
                Assert::same(0, (int) $fresh->ModifiedInfluence, 'ModifiedInfluence floors at 0');
                Assert::same(0, $game->getTotalInfluenceForPlayer(1), 'player total influence never goes negative');

                // Adding +1 cancels the -1 below 0 rather than raising ModifiedInfluence to 1
                $game->addTurnInfluenceToDude($fresh, 1, 0);
                $game->world->runEvents(true);

                $afterPlus = $game->getCardObjectFromDb($dude->Id);
                Assert::same(-$printed, (int) $afterPlus->TurnInfluence, 'raw TurnInfluence stacked to -printed');
                Assert::same(0, (int) $afterPlus->ModifiedInfluence, 'ModifiedInfluence stays 0 after +1');
            },
        ];
    }
}
