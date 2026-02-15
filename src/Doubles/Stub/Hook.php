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

namespace Valvoid\Reflex\Doubles\Stub;

use Closure;
use Valvoid\Reflex\Doubles\Stub\Double as StubDouble;

/**
 *
 */
interface Hook
{
    /**
     *
     * @param Closure $closure Method name to fake.
     * @return StubDouble|Result|Hook|Reference|Counter
     */
    public function hook(Closure $closure):
    StubDouble|Result|Hook|Reference|Counter;
}