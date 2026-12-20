<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Joker;
use Bga\Games\doomtown\cards\dt2\_24086;
use Bga\Games\doomtown\cards\dt2\_24181;
use Bga\Games\doomtown\cards\dt2\actions\Action_24181;
use Bga\Games\doomtown\cards\dt2\reacts\React_24086;

/**
 * Soul Blast (_24181) Shootout Hex X — grit skill test, home/ace/fail-boot.
 */
class _24181_Test extends TestCase
{
    public function name(): string
    {
        return '_24181 Soul Blast';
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
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $game->globals->set(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $game->globals->set(Game::PULL_CARD_ID, 0);
        $game->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0);
        $game->globals->set(Game::SHOOTOUT_HEX_CAST_REACT_HEX_ID, 0);
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);
        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putHost(FrameworkActionsGame $game, int $playerId, string $location): _24086
    {
        $dude = $game->createCardInLocation('24086', $location, $playerId, $playerId);
        Assert::instanceOf(_24086::class, $dude, 'host');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putOpposing(FrameworkActionsGame $game, int $playerId, string $location): Dude
    {
        // Mahogany: Rank 5 + Kung Fu 1 = value 6, bullets 1, influence 1 → grit 8.
        $dude = $game->createCardInLocation('24095', $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'target');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function attachSoulBlast(FrameworkActionsGame $game, Dude $host): _24181
    {
        $loc = $game->getDudeAttachmentLocationName($host->Id);
        $spell = $game->createCardInLocation('24181', $loc, (int) $host->ControllerId, (int) $host->ControllerId);
        Assert::instanceOf(_24181::class, $spell, 'spell');
        $spell->Booted = false;
        $game->updateCardObjectInDb($spell);
        $game->world->addCardToWorld($spell);

        return $spell;
    }

    private function actionOf(_24181 $spell): Action_24181
    {
        foreach ($spell->getActions() as $action) {
            if ($action instanceof Action_24181) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24181 missing');
        throw new \RuntimeException('unreachable');
    }

    /**
     * Seed Deck-{id} so the last card (top) has the given Rank.
     */
    private function seedPull(
        FrameworkActionsGame $game,
        int $playerId,
        int $rank,
        string $code = '24095'
    ): void {
        $deck = $game->getPlayerDeckName($playerId);
        $card = $game->createCardInLocation($code, $deck, $playerId, $playerId);
        $card->Rank = $rank;
        $card->Suit = clienttranslate('Hearts');
        $game->updateCardObjectInDb($card);
    }

    private function setupShootout(
        FrameworkActionsGame $game,
        Dude $host,
        Dude $target
    ): void {
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$host->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$target->Id]));
        $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
    }

    /**
     * Dave (_24086) is the Soul Blast host — decline his post-cast React so
     * Hex-cast assertions can check advanceShootoutPlaysAfterPlay.
     */
    private function declineDaveReactIfOffered(FrameworkActionsGame $game): void
    {
        $dudeId = (int) $game->globals->get(Game::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0);
        if ($dudeId <= 0) {
            return;
        }
        Assert::same(['24086'], $game->gamestate->transitions, 'dave react offered');
        $game->gamestate->transitions = [];
        $dave = $game->getCardObjectFromDb($dudeId);
        Assert::instanceOf(_24086::class, $dave, 'dave');
        $react = null;
        foreach ($dave->getReacts() as $r) {
            if ($r instanceof React_24086) {
                $react = $r;
                break;
            }
        }
        Assert::true($react !== null, 'React_24086');
        $react->resolveDecline($game);
    }

    public function tests(): array
    {
        return [
            'getGrit sums clamped ModifiedValue + bullets + influence' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                // Dave: Rank 7, bullets 1, influence 2 → grit 10
                Assert::same(10, $host->getGrit(), 'dave grit');
                Assert::same((int) $host->ModifiedValue, 7, 'ModifiedValue = Rank');
                $host->ModifiedValue = 9;
                Assert::same(12, $host->getGrit(), 'grit follows ModifiedValue');
            },

            'resolveSkillTest margin and success' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $ok = $game->resolveSkillTest($host, 'Huckster', 5, 4);
                Assert::same(5, $ok['total'], '4+1');
                Assert::true($ok['success'], 'meet');
                Assert::same(0, $ok['margin'], 'exact');

                $big = $game->resolveSkillTest($host, 'Huckster', 5, 10);
                Assert::true($big['success'], 'success');
                Assert::same(6, $big['margin'], 'by 6');

                $fail = $game->resolveSkillTest($host, 'Huckster', 10, 2);
                Assert::false($fail['success'], 'fail');
            },

            'Available when Hex on Huckster in posse with opposing targets' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);

                Assert::true(
                    $this->actionOf($spell)->isAvailableToPlayer(1, $game),
                    'available'
                );
            },

            'Unavailable when Hex booted' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);
                $spell->Booted = true;
                $game->updateCardObjectInDb($spell);

                Assert::false(
                    $this->actionOf($spell)->isAvailableToPlayer(1, $game),
                    'booted hex'
                );
            },

            'Unavailable when host not in posse' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([]));
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$target->Id]));

                Assert::false(
                    $this->actionOf($spell)->isAvailableToPlayer(1, $game),
                    'not in posse'
                );
            },

            'Scanner finds attached spell Actions' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);

                $found = $game->getAvailableShootoutActionsForPlayer(1);
                Assert::same(1, count($found), 'one shootout action');
                Assert::instanceOf(Action_24181::class, $found[0]['action'], 'type');
                Assert::same($spell->Id, $found[0]['card']->Id, 'spell card');
            },

            'Noon scanner skips Shootout Actions' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);

                Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'no noon');
            },

            'SHOOTOUT_24181 state ids are unique' => function () {
                Assert::same(4024181, States::SHOOTOUT_24181, 'select id');
                Assert::same(5024181, States::SHOOTOUT_24181_JOKER, 'joker id');
                Assert::true(
                    States::SHOOTOUT_24181 !== States::SHOOTOUT_PLAYS,
                    'not hub'
                );
                Assert::true(
                    States::SHOOTOUT_24181 !== States::SHOOTOUT_RESOLUTION_24085,
                    'not baker'
                );
            },

            'actShootoutPlayChosen enters shootout24181' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);
                $action = $this->actionOf($spell);

                $game->actShootoutPlayChosen($action->Id);

                Assert::same(['24181'], $game->gamestate->transitions, 'transition');
                Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
            },

            'argShootoutPlays lists Soul Blast Action' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);

                $args = $game->argShootoutPlays();
                Assert::same(1, count($args['actions'] ?? []), 'one action');
                Assert::same($spell->Id, (int) $args['actions'][0]['sourceId'], 'source');
                // Title == Action Name → no "Soul Blast: Soul Blast" hub label.
                Assert::same('Soul Blast', (string) ($args['actions'][0]['name'] ?? ''), 'label');
                Assert::same('Soul Blast', (string) ($args['actions'][0]['shortName'] ?? ''), 'short');
            },

            'Success sends target home booted' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);
                // grit 8; need total 8–13 for home (not ace). Pull 7 + Huckster 1 = 8.
                $this->seedPull($game, 1, 7);
                // Keep a second opposing dude so the shootout does not end.
                $spare = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(
                    Game::SHOOTOUT_MARK_POSSE,
                    json_encode([$target->Id, $spare->Id])
                );

                $this->actionOf($spell)->resolveConfirmTarget($game, $target->Id);
                $this->declineDaveReactIfOffered($game);

                $castNotifs = $game->notifsOfType('cast24181');
                Assert::same(1, count($castNotifs), 'cast24181 notif');
                Assert::same($spell->Id, (int) ($castNotifs[0]['args']['spell_id'] ?? 0), 'spell id');
                Assert::same($target->Id, (int) ($castNotifs[0]['args']['dude_id'] ?? 0), 'target id');

                $spell = $game->getCardObjectFromDb($spell->Id);
                Assert::true($spell->Booted, 'hex booted');
                Assert::true($this->actionOf($spell)->Used, 'used');

                $target = $game->getCardObjectFromDb($target->Id);
                Assert::true($target->Booted, 'target booted');
                Assert::same($game->getPlayerHomeName(2), $target->Location, 'home');
                Assert::false(
                    in_array($target->Id, $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), true),
                    'left posse'
                );
                Assert::same(['next'], $game->gamestate->transitions, 'advance plays');
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_PASS_COUNT, -1), 'pass reset');
            },

            'Success by 6 or more aces target' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);
                // grit 8; pull 13 + 1 = 14 → margin 6 → ace
                $this->seedPull($game, 1, 13);
                $spare = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(
                    Game::SHOOTOUT_MARK_POSSE,
                    json_encode([$target->Id, $spare->Id])
                );

                $this->actionOf($spell)->resolveConfirmTarget($game, $target->Id);
                $this->declineDaveReactIfOffered($game);

                $target = $game->getCardObjectFromDb($target->Id);
                Assert::same($game->getPlayerBootHillName(2), $target->Location, 'aced');
                Assert::false(
                    in_array($target->Id, $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), true),
                    'left posse'
                );
                Assert::same(['next'], $game->gamestate->transitions, 'continue');
            },

            'Failure boots the Huckster' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);
                // grit 8; pull 1 + 1 = 2 → fail
                $this->seedPull($game, 1, 1);

                $this->actionOf($spell)->resolveConfirmTarget($game, $target->Id);
                $this->declineDaveReactIfOffered($game);

                $spell = $game->getCardObjectFromDb($spell->Id);
                Assert::true($spell->Booted, 'hex booted');
                Assert::true($this->actionOf($spell)->Used, 'used');

                $host = $game->getCardObjectFromDb($host->Id);
                Assert::true($host->Booted, 'huckster booted');
                $target = $game->getCardObjectFromDb($target->Id);
                Assert::same(Game::LOCATION_TOWN_SQUARE, $target->Location, 'target stays');
                Assert::same(['next'], $game->gamestate->transitions, 'advance');
            },

            'Emptying opposing posse ends the shootout' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);
                $this->seedPull($game, 1, 7);

                $this->actionOf($spell)->resolveConfirmTarget($game, $target->Id);

                Assert::same(['end'], $game->gamestate->transitions, 'end shootout');
            },

            'Joker pull enters joker state' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);
                $deck = $game->getPlayerDeckName(1);
                $joker = $game->createCardInLocation('24258', $deck, 1, 1);
                Assert::instanceOf(Joker::class, $joker, 'joker');

                $this->actionOf($spell)->resolveConfirmTarget($game, $target->Id);

                Assert::same(['joker'], $game->gamestate->transitions, 'joker step');
                Assert::same($joker->Id, (int) $game->globals->get(Game::PULL_CARD_ID, 0), 'pull staged');
                $spell = $game->getCardObjectFromDb($spell->Id);
                Assert::true($spell->Booted, 'hex already booted');

                // Pre-pull skill test + needed pull value must appear right before cardPulled.
                $prePullIdx = null;
                $cardPulledIdx = null;
                foreach ($game->notify->messages as $idx => $m) {
                    if (($m['type'] ?? '') === 'message' && isset($m['args']['needed_pull'])) {
                        $prePullIdx = $idx;
                        // Mahogany grit 8 - Dave Huckster 1 = needs pull 7+
                        Assert::same(7, $m['args']['needed_pull'], 'needed pull logged before pull');
                    }
                    if (($m['type'] ?? '') === 'cardPulled') {
                        $cardPulledIdx = $idx;
                    }
                }
                Assert::true($prePullIdx !== null, 'pre-pull skill log emitted');
                Assert::true($cardPulledIdx !== null, 'cardPulled emitted');
                Assert::same($cardPulledIdx - 1, $prePullIdx, 'pre-pull log appears immediately before cardPulled');
            },

            'Joker value resolves ace path and aces the joker' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $target = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $this->setupShootout($game, $host, $target);
                $spare = $this->putOpposing($game, 2, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(
                    Game::SHOOTOUT_MARK_POSSE,
                    json_encode([$target->Id, $spare->Id])
                );

                $deck = $game->getPlayerDeckName(1);
                $joker = $game->createCardInLocation('24258', $deck, 1, 1);
                $this->actionOf($spell)->resolveConfirmTarget($game, $target->Id);
                $game->gamestate->transitions = [];

                // Value 13 + Huckster 1 = 14 vs grit 8 → margin 6 → ace
                $this->actionOf($spell)->resolveJokerValue($game, 13);
                $this->declineDaveReactIfOffered($game);

                $joker = $game->getCardObjectFromDb($joker->Id);
                Assert::same($game->getPlayerBootHillName(1), $joker->Location, 'joker aced');
                $target = $game->getCardObjectFromDb($target->Id);
                Assert::same($game->getPlayerBootHillName(2), $target->Location, 'target aced');
                Assert::same(['next'], $game->gamestate->transitions, 'continue');
            },

            'getPropertyArray exposes actions for hover' => function () {
                $game = $this->game();
                $host = $this->putHost($game, 1, Game::LOCATION_TOWN_SQUARE);
                $spell = $this->attachSoulBlast($game, $host);
                $props = $spell->getPropertyArray($game);
                Assert::true(isset($props['actions']), 'actions key');
                Assert::same(1, (int) ($props['numberofActions'] ?? 0), 'count');
            },
        ];
    }
}
