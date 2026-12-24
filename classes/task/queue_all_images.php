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
 * Queues images for every certificate that is already issued.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_certimagegen\task;

use local_certimagegen\local\certificate_image;

/**
 * Adhoc task, run after install and upgrade. Works in batches so that large sites are not blocked.
 */
class queue_all_images extends \core\task\adhoc_task {
    /** @var int Certificates handled per run. */
    const BATCH = 500;

    /**
     * Queue one batch, then queue itself for the next one.
     */
    public function execute() {
        global $DB;

        $lastid = (int)($this->get_custom_data()->lastid ?? 0);
        $ids = $DB->get_fieldset_sql(
            'SELECT id FROM {customcert_issues} WHERE id > :lastid ORDER BY id',
            ['lastid' => $lastid]
        );
        $batch = array_slice($ids, 0, self::BATCH);
        foreach ($batch as $id) {
            certificate_image::queue((int)$id, true);
        }
        if (count($ids) > self::BATCH) {
            self::queue_from((int)end($batch));
        }
    }

    /**
     * Queue this task.
     *
     * @param int $lastid Start after this issue id.
     */
    public static function queue_from(int $lastid = 0): void {
        $task = new self();
        $task->set_custom_data((object)['lastid' => $lastid]);
        \core\task\manager::queue_adhoc_task($task, true);
    }
}
