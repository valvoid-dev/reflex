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

namespace Valvoid\Reflex\Tests\Units;

use Valvoid\Box\Box;
use Valvoid\Reflex\Config\Config;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Reflex;
use Valvoid\Reflex\Runners\Runner;
use Valvoid\Reflex\Test\Wrapper;

class ReflexTest extends Wrapper
{
    public function __construct(Box $box)
    {
        parent::__construct($box, new Cover(Reflex::class));
    }

    public function testExecution(): void
    {
        $runner = $this->createStub(Runner::class);
        $box = $this->createMock(Box::class);
        $config = $this->createMock(Config::class);

        $config->fake("setUpRunner")
            ->expect(id: "units")
            ->repeat(1);

        $box->fake("get")
            ->expect(class: Runner::class)
            ->return($runner)
            ->repeat(1);

        $runner->fake("execute")
            ->return(true)
            ->return(false);

        $reflex = new Reflex($config, $box);

        $this->validate($reflex->execute("units"))
            ->as(true);

        $this->validate($reflex->execute("units"))
            ->as(false);
    }
}