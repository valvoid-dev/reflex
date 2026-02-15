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

use const SCANDIR_SORT_ASCENDING;

/**
 * Dir abstraction to improve testability.
 */
class Dir
{
    /**
     * Tells whether the filename is a directory
     *
     * @param string $dir Path to the file.
     * @return bool true if the filename exists and is a directory,
     * false otherwise.
     */
    public function is(string $dir): bool
    {
        return is_dir($dir);
    }

    /**
     * List files and directories inside the specified path.
     *
     * @param string $dir The directory that will be scanned.
     * @param int $order By default, the sorted order is alphabetical in ascending
     * order. If the optional sorting_order is set to non-zero, then the
     * sort order is alphabetical in descending order.
     * @return array|false an array of filenames on success, or false on
     * failure. If directory is not a directory, then boolean false is
     * returned, and an error of level E_WARNING is generated.
     */
    public function getFilenames(string $dir, int $order = SCANDIR_SORT_ASCENDING): array|false
    {
        return scandir($dir, $order);
    }

    /**
     * Returns a parent directory's path
     *
     * @param string $path A path.
     * @param int $levels The number of parent directories to go up.
     * This must be an integer greater than 0.
     * @return string the name of the directory. If there are no
     * slashes in path, a dot ('.') is returned, indicating the
     * current directory. Otherwise, the returned string is path
     * with any trailing /component removed.
     */
    public function getDirname(string $path, int $levels = 1): string
    {
        return dirname($path, $levels);
    }
}