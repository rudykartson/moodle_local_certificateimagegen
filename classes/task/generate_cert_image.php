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
 * Creates the image of one issued certificate.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_certimagegen\task;

use local_certimagegen\local\certificate_image;

/**
 * Adhoc task. Throws on failure so that Moodle retries it and shows it in the task reports.
 */
class generate_cert_image extends \core\task\adhoc_task {
    /**
     * Create the image.
     */
    public function execute() {
        global $DB;

        $data = $this->get_custom_data();
        $issue = $DB->get_record('customcert_issues', ['id' => $data->issueid ?? 0]);
        if (!$issue || (string)$issue->code === '') {
            return;
        }
        if (empty($data->replace) && certificate_image::get_file($issue->code)) {
            return;
        }
        certificate_image::generate($issue);
    }
}
