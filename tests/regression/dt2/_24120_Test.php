<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Spell;
use Bga\Games\doomtown\cards\dt2\_24120;

/**
 * Mount Moriah Cemetery (_24120):
 * Spells played at this location have their cost reduced by 1 (minimum zero).
 */
class _24120_Test extends TestCase
{
    public function name(): string
    {
        return '_24120 Mount Moriah Cemetery';
    }

    public function tests(): array
    {
        return [
            'printed stats & keywords' => fn() => $this->testPrintedStatsAndKeywords(),
            'spell cost drops by 1 at this seat only' => fn() => $this->testSpellCostDropsByOneAtThisSeatOnly(),
            'cost 0 spell stays 0' => fn() => $this->testCostZeroSpellStaysZero(),
            'booted cemetery still discounts; hand copy is silent' => fn() => $this->testBootedStillDiscountsAndHandCopyIsSilent(),
            'learn at cemetery pays reduced cost' => fn() => $this->testLearnAtCemeteryPaysReducedCost(),
            'learn at home pays printed cost' => fn() => $this->testLearnAtHomePaysPrintedCost(),
            'stash below printed still learns when caster is at cemetery' => fn() => $this->testStashBelowPrintedStillLearnsAtCemetery(),
            'select-dude lists only affordable casters' => fn() => $this->testSelectDudeListsOnlyAffordableCasters(),
            'hand overlay follows caster at cemetery, move, and boot' => fn() => $this->testHandOverlayFollowsCasterAtCemeteryMoveAndBoot(),
            'control flip moves the discount with the location controller' => fn() => $this->testControlFlipMovesDiscountWithController(),
            'two cemeteries from distinct owners discount only their own seats' => fn() => $this->testTwoCemeteriesDiscountOnlyTheirOwnSeats(),
            'Private keyword feeds isPrivateLocation' => fn() => $this->testPrivateKeywordFeedsIsPrivateLocation(),
        ];
    }

    private function game(array $players = []): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers($players !== [] ? $players : [
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->globals->set(Game::LEARN_SPELL_CARD_ID, 0);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 10;
        $game->players[2]['player_stash'] = 10;

        return $game;
    }

    private function putCemetery(
        FrameworkActionsGame $game,
        int $ownerId,
        ?int $controllerId = null,
        bool $booted = false
    ): _24120 {
        $location = $game->getPlayerStreetLeftName($ownerId);
        $deed = $game->createCardInLocation('24120', $location, $ownerId, $ownerId);
        Assert::instanceOf(_24120::class, $deed, 'cemetery');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);
        $deed = $game->getCardObjectFromDb($deed->Id);
        Assert::instanceOf(_24120::class, $deed, 'cemetery after place');
        if ($controllerId !== null && $controllerId !== $ownerId) {
            $deed->ControllerId = $controllerId;
        }
        $deed->Booted = $booted;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        string $code
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putSpellInHand(FrameworkActionsGame $game, int $playerId, string $code): Spell
    {
        $spell = $game->createCardInLocation($code, $game->getPlayerHandName($playerId), $playerId, $playerId);
        Assert::true($spell instanceof Spell, 'spell');

        return $spell;
    }

    /** @return array<int, mixed>|null */
    private function lastHandCosts(FrameworkActionsGame $game, int $playerId): ?array
    {
        $found = null;
        foreach ($game->notifsOfType('handCostsChanged') as $m) {
            if (($m['channel'] ?? '') === 'player:' . $playerId) {
                $found = [];
                foreach ($m['args']['costs'] as $entry) {
                    $found[(int) $entry['id']] = $entry['effectiveCost'];
                }
            }
        }

        return $found;
    }

    public function testPrintedStatsAndKeywords(): void
    {
        $card = new _24120();
        Assert::same('24120', $card->Code, 'code');
        Assert::same('Mount Moriah Cemetery', $card->Title, 'title');
        Assert::same(2, $card->Cost, 'cost');
        Assert::same(1, $card->Control, 'control');
        Assert::same(1, $card->Production, 'production');
        Assert::same(6, $card->Rank, 'rank');
        Assert::same('Diams6', $card->Value, 'value');
        Assert::true($card->hasKeyword('Private'), 'private');
        Assert::true($card->hasKeyword('Holy Ground'), 'holy ground');
        Assert::true(str_contains($card->Text, 'cost reduced by 1'), 'printed text');
        Assert::same(2, $card->Quantity, 'quantity');
    }

    public function testSpellCostDropsByOneAtThisSeatOnly(): void
    {
        $game = $this->game();
        $cemetery = $this->putCemetery($game, 1);
        $seat = $game->getDeedLocationName($cemetery->Id);
        $spell = $this->putSpellInHand($game, 1, '24205');
        Assert::same(2, (int) $spell->Cost, 'printed spirit cost');

        Assert::same(1, $spell->getEffectiveCostAtLocation($game, 1, $seat), 'cemetery seat −1');
        Assert::same(
            2,
            $spell->getEffectiveCostAtLocation($game, 1, $game->getPlayerHomeName(1)),
            'home stays printed'
        );
        Assert::same(
            2,
            $spell->getEffectiveCostAtLocation($game, 1, Game::LOCATION_TOWN_SQUARE),
            'town square stays printed'
        );

        $this->putDude($game, 1, $game->getPlayerHomeName(1), '24053');
        Assert::same(2, $spell->getEffectiveCost($game, 1), 'cheapest is home when no caster at cemetery');

        $this->putDude($game, 1, $seat, '24053');
        Assert::same(1, $spell->getEffectiveCost($game, 1), 'cheapest drops when shaman stands at cemetery');
    }

    public function testCostZeroSpellStaysZero(): void
    {
        $game = $this->game();
        $cemetery = $this->putCemetery($game, 1);
        $seat = $game->getDeedLocationName($cemetery->Id);
        $spell = $this->putSpellInHand($game, 1, '24183');
        Assert::same(0, (int) $spell->Cost, 'printed 0');
        Assert::same(0, $spell->getEffectiveCostAtLocation($game, 1, $seat), 'minimum zero');
    }

    public function testBootedStillDiscountsAndHandCopyIsSilent(): void
    {
        $game = $this->game();
        $cemetery = $this->putCemetery($game, 1, null, true);
        $seat = $game->getDeedLocationName($cemetery->Id);
        $spell = $this->putSpellInHand($game, 1, '24205');
        Assert::same(1, $spell->getEffectiveCostAtLocation($game, 1, $seat), 'booted still −1');

        $game2 = $this->game();
        $handCemetery = $game2->createCardInLocation('24120', $game2->getPlayerHandName(1), 1, 1);
        Assert::instanceOf(_24120::class, $handCemetery, 'hand cemetery');
        $spell2 = $this->putSpellInHand($game2, 1, '24205');
        $this->putDude($game2, 1, $game2->getPlayerHomeName(1), '24053');
        Assert::same(0, $handCemetery->getSpellCostReductionAtThisLocation($game2), 'hand silent');
        Assert::same(2, $spell2->getEffectiveCost($game2, 1), 'hand cemetery does not discount');
    }

    public function testLearnAtCemeteryPaysReducedCost(): void
    {
        $game = $this->game();
        $cemetery = $this->putCemetery($game, 1);
        $seat = $game->getDeedLocationName($cemetery->Id);
        $shaman = $this->putDude($game, 1, $seat, '24053');
        $spell = $this->putSpellInHand($game, 1, '24205');
        $game->players[1]['player_stash'] = 2;
        $game->globals->set(Game::LEARN_SPELL_CARD_ID, $spell->Id);

        $game->actAttachLearnSpell($shaman->Id);

        Assert::same(1, (int) $game->players[1]['player_stash'], 'paid 1 not 2');
        $placed = $game->getCardObjectFromDb($spell->Id);
        Assert::same($game->getDudeAttachmentLocationName($shaman->Id), $placed->Location, 'attached');
        $attach = array_values(array_filter(
            $game->notify->messages,
            static fn($m) => ($m['type'] ?? '') === 'attachSpell'
        ));
        Assert::true($attach !== [], 'attach notify');
        Assert::same(1, (int) ($attach[0]['args']['cost'] ?? -1), 'log pays reduced cost');
    }

    public function testLearnAtHomePaysPrintedCost(): void
    {
        $game = $this->game();
        $this->putCemetery($game, 1);
        $shaman = $this->putDude($game, 1, $game->getPlayerHomeName(1), '24053');
        $spell = $this->putSpellInHand($game, 1, '24205');
        $game->players[1]['player_stash'] = 2;
        $game->globals->set(Game::LEARN_SPELL_CARD_ID, $spell->Id);

        $game->actAttachLearnSpell($shaman->Id);

        Assert::same(0, (int) $game->players[1]['player_stash'], 'paid printed 2 at home');
    }

    public function testStashBelowPrintedStillLearnsAtCemetery(): void
    {
        $game = $this->game();
        $cemetery = $this->putCemetery($game, 1);
        $seat = $game->getDeedLocationName($cemetery->Id);
        $this->putDude($game, 1, $seat, '24053');
        $spell = $this->putSpellInHand($game, 1, '24205');
        $game->players[1]['player_stash'] = 1;

        Assert::true($game->canLearnSpell($spell, 1, 1), 'discounted cost affordable');
        $game->actLearnSpell();
        Assert::same(['learnSpell'], $game->gamestate->transitions, 'enter learn');

        $args = $game->argHighNoon();
        Assert::true($args['canLearnSpell'], 'learn button');
        Assert::true(
            in_array($spell->Id, $args['_private'][1]['learnableSpellIds'], true),
            'listed as learnable'
        );
    }

    public function testSelectDudeListsOnlyAffordableCasters(): void
    {
        $game = $this->game();
        $cemetery = $this->putCemetery($game, 1);
        $seat = $game->getDeedLocationName($cemetery->Id);
        $atCemetery = $this->putDude($game, 1, $seat, '24053');
        $atHome = $this->putDude($game, 1, $game->getPlayerHomeName(1), '24053');
        $spell = $this->putSpellInHand($game, 1, '24205');
        $game->players[1]['player_stash'] = 1;
        $game->globals->set(Game::LEARN_SPELL_CARD_ID, $spell->Id);

        $args = $game->argHighNoonLearnSpellSelectDude();
        Assert::same([$atCemetery->Id], $args['attachableDudeIds'], 'only cemetery shaman');
        Assert::true(!in_array($atHome->Id, $args['attachableDudeIds'], true), 'home shaman unaffordable');

        Assert::throws(
            fn() => $game->actAttachLearnSpell($atHome->Id),
            'Ghost Rock',
            'cannot pay printed at home'
        );
    }

    public function testHandOverlayFollowsCasterAtCemeteryMoveAndBoot(): void
    {
        $game = $this->game();
        $cemetery = $this->putCemetery($game, 1);
        $seat = $game->getDeedLocationName($cemetery->Id);
        $shaman = $this->putDude($game, 1, $game->getPlayerHomeName(1), '24053');
        $spell = $this->putSpellInHand($game, 1, '24205');

        $hand = $game->getCardPropertiesInPlayerHand(1);
        $byId = [];
        foreach ($hand as $props) {
            $byId[(int) $props['id']] = $props;
        }
        Assert::true(!isset($byId[$spell->Id]['effectiveCost']), 'printed while shaman at home');

        $game->notify->messages = [];
        $game->moveCard($shaman->Id, $seat, 1, $shaman);
        $costs = $this->lastHandCosts($game, 1);
        Assert::true($costs !== null, 'move notifies overlay');
        Assert::same(1, $costs[$spell->Id] ?? null, 'overlay shows 1');

        $game->notify->messages = [];
        $shaman = $game->getCardObjectFromDb($shaman->Id);
        Assert::instanceOf(Dude::class, $shaman, 'shaman reload');
        $game->persistDudeBooted($shaman, true);
        $costsAfterBoot = $this->lastHandCosts($game, 1);
        Assert::true($costsAfterBoot !== null, 'boot notifies overlay');
        Assert::true(array_key_exists($spell->Id, $costsAfterBoot), 'spell still in overlay payload');
        Assert::same(null, $costsAfterBoot[$spell->Id], 'overlay clears when caster boots');

        $game->notify->messages = [];
        $game->moveCard($shaman->Id, $game->getPlayerHomeName(1), 1, $shaman);
        $costsAfterMoveHome = $this->lastHandCosts($game, 1);
        Assert::true($costsAfterMoveHome !== null, 'move home notifies');
        Assert::true(array_key_exists($spell->Id, $costsAfterMoveHome), 'spell still in overlay payload after move');
        Assert::same(null, $costsAfterMoveHome[$spell->Id], 'printed after leaving seat');
    }

    public function testControlFlipMovesDiscountWithController(): void
    {
        $game = $this->game();
        $cemetery = $this->putCemetery($game, 1, 2);
        $seat = $game->getDeedLocationName($cemetery->Id);
        $spellAlice = $this->putSpellInHand($game, 1, '24205');
        $spellBob = $this->putSpellInHand($game, 2, '24205');
        $this->putDude($game, 1, $game->getPlayerHomeName(1), '24053');
        $this->putDude($game, 2, $seat, '24053');

        Assert::same(2, $spellAlice->getEffectiveCost($game, 1), 'Alice cannot learn at Bob-controlled seat');
        Assert::same(1, $spellBob->getEffectiveCost($game, 2), 'Bob learns at −1 while he controls');
        Assert::false($game->playerControlsLocation(1, $seat), 'Alice does not control flipped cemetery');
    }

    public function testTwoCemeteriesDiscountOnlyTheirOwnSeats(): void
    {
        $game = $this->game([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
            3 => ['player_name' => 'Carol', 'player_color' => '00aa00'],
        ]);
        $game->players[3]['player_stash'] = 10;
        $alice = $this->putCemetery($game, 1);
        $bob = $this->putCemetery($game, 2);
        $aliceSeat = $game->getDeedLocationName($alice->Id);
        $bobSeat = $game->getDeedLocationName($bob->Id);
        $spell = $this->putSpellInHand($game, 1, '24205');
        $this->putDude($game, 1, $aliceSeat, '24053');

        Assert::same(1, $spell->getEffectiveCostAtLocation($game, 1, $aliceSeat), 'Alice seat −1');
        Assert::same(1, $spell->getEffectiveCostAtLocation($game, 1, $bobSeat), 'Bob seat also −1 if Alice could stand there');
        Assert::same(1, $spell->getEffectiveCost($game, 1), 'Alice cheapest is her cemetery');

        $gameCarol = $this->game([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
            3 => ['player_name' => 'Carol', 'player_color' => '00aa00'],
        ]);
        $carolSpell = $this->putSpellInHand($gameCarol, 3, '24205');
        $this->putDude($gameCarol, 3, $gameCarol->getPlayerHomeName(3), '24053');
        $this->putCemetery($gameCarol, 1);
        $this->putCemetery($gameCarol, 2);
        Assert::same(2, $carolSpell->getEffectiveCost($gameCarol, 3), 'Carol at home pays printed');
    }

    public function testPrivateKeywordFeedsIsPrivateLocation(): void
    {
        $game = $this->game();
        $cemetery = $this->putCemetery($game, 1);
        $seat = $game->getDeedLocationName($cemetery->Id);
        Assert::true($game->isPrivateLocation($seat), 'private seat');
    }
}
