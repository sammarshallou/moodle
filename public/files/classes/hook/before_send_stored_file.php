<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace core_files\hook;

use core\attribute;
use core\hook\stoppable_trait;
use Psr\EventDispatcher\StoppableEventInterface;

/**
 * Hook dispatched just before sending a stored file to the user.
 *
 * The hook is called from send_stored_file function which relates to stored_file objects from the
 * Moodle filesystem, and is not called when serving temporary or dynamically created files.
 *
 * It is also not called when serving preview images. Normally, preview images are dynamically
 * generated and not very important, but for SVGs Moodle may serve the SVG itself. This means you
 * cannot use this hook to completely prevent serving of SVGs.
 *
 * Be aware that this hook may be dispatched multiple times for the same file if it is being served
 * via byteserving (where a request only covers a certain range of the file contents), for instance
 * in the case of video files.
 *
 * There is no mechanism for the hook to change anything about file serving, but since file serving
 * normally exits the script, the hook can do that itself if it wants. (For example, it could send
 * a 403 response and exit.)
 *
 * @package core_files
 * @copyright 2026 The Open University
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[attribute\label('Hook dispatched just before sending a stored file to the user.')]
#[attribute\tags('file')]
final class before_send_stored_file implements StoppableEventInterface {
    use stoppable_trait;

    /**
     * Constructor with all hook data. The data here is mostly the same as the parameters to
     * send_stored_file().
     *
     * @param \stored_file $storedfile Stored file that will be sent to user
     * @param int $lifetime File lifetime in seconds (will be set to actual value, not null)
     * @param int $filter Whether to apply filters to the file before sending (0=none, 1=all files, 2=html only)
     * @param bool $forcedownload Whether to force download of the file
     * @param array $options Additional options for sending the file
     */
    public function __construct(
        /** @var \stored_file $storedfile Stored file that will be sent to user */
        public readonly \stored_file $storedfile,
        /** @var int $lifetime File lifetime in seconds (will be set to actual value, not null) */
        public readonly int $lifetime,
        /** @var int $filter Whether to apply filters to the file before sending (0=none, 1=all files, 2=html only) */
        public readonly int $filter,
        /** @var bool $forcedownload Whether to force download of the file */
        public readonly bool $forcedownload,
        /** @var array $options Additional options for sending the file */
        public readonly array $options
    ) {
    }
}
