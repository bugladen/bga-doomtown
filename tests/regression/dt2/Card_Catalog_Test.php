<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Action;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Joker;
use Bga\Games\doomtown\cards\Outfit;
use Bga\Games\doomtown\cards\Spell;

/**
 * Data integrity across every dt2 card class file.
 */
class Card_Catalog_Test extends TestCase
{
    public function name(): string
    {
        return 'dt2 card catalog';
    }

    /** @return list<string> */
    private function cardCodes(): array
    {
        $files = glob(dirname(__DIR__, 3) . '/modules/php/cards/dt2/_*.php') ?: [];
        $codes = [];
        foreach ($files as $file) {
            if (preg_match('/_(\d+)\.php$/', $file, $m)) {
                $codes[] = $m[1];
            }
        }
        sort($codes);
        return $codes;
    }

    public function tests(): array
    {
        return [
            'every dt2 file instantiates with matching Code and TypeCode' => function () {
                $game = new Game();
                $codes = $this->cardCodes();
                Assert::true(count($codes) >= 200, 'expected full set, got ' . count($codes));

                $byType = [
                    'outfit' => 0,
                    'dude' => 0,
                    'deed' => 0,
                    'goods' => 0,
                    'spell' => 0,
                    'action' => 0,
                    'joker' => 0,
                ];

                foreach ($codes as $code) {
                    $card = $game->instantiateCard($code);
                    Assert::instanceOf(Card::class, $card, "{$code} is Card");
                    Assert::same($code, $card->Code, "{$code} Code");
                    Assert::true($card->Title !== '', "{$code} Title");
                    Assert::true($card->TypeCode !== '', "{$code} TypeCode");
                    Assert::true(isset($byType[$card->TypeCode]), "{$code} known type {$card->TypeCode}");
                    $byType[$card->TypeCode]++;

                    match ($card->TypeCode) {
                        'outfit' => Assert::instanceOf(Outfit::class, $card, $code),
                        'dude' => Assert::instanceOf(Dude::class, $card, $code),
                        'deed' => Assert::instanceOf(Deed::class, $card, $code),
                        'goods' => Assert::instanceOf(Goods::class, $card, $code),
                        'spell' => Assert::instanceOf(Spell::class, $card, $code),
                        'action' => Assert::instanceOf(Action::class, $card, $code),
                        'joker' => Assert::instanceOf(Joker::class, $card, $code),
                        default => Assert::true(false, "unexpected type {$card->TypeCode}"),
                    };

                    if (!($card instanceof Outfit) && !($card instanceof Joker)) {
                        Assert::true(
                            $card->Suit !== null && $card->Rank !== null && $card->Value !== '',
                            "{$code} poker face"
                        );
                    }
                }

                Assert::same(12, $byType['outfit'], 'outfit count');
                Assert::same(2, $byType['joker'], 'joker count');
                Assert::same(
                    count($codes),
                    array_sum($byType),
                    'type counts sum to catalog'
                );
            },
        ];
    }
}
