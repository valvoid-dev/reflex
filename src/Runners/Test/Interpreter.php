<?php
/*
 * Reflex – PHP Testing Framework
 * Copyright © Valvoid
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace Valvoid\Reflex\Runners\Test;

use Exception;
use PhpToken;
use SplFileObject;
use Valvoid\Box\Box;
use Valvoid\Reflex\Wrappers\Dir;
use Valvoid\Reflex\Wrappers\File;

/**
 * Interpreter.
 */
readonly class Interpreter
{
    /**
     * Constructs the interpreter.
     *
     * @param Box $box Dependency injection container.
     * @param File $file Wrapper for standard file operations.
     * @param Dir $dir Wrapper for standard dir operations.
     */
    public function __construct(
        private Box $box,
        private File $file,
        private Dir $dir) {}

    /**
     * Validates config.
     *
     * @param array $config Config to validate.
     * @throws Exception
     */
    public function validate(array $config): void
    {
        foreach ($config as $name => $value)
            match ($name) {
                "tests" => $this->validateTests($value),
                "code" => $this->validateCode($value),
                "ignore" => $this->validateIgnore($value),
                default => throw new Exception(
                    "Unknown config entry '$name'."
                )
            };
    }

    /**
     * @param mixed $entry
     * @throws Exception
     */
    private function validateTests(mixed $entry): void
    {
        if (is_array($entry))
            foreach ($entry as $value)
                $this->validateFile('tests', $value);

        else $this->validateFile('tests', $entry);
    }

    /**
     * @param mixed $entry
     * @throws Exception
     */
    private function validateCode(mixed $entry): void
    {
        if (is_array($entry))
            foreach ($entry as $value)
                $this->validateFile('code', $value);

        else $this->validateFile('code', $entry);
    }

    /**
     * @param mixed $entry
     * @throws Exception
     */
    private function validateIgnore(mixed $entry): void
    {
        if (is_array($entry))
            foreach ($entry as $value)
                $this->validateFile('ignore', $value);

        else $this->validateFile('ignore', $entry);
    }

    /**
     * @param string $wrapper
     * @param mixed $entry
     * @throws Exception
     */
    private function validateFile(string $wrapper, mixed $entry): void
    {
        if (is_string($entry)) {
            if (!$this->file->is($entry) &&
                !$this->dir->is($entry))
                throw new Exception(
                    "Invalid entry. The value '$entry' in " .
                    "'$wrapper' must be an existing dir or file."
                );

        } else throw new Exception(
            "Unknown value. The key '$wrapper' must " .
            "map to a string or a seq array of strings."
        );
    }

    /**
     * Returns loadable name from string.
     *
     * @param string $file File to get string from.
     * @return string Class name.
     * @throws Exception Error.
     */
    public function getLoadable(string $file): string
    {
        $namespace =
        $class = "";
        $info = $this->box->get(SplFileObject::class,
            filename: $file);

        // do not waste memory
        // read per line since need first match
        foreach ($info as $line) {

            // otherwise tokenizer dont work
            if (!str_starts_with($line, "<?php "))
                $line = "<?php " . $line;

            $tokens = PhpToken::tokenize($line);

            // $i + 2
            // jump over whitespace
            for ($i = 0; $i < sizeof($tokens); ++$i)
                switch ($tokens[$i]->id) {
                    case T_NAMESPACE:
                        $i += 2;
                        $namespace = $tokens[$i]->text ?? "";
                        break;

                    case T_CLASS:
                        $i += 2;
                        $class = $tokens[$i]->text ?? "";
                        // fall through to break

                    // ballast
                    case T_INTERFACE:
                    case T_TRAIT:
                    case T_ABSTRACT:
                    case T_ENUM:
                        break 3;
                }
        }

        return $namespace != "" ?
            "$namespace\\$class" :
            $class;
    }
}