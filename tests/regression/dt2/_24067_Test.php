<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\dt2\_24067;
use Bga\Games\doomtown\cards\Dude;

/**
 * _24067 Tommy Harden — shootout cheatin' reveal raises hand rank by 1,
 * or by 2 instead when the controller's draw hand is also legal.
 */
class _24067_Test extends TestCase
{
    public function name(): string
    {
        return '_24067 Tommy Harden';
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
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
    }

    private function putTommy(FrameworkActionsGame $game, string $location, int $playerId = 1): _24067
    {
        $tommy = $game->createCardInLocation('24067', $location, $playerId, $playerId);
        Assert::instanceOf(_24067::class, $tommy, 'Tommy seeded');
        $game->world->addCardToWorld($tommy);

        return $tommy;
    }

    private function putDude(FrameworkActionsGame $game, int $playerId, string $location): Dude
    {
        $dude = $game->createCardInLocation('24070', $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $game->world->addCardToWorld($dude);

        return $dude;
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

    /** Two sixes (Clubs + Spades): a legal hand. */
    private function legalFaces(): array
    {
        return [['Clubs', 6], ['Spades', 6], ['Hearts', 2], ['Diams', 3], ['Clubs', 4]];
    }

    /** Duplicate Clubs 6: a cheatin' hand. */
    private function cheatinFaces(): array
    {
        return [['Clubs', 6], ['Clubs', 6], ['Hearts', 6], ['Diams', 6], ['Hearts', 12]];
    }

    /**
     * @param list<int> $leaderPosse
     * @param list<int> $markPosse
     */
    private function setupShootoutPosses(FrameworkActionsGame $game, array $leaderPosse, array $markPosse): void
    {
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
        $game->globals->set(Game::SHOOTOUT_HAND_RANK_DELTAS, '{}');
        $game->globals->set(Game::SHOOTOUT_HAND_RANK_MODIFIED, '[]');
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode(array_values($leaderPosse)));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode(array_values($markPosse)));
    }

    private function lastHandRankNotify(FrameworkActionsGame $game): ?array
    {
        $found = null;
        foreach ($game->notify->messages as $row) {
            if (($row['name'] ?? '') === 'shootoutHandRankChanged' || ($row['type'] ?? '') === 'shootoutHandRankChanged') {
                $found = $row;
            }
        }

        return $found;
    }

    public function tests(): array
    {
        return [
            'metadata: Stud 1, Deputy, Spades 3, Cost 5, Upkeep 0' => function () {
                $game = $this->game();
                $tommy = $this->putTommy($game, 'Home-1');
                Assert::same('Law Dogs', (string) $tommy->Gang, 'gang');
                Assert::same('lawdogs', (string) $tommy->GangCode, 'gang code');
                Assert::same(5, (int) $tommy->Cost, 'printed cost');
                Assert::same(1, (int) $tommy->Bullets, 'bullets');
                Assert::same(1, (int) $tommy->Influence, 'influence');
                Assert::same(0, (int) $tommy->Upkeep, 'upkeep');
                Assert::same('Stud', (string) $tommy->Shooter, 'shooter');
                Assert::same(3, (int) $tommy->Rank, 'rank');
                Assert::same('Spades', (string) $tommy->Suit, 'suit');
                Assert::same('Spades3', (string) $tommy->Value, 'value token');
                Assert::true($tommy->hasKeyword('Deputy'), 'deputy');
            },

            'hand rank: legal own hand raises by 2 instead of 1' => function () {
                $game = $this->game();
                $tommy = $this->putTommy($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$tommy->Id], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $own = $game->evaluateGamblingHand(1);
                $opponent = $game->evaluateGamblingHand(2);
                Assert::true($own !== null && !$own->isCheatin(), 'Tommy player hand is legal');
                Assert::true($opponent !== null && $opponent->isCheatin(), 'opponent hand is cheatin');

                $game->stShootoutReveal();

                Assert::same(2, $game->getShootoutHandRankDelta(1), 'legal own hand: +2 instead');
                Assert::same(0, $game->getShootoutHandRankDelta(2), 'opponent delta');
                $notify = $this->lastHandRankNotify($game);
                Assert::true($notify !== null, 'hand rank notify');
                Assert::same(2, (int) ($notify['args']['delta'] ?? 0), 'logged raise is 2');
            },

            'hand rank: cheatin own hand still raises by 1' => function () {
                $game = $this->game();
                $tommy = $this->putTommy($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$tommy->Id], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->cheatinFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $own = $game->evaluateGamblingHand(1);
                $opponent = $game->evaluateGamblingHand(2);
                Assert::true($own !== null && $own->isCheatin(), 'Tommy player hand is cheatin');
                Assert::true($opponent !== null && $opponent->isCheatin(), 'opponent hand is cheatin');

                $game->stShootoutReveal();

                Assert::same(1, $game->getShootoutHandRankDelta(1), 'own cheatin still +1');
                $notify = $this->lastHandRankNotify($game);
                Assert::true($notify !== null, 'hand rank notify');
                Assert::same(1, (int) ($notify['args']['delta'] ?? 0), 'logged raise is 1');
            },

            'hand rank: no raise when opponent reveals a legal hand' => function () {
                $game = $this->game();
                $tommy = $this->putTommy($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$tommy->Id], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->legalFaces());

                $game->stShootoutReveal();

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'legal opponent: no raise');
            },

            'hand rank: no raise when Tommy is not in the shootout posse' => function () {
                $game = $this->game();
                $tommy = $this->putTommy($game, 'Home-1');
                $own = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$own->Id], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->stShootoutReveal();

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'Tommy not in posse: no raise');
                Assert::true($tommy->Id > 0, 'Tommy still in play');
            },

            'hand rank: cheatin own-side reveal does not raise own rank' => function () {
                $game = $this->game();
                $tommy = $this->putTommy($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$tommy->Id], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->cheatinFaces());
                $this->seedGamblingHand($game, 2, $this->legalFaces());

                $own = $game->evaluateGamblingHand(1);
                $opponent = $game->evaluateGamblingHand(2);
                Assert::true($own !== null && $own->isCheatin(), 'Tommy player hand is cheatin');
                Assert::true($opponent !== null && !$opponent->isCheatin(), 'opponent hand is legal');

                $game->stShootoutReveal();

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'own cheatin is not a bonus');
                Assert::same(0, $game->getShootoutHandRankDelta(2), 'legal opponent is not raised');
            },

            'hand rank: EventCheatinHand from Tommy player does not raise' => function () {
                $game = $this->game();
                $tommy = $this->putTommy($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$tommy->Id], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->cheatinFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->world->queueEvent(EventFactory::createCheatinHandEvent(1, 8));
                $game->world->runEvents(true);

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'Tommy player cheatin event ignored');
            },

            'hand rank: EventCheatinHand from the opponent raises Tommy player' => function () {
                $game = $this->game();
                $tommy = $this->putTommy($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$tommy->Id], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->world->queueEvent(EventFactory::createCheatinHandEvent(2, 8));
                $game->world->runEvents(true);

                Assert::same(2, $game->getShootoutHandRankDelta(1), 'opponent cheatin event raises Tommy');
                Assert::same(0, $game->getShootoutHandRankDelta(2), 'opponent rank unchanged');
            },

            'hand rank: mark-side Tommy own cheatin with legal leader does not raise' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $tommy = $this->putTommy($game, Game::LOCATION_TOWN_SQUARE, 2);
                $this->setupShootoutPosses($game, [$leader->Id], [$tommy->Id]);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->stShootoutReveal();

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'leader delta');
                Assert::same(0, $game->getShootoutHandRankDelta(2), 'mark own cheatin is not a bonus');
            },

            'hand rank: Tommy on the mark side raises the mark hand' => function () {
                $game = $this->game();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
                $tommy = $this->putTommy($game, Game::LOCATION_TOWN_SQUARE, 2);
                $this->setupShootoutPosses($game, [$leader->Id], [$tommy->Id]);
                $this->seedGamblingHand($game, 1, $this->cheatinFaces());
                $this->seedGamblingHand($game, 2, $this->legalFaces());

                $game->stShootoutReveal();

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'leader delta');
                Assert::same(2, $game->getShootoutHandRankDelta(2), 'mark Tommy legal: +2');
            },

            'hand rank: Lowball cheatin reveal does not raise a shootout rank' => function () {
                $game = $this->game();
                $this->putTommy($game, Game::LOCATION_TOWN_SQUARE);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->world->queueEvent(EventFactory::createCheatinHandEvent(2, 8));
                $game->world->runEvents(true);

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'no shootout: no raise');
            },

            'hand rank: reveal raise stays after Quickdraw when the opponent revealed cheatin' => function () {
                $game = $this->game();
                $tommy = $this->putTommy($game, Game::LOCATION_TOWN_SQUARE);
                $gun = $this->putQuickdraw($game, $tommy);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$tommy->Id], [$opp->Id]);
                $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->stShootoutReveal();
                Assert::same(2, $game->getShootoutHandRankDelta(1), 'reveal raise');

                $gun->getActions()[0]->resolveResolution($game);

                Assert::true($game->shootoutDrawHandsWereExchanged(), 'swap recorded');
                Assert::true($game->isDrawHandConsideredLegal(1), 'swapped hand considered legal');
                Assert::same(2, $game->getShootoutHandRankDelta(1), 'reveal bonus stays after swap');
                Assert::same(
                    $game->evaluateGamblingHand(1)->handRank + 2,
                    $game->evaluateGamblingHandWithMods(1)->handRank,
                    'compare still includes the reveal raise'
                );
            },

            'hand rank: cheatin-side Tommy stays unraised after opponent Quickdraw' => function () {
                $game = $this->game();
                $tommy = $this->putTommy($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $gun = $this->putQuickdraw($game, $opp, 2);
                $this->setupShootoutPosses($game, [$tommy->Id], [$opp->Id]);
                $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
                $this->seedGamblingHand($game, 1, $this->cheatinFaces());
                $this->seedGamblingHand($game, 2, $this->legalFaces());

                $game->stShootoutReveal();
                Assert::same(0, $game->getShootoutHandRankDelta(1), 'legal opponent: no raise');

                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $gun->getActions()[0]->resolveResolution($game);

                Assert::true($game->isDrawHandConsideredLegal(2), 'Quickdraw hand considered legal');
                Assert::false($game->evaluateGamblingHand(2)->isCheatin(), 'swapped-in hand considered legal');
                Assert::same(0, $game->getShootoutHandRankDelta(1), 'Tommy still unraised after swap');
                Assert::same(0, $game->getShootoutHandRankDelta(2), 'Quickdraw player unraised');
            },

            'hand rank: EventCheatinHand after Quickdraw does not grant Tommy a raise' => function () {
                $game = $this->game();
                $tommy = $this->putTommy($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $gun = $this->putQuickdraw($game, $opp, 2);
                $this->setupShootoutPosses($game, [$tommy->Id], [$opp->Id]);
                $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
                $this->seedGamblingHand($game, 1, $this->cheatinFaces());
                $this->seedGamblingHand($game, 2, $this->legalFaces());

                $game->stShootoutReveal();
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $gun->getActions()[0]->resolveResolution($game);

                $game->world->queueEvent(EventFactory::createCheatinHandEvent(2, 8));
                $game->world->runEvents(true);

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'post-swap cheatin event ignored');
            },
        ];
    }

    private function putQuickdraw(FrameworkActionsGame $game, Dude $host, int $playerId = 1)
    {
        $gun = $game->createCardInLocation('24165', 'Dude-' . $host->Id, $playerId, $playerId);
        $game->refreshDudeAttachmentBonuses($host);
        $game->world->addCardToWorld($gun);

        return $gun;
    }
}
