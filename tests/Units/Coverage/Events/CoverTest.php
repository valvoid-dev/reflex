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

namespace Valvoid\Reflex\Tests\Units\Coverage\Events;

use Valvoid\Box\Box;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Test\Wrapper;

class CoverTest extends Wrapper
{
    public function __construct(Box $box)
    {
        parent::__construct($box, new Cover(Cover::class));
    }

    public function testClass(): void
    {
        $cover = new Cover("#");

        $this->validate($cover->getClasses())
            ->as(["#"]);
    }

    public function testClasses(): void
    {
        $cover = new Cover("#0", "#1", "#2");

        $this->validate($cover->getClasses())
            ->as(["#0","#1","#2"]);
    }
}