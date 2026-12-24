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
 * Shows the image of a certificate to its owner or to staff.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_certimagegen\local\certificate_image;

require('../../config.php');

// Never serve certificate images to anonymous visitors or auto-logged-in guests.
require_login(null, false);

$issueid = required_param('issueid', PARAM_INT);
$issue = $DB->get_record('customcert_issues', ['id' => $issueid], '*', MUST_EXIST);

// Only the certificate owner, or someone allowed to see the issue report, may continue.
if ((int)$issue->userid !== (int)$USER->id) {
    $cm = get_coursemodule_from_instance('customcert', $issue->customcertid, 0, false, MUST_EXIST);
    $context = context_module::instance($cm->id);
    if (!is_siteadmin() && !has_capability('mod/customcert:viewreport', $context)) {
        http_response_code(403);
        exit;
    }
}

if ($file = certificate_image::get_file($issue->code)) {
    send_stored_file($file, 0, 0, false);
}

// Not ready yet: queue it once. The page keeps asking until the image loads.
certificate_image::queue($issue->id);
http_response_code(404);
