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

namespace Valvoid\Reflex\Validations\Schema;

use Valvoid\Reflex\Validations\Exception;

/**
 *
 */
class Schema implements Conditions
{
    /** @var State Indicator. */
    public State $state = State::UNKNOWN;

    private string $message;
    private int $line;

    /**
     * @param mixed $value
     */
    public function __construct(private readonly mixed $value) {}

    /**
     * @throws Exception
     */
    public function validate(): void
    {
        // reset to unknown for multi validations
        $state = $this->state;
        $this->state = State::UNKNOWN;

        if ($state === State::ERROR)
            throw new Exception(
                $this->message,
                $this->line
            );
    }

    public function as(mixed $value): Conditions
    {
        // logical OR
        // do nothing if other OR was valid
        if ($this->state !== State::VALID)
            $this->value !== $value ?
                $this->setError("not the same.") :
                $this->passCondition();

        return $this;
    }

    public function asNot(mixed $value): Conditions
    {
        // logical AND
        // do nothing if already error
        if ($this->state !== State::ERROR)
            $this->value === $value ?
                $this->setError("the same.") :
                $this->passCondition();

        return $this;
    }

    /**
     * @return Conditions
     */
    public function asString(): Conditions
    {
        // logical OR
        // do nothing if other OR was valid
        if ($this->state !== State::VALID)
            is_string($this->value) ?
                $this->passCondition() :
                $this->setError("not a string.");

        return $this;
    }

    /**
     * @return Conditions
     */
    public function asInt(): Conditions
    {
        // logical OR
        // do nothing if other OR was valid
        if ($this->state !== State::VALID)
            is_int($this->value) ?
                $this->passCondition() :
                $this->setError("not an integer.");

        return $this;
    }

    /**
     * @return Conditions
     */
    public function asFloat(): Conditions
    {
        // logical OR
        // do nothing if other OR was valid
        if ($this->state !== State::VALID)
            is_float($this->value) ?
                $this->passCondition() :
                $this->setError("not a float.");

        return $this;
    }

    /**
     * @return Conditions
     */
    public function asArray(): Conditions
    {
        // logical OR
        // do nothing if other OR was valid
        if ($this->state !== State::VALID)
            is_array($this->value) ?
                $this->passCondition() :
                $this->setError("not an array.");

        return $this;
    }

    /**
     * @return Conditions
     */
    public function asObject(): Conditions
    {
        // logical OR
        // do nothing if other OR was valid
        if ($this->state !== State::VALID)
            is_object($this->value) ?
                $this->passCondition() :
                $this->setError("not an object.");

        return $this;
    }

    /**
     * @return Conditions
     */
    public function asBool(): Conditions
    {
        // logical OR
        // do nothing if other OR was valid
        if ($this->state !== State::VALID)
            is_bool($this->value) ?
                $this->passCondition() :
                $this->setError("not a boolean.");

        return $this;
    }

    /**
     * @return Conditions
     */
    public function asNull(): Conditions
    {
        // logical OR
        // do nothing if other OR was valid
        if ($this->state !== State::VALID)
            $this->value !== null ?
                $this->setError("not a null.") :
                $this->passCondition();

        return $this;
    }

    /**
     * @param float $value
     * @return Conditions
     */
    public function asNumberLessThan(float $value): Conditions
    {
        // logical AND
        // do nothing if already error
        if ($this->state !== State::ERROR)
            if (!is_numeric($this->value))
                $this->setError("not numeric.");

            elseif ($this->value >= $value)
                $this->setError("not less than '$value'.");

        return $this;
    }

    /**
     * @param float $value
     * @return Conditions
     */
    public function asNumberGreaterThan(float $value): Conditions
    {
        // logical AND
        // do nothing if already error
        if ($this->state !== State::ERROR)
            if (!is_numeric($this->value))
                $this->setError("not numeric.");

            elseif ($this->value <= $value)
                $this->setError("not greater than '$value'.");

        return $this;
    }

    /**
     * @param string $message
     */
    private function setError(string $message): void
    {
        $this->state = State::ERROR;
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        $this->message = "The value is $message";
        $this->line = -1;

        foreach (array_reverse($trace) as $item)
            if (isset($item["class"]) &&
                $item["class"] === __CLASS__) {
                $this->line = $item["line"];

                return;
            }
    }

    /**
     * @return void
     */
    private function passCondition(): void
    {
        $this->state = State::VALID;

        unset($this->line);
        unset($this->message);
    }
}