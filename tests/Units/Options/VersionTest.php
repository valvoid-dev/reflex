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

namespace Valvoid\Reflex\Tests\Units\Options;

use Valvoid\Reflex\Options\Version;
use Valvoid\Reflex\Test\Wrapper;
use Valvoid\Reflex\Wrappers\File;

class VersionTest extends Wrapper
{
    public function testVersion(): void
    {
        $file = $this->createMock(File::class);
        $filename = dirname(__DIR__, 3) . "/fusion.json";
        $metadata = json_encode(["version" => "1.2.3-beta"]);

        $file->fake("get")
            ->expect(file: $filename)
            ->return($metadata);

        $version = new Version($file);

        $this->validate($version->semver)
            ->as("1.2.3-beta");
    }
}