<?php
namespace PhpCliToolkit\Command;
use PhpCliToolkit\Exceptions\ValidationException;
use PhpCliToolkit\Output\Text;
use PhpCliToolkit\Output\Styles\BgColors;
use PhpCliToolkit\Output\Styles\Colors;
use PhpCliToolkit\Output\Styles\Formattings;
class Application {
    private array $commands = [];

    public function __construct(private string $name, private string $version = '1.0.0') {}

    public function register(Command ...$commands): static {
        foreach ($commands as $command) {
            $this->commands[$command->name()] = $command;
        }
        return $this;
    }

    public function dispatch(array $args): int {
        $commandName = array_shift($args);
        if (!$commandName || in_array($commandName, ['help', '--help', '-h'])) {
            $this->printHelp();
            return 0;
        }
        if (!isset($this->commands[$commandName])) {
            echo "Command '{$commandName}' not found.\n";
            $this->printHelp();
            return 1;
        }
        try {
            return $this->commands[$commandName]->execute($args);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $err) {
                echo $err . "\n";
            }
            return 1;
        }
    }

    public function run(?array $argv = null): void {
        $args = $argv ?? $GLOBALS['argv'] ?? [];
        array_shift($args);
        exit($this->dispatch($args));
    }

    private function printHelp(): void {
        $esc = static fn(array $codes, string $text): string =>
            "\033[" . implode(';', $codes) . "m{$text}\033[0m";

        (new Text("  {$this->name}  v{$this->version}"))
            ->style([Formattings::BOLD, Colors::BRIGHT_WHITE, BgColors::BLUE])
            ->margin(1, 0, 1, 0, [BgColors::BLUE])
            ->write();

        echo "\n";
        echo "  " . $esc([Formattings::BOLD, Colors::BRIGHT_WHITE], "USAGE") . "\n";
        echo "  " . $esc([Formattings::DIM, Colors::BRIGHT_BLACK], str_repeat('─', 44)) . "\n";
        echo "    "
            . $esc([Colors::BRIGHT_CYAN], strtolower($this->name))
            . $esc([Colors::WHITE], " <command>")
            . $esc([Formattings::DIM, Colors::BRIGHT_BLACK], " [options] [arguments]")
            . "\n\n";

        echo "  " . $esc([Formattings::BOLD, Colors::BRIGHT_WHITE], "AVAILABLE COMMANDS") . "\n";
        echo "  " . $esc([Formattings::DIM, Colors::BRIGHT_BLACK], str_repeat('─', 44)) . "\n";

        if (empty($this->commands)) {
            echo "    " . $esc([Formattings::DIM, Colors::BRIGHT_BLACK], "No commands registered.") . "\n";
        } else {
            $cmdColWidth  = max(array_map('strlen', array_keys($this->commands))) + 3;
            $flagColWidth = 16;
            foreach ($this->commands as $cmd) {
                ['arguments' => $args, 'options' => $opts] = $cmd->synopsis();
                foreach ($args as $n => $_) {
                    $flagColWidth = max($flagColWidth, strlen("<$n>") + 2);
                }
                foreach ($opts as $n => $o) {
                    $flagColWidth = max($flagColWidth, strlen(($o['short'] ? "-{$o['short']}, " : "    ") . "--$n") + 2);
                }
            }

            foreach ($this->commands as $name => $cmd) {
                echo "\n    "
                    . $esc([Formattings::BOLD, Colors::BRIGHT_GREEN], str_pad($name, $cmdColWidth))
                    . $esc([Colors::WHITE], $cmd->description())
                    . "\n";

                ['arguments' => $args, 'options' => $opts] = $cmd->synopsis();

                foreach ($args as $argName => $arg) {
                    $label = "<{$argName}>";
                    $req   = $arg['isRequired']
                        ? '  ' . $esc([Colors::BRIGHT_YELLOW], '[required]')
                        : '';
                    echo "      "
                        . $esc([Formattings::DIM, Colors::BRIGHT_WHITE], str_pad($label, $flagColWidth))
                        . $esc([Formattings::DIM, Colors::WHITE], $arg['description'] ?? '')
                        . $req . "\n";
                }

                foreach ($opts as $optName => $opt) {
                    $flag = ($opt['short'] ? "-{$opt['short']}, " : "    ") . "--{$optName}";
                    echo "      "
                        . $esc([Colors::CYAN], str_pad($flag, $flagColWidth))
                        . $esc([Formattings::DIM, Colors::WHITE], $opt['description'] ?? '')
                        . "\n";
                }
            }
            echo "\n";
        }

        echo "\n  "
            . $esc([Formattings::DIM, Colors::BRIGHT_BLACK], "Run ")
            . $esc([Formattings::ITALIC, Colors::BRIGHT_CYAN], strtolower($this->name) . " help")
            . $esc([Formattings::DIM, Colors::BRIGHT_BLACK], " to display this screen.")
            . "\n\n";
    }
}
