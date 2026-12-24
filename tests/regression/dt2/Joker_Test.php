<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\DeckTraitHost;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Joker;
use Bga\Games\doomtown\cards\dt2\_24258;
use Bga\Games\doomtown\cards\dt2\_24259;

/**
 * Shared Joker base class and concrete dt2 Jokers (_24258 black, _24259 red).
 */
class Joker_Test extends TestCase
{
    public function name(): string
    {
        return 'dt2: Joker base class (_24258, _24259)';
    }

    public function tests(): array
    {
        return [
            'both _24258 and _24259 inherit shared defaults and printed text from Joker' => function () {
                $black = new _24258();
                $red = new _24259();

                foreach ([$black, $red] as $joker) {
                    Assert::instanceOf(Joker::class, $joker, $joker->Code . ' extends Joker');
                    Assert::same('Joker', $joker->Type, $joker->Code . ' Type');
                    Assert::same('joker', $joker->TypeCode, $joker->Code . ' TypeCode');
                    Assert::same('Neutral', $joker->Gang, $joker->Code . ' Gang');
                    Assert::same('neutral', $joker->GangCode, $joker->Code . ' GangCode');
                    Assert::same('-', $joker->GangLetter, $joker->Code . ' GangLetter');
                    Assert::same(null, $joker->Suit, $joker->Code . ' Suit');
                    Assert::same(null, $joker->Rank, $joker->Code . ' Rank');
                    Assert::same('', $joker->Value, $joker->Code . ' Value');
                    Assert::same(null, $joker->Cost, $joker->Code . ' Cost');
                    Assert::same([], $joker->Keywords, $joker->Code . ' Keywords');
                    Assert::same('', $joker->Flavor, $joker->Code . ' Flavor');
                    Assert::true(
                        str_contains($joker->Text, 'This card can only be used for draw hands and pulls.'),
                        $joker->Code . ' text mentions draw hands and pulls'
                    );
                    Assert::true(
                        str_contains($joker->Text, 'You choose its suit and value. Ace the joker after use.'),
                        $joker->Code . ' text mentions suit/value and ace after use'
                    );
                }

                Assert::same($black->Text, $red->Text, 'black and red share identical text');
                Assert::same('24258', $black->Code, 'black code');
                Assert::same('Joker (black)', $black->Title, 'black title');
                Assert::same('24258.jpg', $black->Image, 'black image');
                Assert::same('24259', $red->Code, 'red code');
                Assert::same('Joker (red)', $red->Title, 'red title');
                Assert::same('24259.jpg', $red->Image, 'red image');
            },

            'isInPlay is always false for Jokers' => function () {
                $joker = new _24258();
                Assert::false($joker->isInPlay(), 'default location');
                $joker->Location = Game::LOCATION_TOWN_SQUARE;
                Assert::false($joker->isInPlay(), 'cannot be in play even if location is Town Square');
                $joker->Location = 'Home-1';
                Assert::false($joker->isInPlay(), 'cannot be in play at Home');
            },

            'isValidValue and isValidSuit validate Joker choices' => function () {
                Assert::false(Joker::isValidValue(0), '0 invalid');
                Assert::true(Joker::isValidValue(1), '1 (Ace) valid');
                Assert::true(Joker::isValidValue(13), '13 (King) valid');
                Assert::false(Joker::isValidValue(14), '14 invalid');

                foreach (['Spades', 'Hearts', 'Diams', 'Clubs'] as $suit) {
                    Assert::true(Joker::isValidSuit($suit), $suit . ' valid');
                }
                Assert::false(Joker::isValidSuit('Diamonds'), 'Diamonds invalid');
                Assert::false(Joker::isValidSuit(''), 'empty suit invalid');
            },

            'finishPull delegates to Joker::aceAfterPull for both _24258 and _24259' => function () {
                foreach (['24258', '24259'] as $code) {
                    $host = new DeckTraitHost();
                    $host->seedPlayers([1 => ['player_name' => 'Alice', 'player_color' => 'aa0000']]);
                    $deck = $host->getPlayerDeckName(1);
                    $joker = $host->createCardInLocation($code, $deck, 1, 1);
                    $pulled = $host->pullTopCardFromPlayerDeck(1);

                    $host->notify->messages = [];
                    $host->finishPull(1, $pulled);

                    Assert::same(
                        $host->getPlayerBootHillName(1),
                        $host->cards->getCard($joker->Id)['location'],
                        "{$code} aced to Boot Hill after pull"
                    );
                    $acedNotifs = $host->notifsOfType('cardAced');
                    Assert::count(1, $acedNotifs, "{$code} emits one cardAced");
                    Assert::same($joker->Id, $acedNotifs[0]['args']['card_id'] ?? null, "{$code} card_id");
                    Assert::same(1, $acedNotifs[0]['args']['owner_id'] ?? null, "{$code} owner_id");
                    Assert::same($joker->getInjectCode(), $acedNotifs[0]['args']['card_inject_code'] ?? null, "{$code} inject code");
                    Assert::count(1, $acedNotifs[0]['args']['bootHill'] ?? [], "{$code} bootHill populated");
                }
            },

            'discardGamblingHand aces Jokers to Boot Hill while discarding non-Jokers' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'Alice', 'player_color' => 'aa0000']]);
                $gamblingHand = $host->getPlayerGamblingHandName(1);

                $black = $host->createCardInLocation('24258', $gamblingHand, 1, 1);
                $red = $host->createCardInLocation('24259', $gamblingHand, 1, 1);
                $dude = $host->createCardInLocation('24095', $gamblingHand, 1, 1);

                $host->notify->messages = [];
                $removed = $host->discardGamblingHand(1);

                Assert::count(3, $removed, 'all 3 cards cleared from GamblingHand');
                Assert::same(
                    $host->getPlayerBootHillName(1),
                    $host->cards->getCard($black->Id)['location'],
                    'black Joker aced to Boot Hill'
                );
                Assert::same(
                    $host->getPlayerBootHillName(1),
                    $host->cards->getCard($red->Id)['location'],
                    'red Joker aced to Boot Hill'
                );
                Assert::same(
                    $host->getPlayerDiscardName(1),
                    $host->cards->getCard($dude->Id)['location'],
                    'non-Joker card discarded'
                );

                $acedNotifs = $host->notifsOfType('cardAced');
                Assert::count(2, $acedNotifs, 'two cardAced notifs for two Jokers');
                Assert::true(
                    str_contains((string) $acedNotifs[0]['message'], 'draw hand'),
                    'cardAced log mentions draw hand'
                );

                $discardNotifs = $host->notifsOfType('cardsDiscarded');
                Assert::count(1, $discardNotifs, 'one cardsDiscarded notif for non-Joker');
                Assert::count(1, $discardNotifs[0]['args']['cards'] ?? [], 'only non-Joker in cardsDiscarded');
                Assert::same($dude->Id, $discardNotifs[0]['args']['cards'][0]['id'] ?? null, 'discarded dude id');
            },
        ];
    }
}
