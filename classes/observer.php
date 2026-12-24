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
 * Reacts to certificate events.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_certimagegen;

use local_certimagegen\local\certificate_image;

/**
 * Event observers. They only queue work, so issuing and editing certificates stays fast.
 */
class observer {
    /**
     * A certificate was issued.
     *
     * @param \mod_customcert\event\issue_created $event
     */
    public static function on_certificate_issued(\mod_customcert\event\issue_created $event) {
        certificate_image::queue((int)$event->objectid);
    }

    /**
     * A certificate design changed: recreate the image of every certificate that uses it.
     *
     * @param \mod_customcert\event\template_updated $event
     */
    public static function on_certificate_template_updated(\mod_customcert\event\template_updated $event) {
        global $DB;

        $issueids = $DB->get_fieldset_sql(
            'SELECT ci.id
               FROM {customcert_issues} ci
               JOIN {customcert} c ON c.id = ci.customcertid
              WHERE c.templateid = :templateid',
            ['templateid' => $event->objectid]
        );
        foreach ($issueids as $issueid) {
            certificate_image::queue((int)$issueid, true);
        }
    }
}
