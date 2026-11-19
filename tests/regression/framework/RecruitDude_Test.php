<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;

/**
 * DT2e 4.1 Recruit a Dude — High Noon play from hand into home.
 */
class RecruitDude_Test extends TestCase
{
    public function name(): string
    {
        return 'Recruit a Dude (High Noon 4.1)';
    }

    private function highNoonGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
    }

    private function putDudeInHand(FrameworkActionsGame $game, int $playerId, string $code = '24070'): Dude
    {
        $dude = $game->createCardInLocation($code, $game->getPlayerHandName($playerId), $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');

        return $dude;
    }

    public function tests(): array
    {
        return [
            'actRecruitDude enters recruit state when an affordable Dude is in hand' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeInHand($game, 1);
                $game->players[1]['player_stash'] = (int) ($dude->Cost ?? 0);

                $game->actRecruitDude();

                Assert::same(['recruitDude'], $game->gamestate->transitions, 'to choose Dude');
            },

            'actRecruitDude rejects when no affordable Dude in hand' => function () {
                $game = $this->highNoonGame();
                $game->players[1]['player_stash'] = 99;
                Assert::throws(
                    fn() => $game->actRecruitDude(),
                    'no Dude',
                    'empty hand'
                );

                $dude = $this->putDudeInHand($game, 1);
                $game->players[1]['player_stash'] = 0;
                Assert::throws(
                    fn() => $game->actRecruitDude(),
                    'no Dude',
                    'broke'
                );
                unset($dude);
            },

            'actRecruitDude rejects Gadget-only hand' => function () {
                $game = $this->highNoonGame();
                // 24037 POST-A-TRON — Gadget Dude
                $dude = $this->putDudeInHand($game, 1, '24037');
                Assert::true($dude->hasKeyword('Gadget'), 'gadget');
                $game->players[1]['player_stash'] = 99;

                Assert::throws(
                    fn() => $game->actRecruitDude(),
                    'no Dude',
                    'gadget not recruitable'
                );
            },

            'actSelectRecruitDude places Dude at home unbooted and spends Ghost Rock' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeInHand($game, 1);
                $cost = (int) ($dude->Cost ?? 0);
                Assert::true($cost > 0, 'has cost');
                $game->players[1]['player_stash'] = $cost + 2;
                $handBefore = $game->getPlayerHandName(1);

                $game->actSelectRecruitDude($dude->Id);

                $placed = $game->getCardObjectFromDb($dude->Id);
                Assert::same($game->getPlayerHomeName(1), $placed->Location, 'at home');
                Assert::true($placed->Location !== $handBefore, 'left hand');
                Assert::same(1, $placed->OwnerId, 'owner');
                Assert::same(1, $placed->ControllerId, 'controller');
                Assert::false($placed->Booted, 'unbooted');
                Assert::same($cost + 2 - $cost, (int) $game->players[1]['player_stash'], 'paid');
                Assert::same(0, (int) $game->globals->get(Game::PASS_COUNT, 0), 'pass reset');
                Assert::same(['next'], $game->gamestate->transitions, 'next player');
                Assert::same(2, $game->activePlayerId, 'advanced to Bob');

                $notifs = $game->notifsOfType('recruitDude');
                Assert::count(1, $notifs, 'recruitDude');
                Assert::same('all', $notifs[0]['channel'] ?? 'all', 'public channel');
                Assert::same(1, (int) $notifs[0]['args']['player_id'], 'recruiter id');
                Assert::same(1, (int) $notifs[0]['args']['dude']['ownerId'], 'dude owner public');
                Assert::same($dude->Influence, (int) $notifs[0]['args']['influence'], 'influence');
                Assert::contains('recruits', $notifs[0]['message'], 'log visible');
                Assert::contains('home', $notifs[0]['message'], 'log says home');

                $stillInHand = false;
                foreach ($game->cards->getCardsInLocation($handBefore) as $row) {
                    if ((int) $row['id'] === $dude->Id) {
                        $stillInHand = true;
                        break;
                    }
                }
                Assert::false($stillInHand, 'removed from hand location');
            },

            'actSelectRecruitDude rejects unaffordable Dude' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeInHand($game, 1);
                $game->players[1]['player_stash'] = 0;

                Assert::throws(
                    fn() => $game->actSelectRecruitDude($dude->Id),
                    'Ghost Rock',
                    'broke on select'
                );
            },

            'actSelectRecruitDude rejects Gadget Dude' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeInHand($game, 1, '24037');
                $game->players[1]['player_stash'] = 99;

                Assert::throws(
                    fn() => $game->actSelectRecruitDude($dude->Id),
                    'invented',
                    'gadget on select'
                );
            },

            'actSelectRecruitDude rejects Unique Dude already in play' => function () {
                $game = $this->highNoonGame();
                $inPlay = $game->createCardInLocation(
                    '24070',
                    $game->getPlayerHomeName(1),
                    1,
                    1
                );
                Assert::true($inPlay instanceof Dude, 'seeded in play');
                $handCopy = $this->putDudeInHand($game, 1, '24070');
                Assert::same($inPlay->Title, $handCopy->Title, 'same title');
                $game->players[1]['player_stash'] = 99;

                Assert::throws(
                    fn() => $game->actSelectRecruitDude($handCopy->Id),
                    'already in play',
                    'unique'
                );
            },

            'actSelectRecruitDude rejects Dude not in hand' => function () {
                $game = $this->highNoonGame();
                $dude = $game->createCardInLocation(
                    '24070',
                    $game->getPlayerHomeName(2),
                    2,
                    2
                );
                Assert::true($dude instanceof Dude, 'seeded elsewhere');
                $game->players[1]['player_stash'] = 99;

                Assert::throws(
                    fn() => $game->actSelectRecruitDude($dude->Id),
                    'not in your hand',
                    'wrong location'
                );
            },

            'argHighNoon lists recruitable Dudes for the active stash' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeInHand($game, 1);
                $game->players[1]['player_stash'] = (int) ($dude->Cost ?? 0);

                $args = $game->argHighNoon();
                Assert::true(isset($args['_private'][1]['recruitableDudeIds']), 'ids');
                Assert::true(
                    in_array($dude->Id, $args['_private'][1]['recruitableDudeIds'], true),
                    'affordable listed'
                );
                Assert::true($args['canRecruitDude'] === true, 'canRecruitDude when affordable');

                $game->players[1]['player_stash'] = 0;
                $args = $game->argHighNoon();
                Assert::false(
                    in_array($dude->Id, $args['_private'][1]['recruitableDudeIds'], true),
                    'unaffordable hidden'
                );
                Assert::false($args['canRecruitDude'] === true, 'canRecruitDude false when broke');
            },

            'argHighNoon canRecruitDude false with no Dude in hand' => function () {
                $game = $this->highNoonGame();
                $game->players[1]['player_stash'] = 99;
                $args = $game->argHighNoon();
                Assert::same([], $args['_private'][1]['recruitableDudeIds'], 'empty');
                Assert::false($args['canRecruitDude'] === true, 'no Recruit Dude');
            },

            'argHighNoonRecruitDude matches argHighNoon' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeInHand($game, 1);
                $game->players[1]['player_stash'] = (int) ($dude->Cost ?? 0);

                $noon = $game->argHighNoon();
                $recruit = $game->argHighNoonRecruitDude();
                Assert::same($noon['canRecruitDude'], $recruit['canRecruitDude'], 'flag');
                Assert::same(
                    $noon['_private'][1]['recruitableDudeIds'],
                    $recruit['_private'][1]['recruitableDudeIds'],
                    'ids'
                );
            },
        ];
    }
}
