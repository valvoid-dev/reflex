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

namespace Valvoid\Reflex\Test;

use Exception;
use ReflectionException;
use Valvoid\Box\Box;
use Valvoid\Reflex\Bus\Bus;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Coverage\Events\Ignore;
use Valvoid\Reflex\Coverage\Events\Trigger;
use Valvoid\Reflex\Doubles\Faker;
use Valvoid\Reflex\Doubles\Mock\Double as MockDouble;
use Valvoid\Reflex\Doubles\Stub\Double as StubDouble;
use Valvoid\Reflex\Validations\Exception as ValidationException;
use Valvoid\Reflex\Validations\Schema\Conditions;
use Valvoid\Reflex\Validations\Validation;

/**
 * Test logic.
 */
abstract class Wrapper
{
    /** @var Faker */
    private Faker $faker;

    /** @var Validation */
    private Validation $validation;

    /** @var Bus Event bus. */
    private Bus $bus;

    /**
     * Constructs the test.
     *
     * @param Box $box Dependency injection container.
     * @param Cover|Ignore|null $coverage Explicit filter.
     * @throws Exception
     */
    public function __construct(Box $box,
        private readonly Cover|Ignore|null $coverage = null)
    {
        $this->faker = $box->get(Faker::class);
        $this->validation = $box->get(Validation::class);
        $this->bus = $box->get(Bus::class);
    }

    /**
     * Initializes test wrapper state after the object construction.
     */
    public function init(): void
    {
        // upcoming feature
        // init shareable faker + validation
    }

    /**
     * Initializes test state before the method execution.
     */
    public function prepare(): void
    {
        $this->faker->prepareTest();
        $this->validation->prepareTest();

        if ($this->coverage)
            $this->bus->broadcast($this->coverage);

        $this->bus->broadcast(Trigger::START);
    }

    /**
     * Evaluates test state after the method execution.
     */
    public function finalize(): void
    {
        $this->bus->broadcast(Trigger::STOP);

        $this->validation->finalizeTest();
        $this->faker->finalizeTest();
    }

    /**
     * Drops test wrapper state before the object destruction.
     */
    public function drop(): void
    {
        // upcoming feature
        // clear shareable faker + validation
    }

    /**
     * @param mixed $value
     * @return Conditions
     * @throws ValidationException
     */
    final protected function validate(mixed $value): Conditions
    {
        return $this->validation->validate($value);
    }

    /**
     * @param string $class Exception.
     */
    final protected function expectException(string $class): void
    {
        $this->validation->expectException($class);
    }

    /**
     * @param string $message
     * @throws ValidationException
     */
    final protected function fail(string $message): void
    {
        $this->validation->fail($message);
    }

    /**
     * Creates stub double.
     *
     * @template T
     * @param class-string<T> $class
     * @return StubDouble&T Instance of the requested class.
     * @throws ReflectionException
     * @throws Exception
     */
    final protected function createStub(string $class): object
    {
        return $this->faker->createStub($class);
    }

    /**
     * Recycles existing stub.
     *
     * @template T
     * @param class-string<T> $class
     * @return StubDouble&T Instance of the requested class.
     */
    final protected function recycleStub(string $class): object
    {
        return $this->faker->recycleStub($class);
    }

    /**
     * Resets existing stub.
     *
     * @template T
     * @param class-string<T> $class
     * @return StubDouble&T Instance of the requested class.
     */
    final protected function resetStub(string $class): object
    {
        return $this->faker->resetStub($class);
    }

    /**
     * Creates mock double.
     *
     * @template T
     * @param class-string<T> $class
     * @return MockDouble&T Instance of the requested class.
     * @throws ReflectionException
     * @throws Exception
     */
    final protected function createMock(string $class): object
    {
        return $this->faker->createMock($class);
    }

    /**
     * Recycles existing mock.
     *
     * @template T
     * @param class-string<T> $class
     * @return MockDouble&T Instance of the requested class.
     */
    final protected function recycleMock(string $class): object
    {
        return $this->faker->recycleMock($class);
    }

    /**
     * Resets existing mock.
     *
     * @template T
     * @param class-string<T> $class
     * @return MockDouble&T Instance of the requested class.
     */
    final protected function resetMock(string $class): object
    {
        return $this->faker->resetMock($class);
    }
}