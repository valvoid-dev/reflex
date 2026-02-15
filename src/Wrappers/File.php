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

namespace Valvoid\Reflex\Wrappers;

/**
 * Abstract standard file logic.
 */
class File
{
    /**
     * Returns required file content.
     *
     * @param string $file File.
     * @return mixed Content.
     */
    public function require(string $file): mixed
    {
        return require $file;
    }

    /**
     * Tells whether the filename is a regular file
     *
     * @param string $file Path to the file.
     * @return bool true if the filename exists and is a regular file,
     * false otherwise.
     */
    public function is(string $file): bool
    {
        return is_file($file);
    }

    /**
     * Reads entire file into a string.
     *
     * @param string $file File.
     * @return string|false The function returns the read
     * data or false on failure.
     */
    public function get(string $file): string|false
    {
        return file_get_contents($file);
    }
}