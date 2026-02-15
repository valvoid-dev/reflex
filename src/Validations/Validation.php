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

namespace Valvoid\Reflex\Validations;

use Throwable;
use Valvoid\Box\Box;
use Valvoid\Reflex\Validations\Schema\Conditions;
use Valvoid\Reflex\Validations\Schema\Schema;

/**
 *
 */
class Validation
{
    /** @var ?Schema Chained conditions. */
    private ?Schema $schema = null;

    /** @var array Valid exceptions */
    private array $exceptions = [];

    /**
     * @param Box $box
     */
    public function __construct(private readonly Box $box) {}

    /**
     * Set up clean objects
     */
    public function prepareTest(): void
    {
        $this->schema = null;
        $this->exceptions = [];
    }

    /**
     * Runs lazy part of a test.
     *
     * @throws Exception
     */
    public function finalizeTest(): void
    {
        if (!empty($this->exceptions))
            throw new Exception(
                "Expected exceptions: " .
                implode(", ", $this->exceptions),
            );

        $this->schema?->validate();
    }

    /**
     * @param mixed $value
     * @return Conditions
     * @throws Exception
     */
    public function validate(mixed $value): Conditions
    {
        // validate prev on new call
        $this->schema?->validate();

        return $this->schema = $this->box->get(Schema::class,
            value: $value);
    }

    /**
     * @param \Exception $exception
     * @return bool
     */
    public function isExpectedException(Throwable $exception): bool
    {
        return in_array($exception::class, $this->exceptions);
    }

    /**
     * @param string $class Exception.
     */
    public function expectException(string $class): void
    {
        $this->exceptions[] = $class;
    }

    /**
     * @param string $message
     * @throws Exception
     */
    public function fail(string $message): void
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);

        foreach ($trace as $item)
            if ($item["class"] === __CLASS__)
                throw new Exception($message , $item["line"]);

        throw new Exception($message);
    }
}