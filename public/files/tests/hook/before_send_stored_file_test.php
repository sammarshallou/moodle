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

use PHPUnit\Framework\Attributes\CoversClass;
use coding_exception;

/**
 * Tests for before_send_stored_file hook.
 *
 * Tests do not cover:
 * - Not dispatching the hook for preview images. If the hook is not dispatched, I can't make it
 *   exit before it tries to actually send the file, which won't work in a PHPunit run.
 * - Recursive serving (where it only dispatches the hook once, for example because an external
 *   file plugin calls send_stored_file() again). This is difficult to set up.
 *
 * @package core_files
 * @category test
 * @copyright 2026 The Open University
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(before_send_stored_file::class)]
final class before_send_stored_file_test extends \advanced_testcase {
    /**
     * Check the hook is dispatched when we send a normal file.
     */
    public function test_dispatch_normal_file(): void {
        $this->resetAfterTest();
        $fs = get_file_storage();
        $newfile = $fs->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'core_files',
            'filearea' => 'test',
            'itemid' => 1,
            'filepath' => '/',
            'filename' => 'test.txt',
        ], 'Test content');

        // Put in a hook to check the data we get back.
        $this->redirectHook(
            before_send_stored_file::class,
            function (before_send_stored_file $hook) {
                global $CFG;

                $this->assertEquals('test.txt', $hook->storedfile->get_filename());
                $this->assertEquals($CFG->filelifetime, $hook->lifetime);
                $this->assertEquals(0, $hook->filter);
                $this->assertEquals(false, $hook->forcedownload);
                $this->assertEquals([], $hook->options);

                // Make sure it doesn't try to really send the file!
                throw new \core\exception\coding_exception('Exit file sending');
            }
        );

        // Try sending the stored file.
        try {
            send_stored_file($newfile);
            $this->fail('Expected coding_exception not thrown');
        } catch (coding_exception $e) {
            $this->assertStringContainsString('Exit file sending', $e->getMessage());
        }
    }

    /**
     * Check the hook is dispatched when we send a normal file with non-default parameters.
     */
    public function test_dispatch_normal_file_parameters(): void {
        $this->resetAfterTest();
        $fs = get_file_storage();
        $newfile = $fs->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'core_files',
            'filearea' => 'test',
            'itemid' => 1,
            'filepath' => '/',
            'filename' => 'test.txt',
        ], 'Test content');

        // Put in a hook to check the data we get back.
        $this->redirectHook(
            before_send_stored_file::class,
            function (before_send_stored_file $hook) {
                $this->assertEquals('test.txt', $hook->storedfile->get_filename());
                $this->assertEquals(123, $hook->lifetime);
                $this->assertEquals(2, $hook->filter);
                $this->assertEquals(true, $hook->forcedownload);
                $this->assertEquals(['name' => 'value'], $hook->options);

                // Make sure it doesn't try to really send the file!
                throw new \core\exception\coding_exception('Exit file sending');
            }
        );

        // Try sending the stored file.
        try {
            send_stored_file($newfile, 123, 2, true, ['name' => 'value']);
            $this->fail('Expected coding_exception not thrown');
        } catch (coding_exception $e) {
            $this->assertStringContainsString('Exit file sending', $e->getMessage());
        }
    }

    /**
     * Check the hook is dispatched when we send a file that is stored externally.
     */
    public function test_dispatch_external_file(): void {
        global $DB;

        $this->resetAfterTest();
        $fs = get_file_storage();
        $newfile = $fs->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'core_files',
            'filearea' => 'test',
            'itemid' => 1,
            'filepath' => '/',
            'filename' => 'test.txt',
        ], 'Test content');

        // Create a new stored_file object that pretents to be an external file.
        $mock = new class ($fs, $DB->get_record('files', ['id' => $newfile->get_id()])) extends \stored_file {
            #[\Override]
            public function is_external_file(): bool {
                return true;
            }
        };

        // Put in a hook to check the data we get back.
        $this->redirectHook(
            before_send_stored_file::class,
            function (before_send_stored_file $hook) {
                $this->assertEquals('test.txt', $hook->storedfile->get_filename());
                $this->assertEquals(123, $hook->lifetime);
                $this->assertEquals(1, $hook->filter);
                $this->assertEquals(true, $hook->forcedownload);
                $this->assertEquals(['name' => 'value'], $hook->options);

                // Make sure it doesn't try to really send the file!
                throw new \core\exception\coding_exception('Exit file sending');
            }
        );

        // Try sending the stored file.
        try {
            send_stored_file($mock, 123, 1, true, ['name' => 'value']);
            $this->fail('Expected coding_exception not thrown');
        } catch (coding_exception $e) {
            $this->assertStringContainsString('Exit file sending', $e->getMessage());
        }
    }
}
