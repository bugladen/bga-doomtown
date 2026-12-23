<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24154;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;

class _24154_Test extends TestCase
{
    public function name(): string
    {
        return 'DT2 _24154 Tusk';
    }

    public function tests(): array
    {
        return [
            'metadata & printed combat stats' => fn() => $this->testMetadataAndPrintedStats(),
            'entering play via attachGoodsToDude draws a card with private & public logs' => fn() => $this->testEnteringPlayDrawsCard(),
            'buying Tusk via actAttachBuyGoods logs attachGoods before private & public draw logs' => fn() => $this->testBuyGoodsLogsDrawAfterEquip(),
            'entering play with empty deck and discard does not throw' => fn() => $this->testEnteringPlayEmptyDeckNoThrow(),
            'out-of-play copy does not trigger on EventCardEnteredPlay' => fn() => $this->testOutOfPlayCopyDoesNotTrigger(),
            'opposing card effects see +5 value while own effects and ModifiedValue do not' => fn() => $this->testOpposingEffectValueBonus(),
            'bonus +1 bullet preserves Draw/Stud type' => fn() => $this->testBonusBulletPreservesType(),
        ];
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Player1', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Player2', 'player_color' => '0000aa'],
        ]);
        $game->activePlayerId = 1;
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);

        return $game;
    }

    private function testMetadataAndPrintedStats(): void
    {
        $game = $this->makeGame();
        $tusk = new _24154();

        Assert::same('24154', $tusk->Code, 'Code');
        Assert::same('Tusk', $tusk->Title, 'Title');
        Assert::same(1, $tusk->Cost, 'Cost');
        Assert::same('Hearts', $tusk->Suit, 'Suit');
        Assert::same(4, $tusk->Rank, 'Rank');
        Assert::same('Hearts4', $tusk->Value, 'Value');
        Assert::same(1, $tusk->Bullets, 'Bullets');
        Assert::same(null, $tusk->Influence, 'Influence');
        Assert::same(null, $tusk->Control, 'Control');
        Assert::same('Bonus', $tusk->Shooter, 'Shooter');
        Assert::true($tusk->hasKeyword('Weapon'), 'Weapon keyword');
        Assert::true($tusk->canBeTraded(), 'Can be traded');
        Assert::same(0, $tusk->getHostValueBonus(), 'Unconditional host value bonus is 0');
        Assert::same(5, $tusk->getHostValueBonusForOpposingEffects(), 'Opposing-effect value bonus is +5');

        $props = $tusk->getPropertyArray($game);
        Assert::same(1, $props['bullets'], 'Property array bullets');
        Assert::same('Bonus', $props['shooter'], 'Property array shooter');
    }

    private function testEnteringPlayDrawsCard(): void
    {
        $game = $this->makeGame();
        /** @var Dude $host */
        $host = $game->createCardInLocation('24078', 'TownSquare', 1, 1);
        /** @var _24154 $tusk */
        $tusk = $game->createCardInLocation('24154', 'Hand-1', 1, 1);
        $deckCard = $game->createCardInLocation('24156', 'Deck-1', 1, 1);

        $game->notify->messages = [];
        $game->attachGoodsToDude($tusk, $host, 1);

        Assert::same(0, (int) $game->cards->countCardsInLocation('Deck-1'), 'Deck card was drawn');
        Assert::same(1, (int) $game->cards->countCardsInLocation('Hand-1'), 'Drawn card moved to Hand-1');
        $drawnInDb = $game->getCardObjectFromDb($deckCard->Id);
        Assert::same('Hand-1', $drawnInDb->Location, 'Drawn card is in Hand-1');

        $drawNotif = null;
        $logNotif = null;
        foreach ($game->notify->messages as $msg) {
            if (($msg['type'] ?? '') === 'drawCard' && ($msg['channel'] ?? '') === 'player:1') {
                $drawNotif = $msg;
            }
            if (($msg['type'] ?? '') === 'message' && str_contains((string) ($msg['message'] ?? ''), 'drew a card')) {
                $logNotif = $msg;
            }
        }
        Assert::true($drawNotif !== null, 'Private drawCard notify sent to controller');
        Assert::same($deckCard->Id, (int) ($drawNotif['args']['card']['id'] ?? 0), 'drawCard carries drawn card id');
        Assert::true(str_contains((string) ($drawNotif['message'] ?? ''), 'Private: You drew'), 'Private drawCard message details drawn card');
        Assert::same($deckCard->getInjectCode(), $drawNotif['args']['card_inject_code'] ?? '', 'Private log uses drawn card inject code');
        Assert::same($tusk->getInjectCode(), $drawNotif['args']['source_inject_code'] ?? '', 'Private log uses Tusk source inject code');
        Assert::true($logNotif !== null, 'Public log message sent for Tusk draw');
        Assert::same($tusk->getInjectCode(), $logNotif['args']['card_inject_code'] ?? '', 'Public log uses card_inject_code');
    }

    private function testBuyGoodsLogsDrawAfterEquip(): void
    {
        $game = $this->makeGame();
        $game->currentPlayerId = 1;
        $game->players[1]['player_stash'] = 5;
        /** @var Dude $host */
        $host = $game->createCardInLocation('24078', 'Home-1', 1, 1);
        /** @var _24154 $tusk */
        $tusk = $game->createCardInLocation('24154', 'Hand-1', 1, 1);
        $deckCard = $game->createCardInLocation('24156', 'Deck-1', 1, 1);
        $game->globals->set(Game::BUY_GOODS_CARD_ID, $tusk->Id);

        $game->notify->messages = [];
        $game->actAttachBuyGoods($host->Id);

        $attachIdx = -1;
        $privateDrawIdx = -1;
        $publicDrawIdx = -1;
        foreach ($game->notify->messages as $idx => $msg) {
            if (($msg['type'] ?? '') === 'attachGoods' && $attachIdx < 0) {
                $attachIdx = $idx;
            }
            if (($msg['type'] ?? '') === 'drawCard' && ($msg['channel'] ?? '') === 'player:1' && $privateDrawIdx < 0) {
                $privateDrawIdx = $idx;
            }
            if (($msg['type'] ?? '') === 'message' && str_contains((string) ($msg['message'] ?? ''), 'drew a card') && $publicDrawIdx < 0) {
                $publicDrawIdx = $idx;
            }
        }

        Assert::true($attachIdx >= 0, 'attachGoods notify emitted');
        Assert::true($privateDrawIdx > $attachIdx, 'Private drawCard log appears after attachGoods equip log');
        Assert::true($publicDrawIdx > $attachIdx, 'Public draw log appears after attachGoods equip log');
        Assert::same($deckCard->getInjectCode(), $game->notify->messages[$privateDrawIdx]['args']['card_inject_code'] ?? '', 'Private log identifies drawn card');
    }

    private function testEnteringPlayEmptyDeckNoThrow(): void
    {
        $game = $this->makeGame();
        /** @var Dude $host */
        $host = $game->createCardInLocation('24078', 'TownSquare', 1, 1);
        /** @var _24154 $tusk */
        $tusk = $game->createCardInLocation('24154', 'Hand-1', 1, 1);

        $game->attachGoodsToDude($tusk, $host, 1);

        Assert::same('Dude-' . $host->Id, $tusk->Location, 'Tusk still attaches cleanly with empty deck/discard');
        Assert::same(0, (int) $game->cards->countCardsInLocation('Hand-1'), 'No card drawn when deck and discard are empty');
    }

    private function testOutOfPlayCopyDoesNotTrigger(): void
    {
        $game = $this->makeGame();
        /** @var _24154 $tuskInHand */
        $tuskInHand = $game->createCardInLocation('24154', 'Hand-1', 1, 1);
        $game->createCardInLocation('24156', 'Deck-1', 1, 1);

        $game->world->buildWorld();
        $game->world->addCardToWorld($tuskInHand);
        $game->world->queueEvent(EventFactory::createCardEnteredPlayEvent(1, $tuskInHand->Id, 'Hand-1', 'test'));
        $game->world->runEvents(true);

        Assert::same(1, (int) $game->cards->countCardsInLocation('Deck-1'), 'Out-of-play Tusk does not draw a card');
    }

    private function testOpposingEffectValueBonus(): void
    {
        $game = $this->makeGame();
        /** @var Dude $host */
        $host = $game->createCardInLocation('24078', 'TownSquare', 1, 1);
        $baseValue = $host->getInPlayValue($game);

        /** @var _24154 $tusk */
        $tusk = $game->createCardInLocation('24154', 'Hand-1', 1, 1);
        $game->attachGoodsToDude($tusk, $host, 1);

        /** @var Dude $reloaded */
        $reloaded = $game->getCardObjectFromDb($host->Id);
        Assert::same($baseValue, $reloaded->ModifiedValue, 'ModifiedValue is unchanged by Tusk');
        Assert::same($baseValue, $reloaded->getValueForCardEffect($game, 1), 'Own card effects see base value');
        Assert::same($baseValue + 5, $reloaded->getValueForCardEffect($game, 2), 'Opposing card effects see +5 value');

        // Grit for opposing card effects (e.g. Soul Blast _24181) includes Tusk's +5 value (clamped 1-13).
        $expectedOwnGrit = min(13, max(1, $baseValue)) + max(0, $reloaded->ModifiedBullets) + max(0, $reloaded->ModifiedInfluence);
        $expectedOpposingGrit = min(13, max(1, $baseValue + 5)) + max(0, $reloaded->ModifiedBullets) + max(0, $reloaded->ModifiedInfluence);
        Assert::same($expectedOwnGrit, $reloaded->getGrit($game), 'Default getGrit excludes opposing-only bonus');
        Assert::same($expectedOwnGrit, $reloaded->getGrit($game, 1), 'Own-effect getGrit excludes opposing-only bonus');
        Assert::same($expectedOpposingGrit, $reloaded->getGrit($game, 2), 'Opposing-effect getGrit includes Tusk +5 value (clamped 1-13)');

        // Detach Tusk -> opposing effects return to base value.
        $game->moveCard($tusk->Id, 'Discard-1', 0, $tusk);
        $game->refreshDudeAttachmentBonuses($reloaded, $tusk->Id);
        Assert::same($baseValue, $reloaded->getValueForCardEffect($game, 2), 'After detach, opposing effects see base value');
    }

    private function testBonusBulletPreservesType(): void
    {
        $game = $this->makeGame();
        /** @var Dude $drawDude */
        $drawDude = $game->createCardInLocation('24078', 'TownSquare', 1, 1);
        $baseBullets = (int) $drawDude->Bullets;
        $baseShooter = $drawDude->Shooter;

        /** @var _24154 $tusk */
        $tusk = $game->createCardInLocation('24154', 'Hand-1', 1, 1);
        $game->attachGoodsToDude($tusk, $drawDude, 1);

        /** @var Dude $reloaded */
        $reloaded = $game->getCardObjectFromDb($drawDude->Id);
        Assert::same($baseBullets + 1, $reloaded->ModifiedBullets, 'Tusk adds +1 bullet');
        Assert::same($baseShooter, $reloaded->getPropertyArray($game)['shooter'], 'Bonus bullet preserves host bullet type');
    }
}
