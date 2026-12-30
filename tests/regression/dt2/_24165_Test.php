<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\PokerHand;
use Bga\Games\doomtown\States\dt2\State_cheatinResolution24165;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24165;
use Bga\Games\doomtown\cards\dt2\actions\Action_24165;

/**
 * Quickdraw Handgun (_24165) — +1 Bonus Weapon; Cheatin' Resolution, Boot:
 * exchange draw hands with the cheatin' player and treat the new hand as legal.
 */
final class _24165_Test extends TestCase
{
    public function name(): string
    {
        return '_24165 Quickdraw Handgun';
    }

    public function tests(): array
    {
        return [
            'printed stats and +1 Bonus bullets' => fn () => $this->testPrintedStats(),
            'shootout availability gates' => fn () => $this->testShootoutGates(),
            'shootout exchange swaps hands and makes the new hand legal' => fn () => $this->testShootoutExchange(),
            'considered legal clears Studio force-cheatin flags' => fn () => $this->testConsideredLegalClearsForceCheatin(),
            'hand-rank modifiers stay with the player' => fn () => $this->testRankModsStay(),
            'exchanged cards return to their owners' => fn () => $this->testOwnerDiscard(),
            'gamblin exchange decides the Lowball winner' => fn () => $this->testGamblinExchange(),
            'back returns to the matching window' => fn () => $this->testBack(),
            'chosen copy is the one booted' => fn () => $this->testChosenCopy(),
            'zombie confirms or backs out' => fn () => $this->testZombie(),
            'Nightfall refresh clears Used' => fn () => $this->testNightfall(),
        ];
    }

    private function testPrintedStats(): void
    {
        $game = $this->shootoutGame();
        [$host, $gun] = $this->putHost($game, 1);

        Assert::same('Quickdraw Handgun', $gun->Title, 'title');
        Assert::same(2, $gun->Cost, 'cost');
        Assert::same(8, $gun->Rank, 'rank');
        Assert::same('Hearts', $gun->Suit, 'suit');
        Assert::same(1, $gun->Bullets, 'bullets');
        Assert::same('Bonus', $gun->Shooter, 'shooter');
        Assert::true($gun->hasKeyword('Weapon'), 'Weapon');
        Assert::same($host->Bullets + 1, $host->ModifiedBullets, 'host +1 bullets');
        $action = $this->actionOf($gun);
        Assert::true($action->isResolutionAction(), 'resolution');
        Assert::true($action->isCheatinResolutionAction(), 'cheatin resolution');
    }

    private function testShootoutGates(): void
    {
        $game = $this->shootoutGame();
        [, $gun] = $this->putHost($game, 1);
        $action = $this->actionOf($gun);
        $this->seedHand($game, 1, $this->legalFaces());
        $this->seedHand($game, 2, $this->cheatinFaces());

        Assert::true($action->isAvailableToPlayer(1, $game), 'available');
        Assert::false($action->isAvailableToPlayer(2, $game), 'opponent cannot use it');
        Assert::count(1, $game->getAvailableResolutionActionsForPlayer(1), 'listed on Resolution hub');
        Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'not a Noon action');

        $game->setForcedLegalHand(2, true);
        Assert::false($action->isAvailableToPlayer(1, $game), 'opponent not cheatin');
        $game->clearForcedLegalHands();

        $game->setForcedCheatinHand(1, true);
        Assert::false($action->isAvailableToPlayer(1, $game), 'own hand cheatin');
        Assert::throws(fn () => $action->resolveResolution($game), 'not available', 'resolve rejects cheatin own hand');
        $game->clearForcedCheatinHands();

        [, $bench] = $this->putHost($game, 1, false);
        Assert::false($this->actionOf($bench)->isAvailableToPlayer(1, $game), 'host outside posse');

        $inHand = $game->createCardInLocation('24165', 'Hand-1', 1, 1);
        Assert::false($this->actionOf($inHand)->isAvailableToPlayer(1, $game), 'copy in hand');

        $gun->Booted = true;
        $game->updateCardObjectInDb($gun);
        Assert::false($this->actionOf($game->getCardObjectFromDb($gun->Id))->isAvailableToPlayer(1, $game), 'booted');
        $gun->Booted = false;
        $game->updateCardObjectInDb($gun);

        $game->markCheatinResolutionUsedAgainst(2);
        Assert::false($this->actionOf($game->getCardObjectFromDb($gun->Id))->isAvailableToPlayer(1, $game), 'one per cheatin player');
    }

    private function testShootoutExchange(): void
    {
        $game = $this->shootoutGame();
        [$host, $gun] = $this->putHost($game, 1);
        $host->Booted = true;
        $game->updateCardObjectInDb($host);
        $mine = $this->seedHand($game, 1, $this->legalFaces());
        $theirs = $this->seedHand($game, 2, $this->cheatinFaces());

        $game->actShootoutResolutionChosen($this->actionOf($gun)->Id);
        Assert::same(['24165'], $game->gamestate->transitions, 'enters 24165');

        $state = new State_cheatinResolution24165($game);
        $args = $state->getArgs();
        Assert::same($gun->Id, $args['cardId'], 'args card');
        Assert::same($host->Id, $args['dudeId'], 'args host');
        Assert::same('shootout', $args['mode'], 'args mode');

        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $state->actConfirm24165();

        Assert::same($theirs, $this->handIds($game, 1), 'player takes cheatin hand');
        Assert::same($mine, $this->handIds($game, 2), 'opponent takes legal hand');
        $newHand = $game->evaluateGamblingHand(1);
        Assert::same(PokerHand::RANK_FOUR_OF_A_KIND, $newHand->handRank, 'new hand rank');
        Assert::false($newHand->isCheatin(), 'new hand considered legal');
        Assert::false($game->evaluateGamblingHand(2)->isCheatin(), 'opponent hand is legal');
        Assert::true($game->hasCheatinResolutionBeenUsedAgainst(2), 'cheatin resolution spent');

        $fresh = $game->getCardObjectFromDb($gun->Id);
        Assert::true($fresh->Booted, 'gun booted');
        Assert::true($this->actionOf($fresh)->Used, 'used');
        Assert::false($fresh->getActionsArray($game)[0]['available'], 'hover used');
        $used = array_filter($game->notifsOfType('actionUsed'), static fn(array $m): bool => ($m['args']['used'] ?? null) === true);
        Assert::count(1, $used, 'actionUsed notify');

        $notifs = $game->notifsOfType('drawHandsExchanged');
        Assert::count(1, $notifs, 'exchange notify');
        Assert::same($fresh->getInjectCode(), $notifs[0]['args']['card_inject_code'], 'inject code');
        Assert::count(2, $notifs[0]['args']['hands'], 'both hands');
        Assert::count(5, $notifs[0]['args']['hands'][0]['hand'], 'hand props');
        Assert::false($notifs[0]['args']['hands'][0]['cheatin'], 'notify legal');
        Assert::same(['next'], $game->gamestate->transitions, 'advances shootout resolution');
    }

    private function testConsideredLegalClearsForceCheatin(): void
    {
        $game = $this->shootoutGame();
        [, $gun] = $this->putHost($game, 1);
        $this->seedHand($game, 1, $this->legalFaces());
        $this->seedHand($game, 2, $this->legalFaces());
        $game->setForcedCheatinHand(2, true);
        Assert::true($this->actionOf($gun)->isAvailableToPlayer(1, $game), 'forced cheatin opens Quickdraw');

        $this->actionOf($gun)->resolveResolution($game);

        Assert::false($game->isForcedCheatinHand(1), 'receiver force-cheatin cleared');
        Assert::false($game->isForcedCheatinHand(2), 'cheatin player force-cheatin cleared');
        Assert::true($game->isDrawHandConsideredLegal(1), 'receiver considered legal');
        Assert::false($game->evaluateGamblingHand(1)->isCheatin(), 'new hand legal');
        Assert::false($game->evaluateGamblingHand(2)->isCheatin(), 'opponent new hand legal');

        $direct = $this->shootoutGame();
        $this->seedHand($direct, 1, $this->legalFaces());
        $this->seedHand($direct, 2, $this->cheatinFaces());
        $direct->setForcedCheatinHand(1, true);
        $direct->exchangeDrawHands(1, 2, 0, false, true);
        Assert::false($direct->isForcedCheatinHand(1), 'direct exchange clears receiver flag');
        Assert::false($direct->evaluateGamblingHand(1)->isCheatin(), 'direct new hand legal');
    }

    private function testRankModsStay(): void
    {
        $game = $this->shootoutGame();
        [, $gun] = $this->putHost($game, 1);
        $this->seedHand($game, 1, $this->legalFaces());
        $this->seedHand($game, 2, $this->cheatinFaces());
        $game->raiseShootoutHandRank(1, 1);

        $this->actionOf($gun)->resolveResolution($game);

        Assert::same(PokerHand::RANK_FOUR_OF_A_KIND + 1, $game->evaluateGamblingHandWithMods(1)->handRank, 'bonus applies to new hand');
        Assert::same(0, $game->getShootoutHandRankDelta(2), 'opponent gets no bonus');
    }

    private function testOwnerDiscard(): void
    {
        $game = $this->shootoutGame();
        [, $gun] = $this->putHost($game, 1);
        $mine = $this->seedHand($game, 1, $this->legalFaces());
        $faces = $this->cheatinFaces();
        array_pop($faces);
        $theirs = $this->seedHand($game, 2, $faces);
        $joker = $game->createCardInLocation('24259', $game->getPlayerGamblingHandName(2), 2, 2);

        $this->actionOf($gun)->resolveResolution($game);
        $game->notify->messages = [];
        $game->stShootoutCompare();

        Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_ROUND_WINNER_ID), 'exchanged hand wins');
        foreach ($mine as $id) {
            Assert::same('Discard-1', $game->getCardObjectFromDb($id)->Location, 'alice card back to alice');
        }
        foreach ($theirs as $id) {
            Assert::same('Discard-2', $game->getCardObjectFromDb($id)->Location, 'bob card back to bob');
        }
        Assert::same($game->getPlayerBootHillName(2), $game->getCardObjectFromDb($joker->Id)->Location, 'joker to owner Boot Hill');
        Assert::false($game->isDrawHandConsideredLegal(1), 'legal override cleared');
        $discards = $game->notifsOfType('gamblingHandsDiscarded')[0]['args']['discards'];
        Assert::count(5, $discards[1], 'alice discard props complete');
        Assert::count(4, $discards[2], 'bob discard props complete');
    }

    private function testGamblinExchange(): void
    {
        $game = $this->baseGame();
        $game->globals->set(Game::PHASE, Game::PHASE_GAMBLIN);
        $game->globals->set(Game::ANTE, 2);
        $game->players[1]['player_stash'] = 0;
        [, $gun] = $this->putHost($game, 1, false);
        $this->seedHand($game, 1, [
            ['Spades', 9], ['Hearts', 9], ['Clubs', 9], ['Diams', 9], ['Spades', 13],
        ]);
        $this->seedHand($game, 2, [
            ['Spades', 2], ['Spades', 2], ['Clubs', 5], ['Diams', 7], ['Hearts', 10],
        ]);

        $action = $this->actionOf($gun);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable before Lowball is revealed');

        $game->stGamblinResolution();
        $game->world->runEvents(true);
        Assert::count(1, $game->getAvailableGamblinCheatinResolutionActionsForPlayer(1), 'listed on Gamblin hub');

        $game->gamestate->transitions = [];
        $game->actGamblinCheatinResolutionChosen($action->Id);
        Assert::same(['24165'], $game->gamestate->transitions, 'enters 24165 from Gamblin');

        $state = new State_cheatinResolution24165($game);
        $args = $state->getArgs();
        Assert::same('gamblin', $args['mode'], 'gamblin mode');
        Assert::same(null, $args['shootout'], 'no shootout panel');

        $game->gamestate->transitions = [];
        $state->actConfirm24165();
        Assert::same(['next_gamblin'], $game->gamestate->transitions, 'advances Gamblin resolution');
        Assert::same('[]', (string) $game->globals->get(Game::GAMBLIN_CHEATIN_PLAYERS), 'no cheatin hands remain');
        Assert::true($game->isGamblinHandLegal(1) && $game->isGamblinHandLegal(2), 'both snapshots legal');
        Assert::true($game->notifsOfType('drawHandsExchanged')[0]['args']['lowball'], 'lowball notify');

        $game->stGamblinPhaseEnd();
        Assert::same(1, (int) $game->globals->get(Game::DEALER), 'exchanged low hand wins Lowball');
        Assert::same(2, (int) $game->players[1]['player_stash'], 'collects pot');
        Assert::same(5, $game->cards->countCardsInLocation('Discard-1'), 'alice owns her discards');
        Assert::same(5, $game->cards->countCardsInLocation('Discard-2'), 'bob owns his discards');
    }

    private function testBack(): void
    {
        $game = $this->shootoutGame();
        [, $gun] = $this->putHost($game, 1);
        $this->seedHand($game, 1, $this->legalFaces());
        $this->seedHand($game, 2, $this->cheatinFaces());
        $game->actShootoutResolutionChosen($this->actionOf($gun)->Id);
        $game->gamestate->transitions = [];
        (new State_cheatinResolution24165($game))->actBack();
        Assert::same(['back'], $game->gamestate->transitions, 'shootout back');
        Assert::false($game->getCardObjectFromDb($gun->Id)->Booted, 'back does not boot');

        $gamblin = $this->baseGame();
        $gamblin->globals->set(Game::GAMBLIN_LOWBALL_PENDING, 1);
        $gamblin->globals->set(Game::CHOSEN_ACTION, 'x');
        (new State_cheatinResolution24165($gamblin))->actBack();
        Assert::same(['back_gamblin'], $gamblin->gamestate->transitions, 'gamblin back');
        Assert::same('', (string) $gamblin->globals->get(Game::CHOSEN_ACTION), 'chosen cleared');
    }

    private function testChosenCopy(): void
    {
        $game = $this->shootoutGame();
        [, $first] = $this->putHost($game, 1);
        [, $second] = $this->putHost($game, 1);
        $this->seedHand($game, 1, $this->legalFaces());
        $this->seedHand($game, 2, $this->cheatinFaces());

        $game->actShootoutResolutionChosen($this->actionOf($second)->Id);
        (new State_cheatinResolution24165($game))->actConfirm24165();

        Assert::false($game->getCardObjectFromDb($first->Id)->Booted, 'first untouched');
        Assert::true($game->getCardObjectFromDb($second->Id)->Booted, 'second booted');
    }

    private function testZombie(): void
    {
        $game = $this->shootoutGame();
        [, $gun] = $this->putHost($game, 1);
        $this->seedHand($game, 1, $this->legalFaces());
        $this->seedHand($game, 2, $this->cheatinFaces());
        (new State_cheatinResolution24165($game))->zombie(1);
        Assert::true($game->getCardObjectFromDb($gun->Id)->Booted, 'zombie confirms');

        $empty = $this->shootoutGame();
        $state = new State_cheatinResolution24165($empty);
        Assert::same(0, $state->getArgs()['cardId'], 'empty args');
        Assert::throws(fn () => $state->actConfirm24165(), 'not available', 'no action');
        $state->zombie(1);
        Assert::same(['back'], $empty->gamestate->transitions, 'zombie backs out');
    }

    private function testNightfall(): void
    {
        $game = $this->shootoutGame();
        [, $gun] = $this->putHost($game, 1);
        $this->seedHand($game, 1, $this->legalFaces());
        $this->seedHand($game, 2, $this->cheatinFaces());
        $this->actionOf($gun)->resolveResolution($game);

        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $after = $game->getCardObjectFromDb($gun->Id);
        Assert::false($this->actionOf($after)->Used, 'Used cleared');
        Assert::true($after->getActionsArray($game)[0]['available'], 'hover available');
    }

    private function baseGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 2);
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 0);
        $game->globals->set(Game::SHOOTOUT_LOCATION, '');
        $game->clearShootoutCheatinResolutions();
        $game->clearShootoutHandRankMods();
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
    }

    private function shootoutGame(): FrameworkActionsGame
    {
        $game = $this->baseGame();
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        // WHY: empty-posse end is real; a shootout fixture needs both sides occupied.
        $leaderDude = $game->createCardInLocation('24070', $game->getPlayerBootHillName(1), 1, 1);
        $markDude = $game->createCardInLocation('24071', $game->getPlayerBootHillName(2), 2, 2);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$leaderDude->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$markDude->Id]));
        $game->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);

        return $game;
    }

    /**
     * @return array{0: Dude, 1: _24165}
     */
    private function putHost(FrameworkActionsGame $game, int $playerId, bool $inPosse = true): array
    {
        $dude = $game->createCardInLocation('24090', Game::LOCATION_TOWN_SQUARE, $playerId, $playerId);
        $gun = $game->createCardInLocation('24165', 'Dude-' . $dude->Id, $playerId, $playerId);
        Assert::instanceOf(_24165::class, $gun, 'gun');
        $game->refreshDudeAttachmentBonuses($dude);
        $dude = $game->getCardObjectFromDb($dude->Id);
        $game->world->addCardToWorld($dude);
        $game->world->addCardToWorld($gun);

        if ($inPosse) {
            $key = $playerId === 1 ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE;
            $posse = json_decode((string) $game->globals->get($key, '[]'), true) ?: [];
            $posse[] = $dude->Id;
            $game->globals->set($key, json_encode($posse));
        }

        return [$dude, $gun];
    }

    private function actionOf(_24165 $gun): Action_24165
    {
        $action = $gun->getActions()[0];
        Assert::instanceOf(Action_24165::class, $action, 'action');

        return $action;
    }

    /** @return list<array{0:string,1:int}> */
    private function legalFaces(): array
    {
        return [['Spades', 2], ['Hearts', 4], ['Clubs', 6], ['Diams', 8], ['Spades', 11]];
    }

    /** @return list<array{0:string,1:int}> */
    private function cheatinFaces(): array
    {
        return [['Clubs', 6], ['Clubs', 6], ['Hearts', 6], ['Diams', 6], ['Hearts', 12]];
    }

    /**
     * @param list<array{0:string,1:int}> $faces
     * @return list<int>
     */
    private function seedHand(FrameworkActionsGame $game, int $playerId, array $faces): array
    {
        $ids = [];
        foreach ($faces as [$suit, $rank]) {
            $card = $game->createCardInLocation('24216', $game->getPlayerGamblingHandName($playerId), $playerId, $playerId);
            $card->Suit = $suit;
            $card->Rank = $rank;
            $card->ModifiedValue = $rank;
            $game->updateCardObjectInDb($card);
            $ids[] = (int) $card->Id;
        }
        sort($ids);

        return $ids;
    }

    /** @return list<int> */
    private function handIds(FrameworkActionsGame $game, int $playerId): array
    {
        $ids = [];
        foreach ($game->cards->getCardsInLocation($game->getPlayerGamblingHandName($playerId)) as $row) {
            $ids[] = (int) $row['id'];
        }
        sort($ids);

        return $ids;
    }
}
