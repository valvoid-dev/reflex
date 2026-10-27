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

namespace Valvoid\Reflex\Tests\Units\Doubles\Mock;

use Valvoid\Box\Box;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Doubles\Exceptions\Method;
use Valvoid\Reflex\Doubles\Exceptions\Offset;
use Valvoid\Reflex\Doubles\Mock\Builder;
use Valvoid\Reflex\Test\Wrapper;

class BuilderTest extends Wrapper
{
    public function __construct(Box $box)
    {
        parent::__construct($box, new Cover(Builder::class));
    }

    public function testHook(): void
    {
        $argument = null;
        $parameter = "###";
        $builder = new Builder;
        $builder->fake("method")
            ->hook(function (&$parameter) use (&$argument) {
                $argument = $parameter;
                $parameter = null;

                return "-";
            });

        $this->validate($builder->execute("method",
                parameter: $parameter))
            ->as("-");

        $this->validate($argument)
            ->as("###");

        $this->validate($parameter)
            ->asNull();
    }

    public function testSet(): void
    {
        $builder = new Builder;
        $builder->fake("method")
            ->set(test: "-", more: "--");

        $builder->execute("method",
            more: $more, test: $test);

        $this->validate($test)
            ->as("-");

        $this->validate($more)
            ->as("--");
    }

    public function testReturn(): void
    {
        $builder = new Builder;
        $builder->fake("method")
            ->return("-");

        $this->validate($builder->execute("method"))
            ->as("-");
    }

    public function testExplicitNullReturn(): void
    {
        $builder = new Builder;
        $builder->fake("method")
            ->return("-")
            ->return(null);

        $this->validate($builder->execute("method"))
            ->as("-");

        $this->validate($builder->execute("method"))
            ->asNull();
    }

    public function testRepeat(): void
    {
        $builder = new Builder;
        $builder->fake("method")
            ->return("-")
            ->repeat(3);

        // return + repeat(3) = 4 method calls total
        for ($i = 0; $i < 4; ++$i)
            $this->validate($builder->execute("method"))
                ->as("-");
    }

    public function testNoMethodFakeException(): void
    {
        $builder = new Builder;
        // execute unknown method
        $this->expectException(Method::class);
        $builder->execute("_");
    }

    public function testMaxOffsetException(): void
    {
        $builder = new Builder;
        $this->expectException(Offset::class);

        // method without logic has max 0 calls counter
        // trigger first call for exception
        $builder->fake("method");
        $builder->execute("method");
    }

    public function testInheritance(): void
    {
        $builder = new Builder;
        $builder->fake("method")
            ->set(test: "o")
            ->return("-")
            ->return("--");

        $this->validate($builder->execute("method",
            test: $test))
            ->as("-");

        $this->validate($test)
            ->as("o");

        unset($test);
        $this->validate($builder->execute("method",
            test: $test))
            ->as("--");

        $this->validate($test)
            ->as("o");
    }

    public function testExactOffsetException(): void
    {
        $builder = new Builder;
        $this->expectException(Offset::class);

        // expect 1 call
        $builder->fake("method")
            ->return("-");

        // trigger exception since no calls
        $builder->validate();
    }

    public function testRecycle(): void
    {
        $builder = new Builder;

        $builder->fake("method")
            ->return("-");

        $this->validate($builder->execute("method"))
            ->as("-");

        // rest calls
        $builder->recycle();
        $this->validate($builder->execute("method"))
            ->as("-");
    }
}