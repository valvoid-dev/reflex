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

namespace Valvoid\Reflex\Tests\Units\Doubles;

use stdClass;
use Valvoid\Box\Box;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Doubles\Faker;
use Valvoid\Reflex\Test\Wrapper;

class FakerTest extends Wrapper
{
    public function __construct(private readonly Box $box)
    {
        parent::__construct($box, new Cover(Faker::class));
    }

    public function testStubInstance(): void
    {
        $factory = new Faker($this->box);
        $stub0 = $factory->createStub(StdClass::class);
        $stub1 = $factory->recycleStub(StdClass::class);
        $stub2 = $factory->createStub(StdClass::class);

        $this->validate($stub0)
            ->as($stub1)
            ->asNot($stub2);
    }

    public function testMockInstance(): void
    {
        $factory = new Faker($this->box);
        $mock0 = $factory->createMock(StdClass::class);
        $mock1 = $factory->recycleMock(StdClass::class);
        $mock2 = $factory->createMock(StdClass::class);

        $this->validate($mock0)
            ->as($mock1)
            ->asNot($mock2);
    }

    public function testExistingClassInMemory(): void
    {
        $factory = new Faker($this->box);

        $factory->createMock(StdClass::class);
        $factory->createStub(StdClass::class);

        // drop instance to fake other test
        $factory = new Faker($this->box);

        // generated class exists in memory
        $factory->createMock(StdClass::class);
        $factory->createStub(StdClass::class);
    }
}