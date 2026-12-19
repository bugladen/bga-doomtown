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

namespace Bga\GameFramework\States {
    use Bga\GameFramework\StateType;

    #[\Attribute(\Attribute::TARGET_METHOD)]
    class PossibleAction
    {
    }

    abstract class GameState
    {
        public int $id;
        public StateType $type;
        public string $name;
        public string $description;
        public string $descriptionMyTurn;
        /** @var array<string, int|string> */
        public array $transitions;
        public bool $updateGameProgression;
        public ?int $initialPrivate;

        /**
         * @param array<string, int|string> $transitions
         */
        public function __construct(
            object $game,
            int $id,
            StateType $type,
            string $name = '',
            string $description = '',
            string $descriptionMyTurn = '',
            array $transitions = [],
            bool $updateGameProgression = false,
            ?int $initialPrivate = null,
        ) {
            unset($game);
            $this->id = $id;
            $this->type = $type;
            $this->name = $name;
            $this->description = $description;
            $this->descriptionMyTurn = $descriptionMyTurn;
            $this->transitions = $transitions;
            $this->updateGameProgression = $updateGameProgression;
            $this->initialPrivate = $initialPrivate;
        }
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
