<?php

/**
 * Minimal BGA framework stubs so game PHP can load outside Studio.
 * WHY: _ide_helper.php dies on include; we only need what traits and cards touch.
 */

namespace Bga\GameFramework {
    enum StateType: string
    {
        case ACTIVE_PLAYER = 'activeplayer';
        case MULTIPLE_ACTIVE_PLAYER = 'multipleactiveplayer';
        case PRIVATE = 'private';
        case GAME = 'game';
        case MANAGER = 'manager';
    }

    class UserException extends \Exception
    {
    }

    class SystemException extends \Exception
    {
    }
}

namespace Bga\GameFramework\Components {
    // Type hint only — FakeGame uses MemoryDeck, never the real Deck component.
    class Deck
    {
    }
}

namespace {
    if (!function_exists('clienttranslate')) {
        function clienttranslate(string $text): string
        {
            return $text;
        }
    }

    if (!function_exists('totranslate')) {
        function totranslate(string $text): string
        {
            return $text;
        }
    }

    if (!function_exists('bga_rand')) {
        function bga_rand(int $min, int $max): int
        {
            return random_int($min, $max);
        }
    }

    if (!class_exists('BgaUserException', false)) {
        class BgaUserException extends \Exception
        {
        }
    }

    if (!class_exists('feException', false)) {
        class feException extends \Exception
        {
        }
    }
}
