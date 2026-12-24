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

/**
 * Deletes images whose certificate no longer exists.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_certimagegen\task;

use local_certimagegen\local\certificate_image;

/**
 * Scheduled task. Covers course resets and deleted activities, which do not always trigger an event.
 */
class cleanup_images extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskcleanup', 'local_certimagegen');
    }

    /**
     * Delete the orphaned images.
     */
    public function execute() {
        global $DB;

        $fs = get_file_storage();
        $files = $DB->get_recordset('files', [
            'contextid' => \context_system::instance()->id,
            'component' => certificate_image::COMPONENT,
            'filearea' => certificate_image::FILEAREA,
        ], '', 'id, filename');
        $orphans = [];
        foreach ($files as $file) {
            $code = certificate_image::code_from_filename($file->filename);
            if ($code !== null && !$DB->record_exists('customcert_issues', ['code' => $code])) {
                $orphans[] = $file->id;
            }
        }
        $files->close();
        foreach ($orphans as $id) {
            if ($file = $fs->get_file_by_id($id)) {
                $file->delete();
            }
        }
    }
}
