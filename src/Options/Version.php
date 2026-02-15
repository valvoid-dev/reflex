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

namespace Valvoid\Reflex\Options;

use Exception;
use Valvoid\Reflex\Wrappers\File;

/**
 * Flag option to get current Reflex version.
 */
class Version
{
    /** @var string Semantic version. */
    public readonly string $semver;

    /**
     * Constructs the option.
     *
     * @param File $file Wrapper for standard file operations.
     * @throws Exception Internal error.
     */
    public function __construct(File $file)
    {
        $filename = dirname(__DIR__, 2) . "/fusion.json";
        $metadata = $file->get($filename);

        if ($metadata === false)
            throw new Exception(
                "Cant read metadata file '$filename'."
            );

        $metadata = json_decode($metadata, true);

        if ($metadata === null)
            throw new Exception(
                "Cant decode metadata file '$filename'."
            );

        $this->semver = $metadata["version"];
    }
}