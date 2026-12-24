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
 * Lists the certificates and badges of the current user.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_certimagegen\local\certificate_image;
use local_certimagegen\local\course_info;

require_once('../../config.php');
require_once($CFG->libdir . '/badgeslib.php');

require_login(null, false);

const LOCAL_CERTIMAGEGEN_PERPAGE = 4;

$issuedpage = max(0, optional_param('issuedpage', 0, PARAM_INT));
$lockedpage = max(0, optional_param('lockedpage', 0, PARAM_INT));

$contextsystem = context_system::instance();
$PAGE->set_context($contextsystem);
$PAGE->set_url(new moodle_url('/local/certimagegen/certificates.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('my_certificate', 'local_certimagegen'));
$PAGE->set_heading(format_string($SITE->fullname));

if (is_siteadmin() && certificate_image::pdftoppm_path() === null) {
    \core\notification::error(get_string('pdftoppm_missing', 'local_certimagegen'));
}

// Default preview image.
$defaultpreview = '';
$files = get_file_storage()->get_area_files(
    $contextsystem->id,
    'local_certimagegen',
    'defaultcertimage',
    0,
    'itemid, filepath, filename',
    false
);
if ($file = reset($files)) {
    $defaultpreview = moodle_url::make_pluginfile_url(
        $file->get_contextid(),
        $file->get_component(),
        $file->get_filearea(),
        $file->get_itemid(),
        $file->get_filepath(),
        $file->get_filename()
    )->out(false);
}

// Certificates the user has. Those of deleted activities are left out.
$issued = [];
$issuedcertids = [];
foreach ($DB->get_records('customcert_issues', ['userid' => $USER->id], 'timecreated DESC, id DESC') as $issue) {
    $issuedcertids[$issue->customcertid] = true;
    if ($cm = get_coursemodule_from_instance('customcert', $issue->customcertid)) {
        $issued[] = [$issue, $cm];
    }
}
$issuedcerts = [];
foreach (array_slice($issued, $issuedpage * LOCAL_CERTIMAGEGEN_PERPAGE, LOCAL_CERTIMAGEGEN_PERPAGE) as [$issue, $cm]) {
    $customcert = $DB->get_record('customcert', ['id' => $issue->customcertid], '*', MUST_EXIST);
    $issuedcerts[] = [
        'cmid' => (int)$cm->id,
        'issueid' => (int)$issue->id,
        'courseid' => (int)$cm->course,
        'preview_image' => course_info::design_preview_url((int)$customcert->templateid) ?: $defaultpreview,
        'issued_image' => (new moodle_url('/local/certimagegen/image.php', ['issueid' => $issue->id]))->out(false),
        'course_label' => course_info::label(get_course($cm->course), (int)$cm->section),
        'cert_title' => format_string($customcert->name),
        'download_url' => (new moodle_url('/mod/customcert/view.php', ['id' => $cm->id, 'downloadown' => 1]))->out(false),
        'share_url' => (new moodle_url('/local/certimagegen/certificate.php', ['code' => $issue->code]))->out(false),
    ];
}

// Certificates the user can get but has not downloaded yet.
$locked = [];
foreach (enrol_get_my_courses() as $course) {
    foreach (get_fast_modinfo($course)->get_instances_of('customcert') as $cm) {
        if ($cm->uservisible && !isset($issuedcertids[$cm->instance])) {
            $information = '';
            if ((new \core_availability\info_module($cm))->is_available($information, false, $USER->id)) {
                $locked[] = $cm;
            }
        }
    }
}
$lockedcerts = [];
foreach (array_slice($locked, $lockedpage * LOCAL_CERTIMAGEGEN_PERPAGE, LOCAL_CERTIMAGEGEN_PERPAGE) as $cm) {
    $templateid = (int)$DB->get_field('customcert', 'templateid', ['id' => $cm->instance], MUST_EXIST);
    $lockedcerts[] = [
        'cmid' => (int)$cm->id,
        'courseid' => (int)$cm->course,
        'module_name' => $cm->get_formatted_name(),
        'course_label' => course_info::label(get_course($cm->course), (int)$cm->section),
        'preview_img_url' => course_info::design_preview_url($templateid) ?: $defaultpreview,
        'download_url' => (new moodle_url('/mod/customcert/view.php', ['id' => $cm->id, 'downloadown' => 1]))->out(false),
    ];
}

// Badges.
$badges = [];
if (!empty($CFG->enablebadges)) {
    foreach ($DB->get_records('badge_issued', ['userid' => $USER->id], 'dateissued DESC') as $issuedbadge) {
        $badge = $DB->get_record('badge', ['id' => $issuedbadge->badgeid]);
        $badgecontext = $contextsystem;
        if ($badge && $badge->type == BADGE_TYPE_COURSE) {
            $badgecontext = context_course::instance($badge->courseid, IGNORE_MISSING);
        }
        if (!$badge || !$badgecontext) {
            continue;
        }
        $badges[] = [
            'name' => format_string($badge->name),
            'image_url' => moodle_url::make_pluginfile_url(
                $badgecontext->id,
                'badges',
                'badgeimage',
                $badge->id,
                '/',
                'f3',
                false
            )->out(false),
        ];
    }
}

$PAGE->requires->js_call_amd('local_certimagegen/share', 'init');

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_certimagegen/certificates', [
    'wwwroot' => $CFG->wwwroot,
    'share_message' => (string)get_config('local_certimagegen', 'shareurlmessage'),
    'issuedcerts' => $issuedcerts,
    'issued_pagingbar' => $OUTPUT->paging_bar(
        count($issued),
        $issuedpage,
        LOCAL_CERTIMAGEGEN_PERPAGE,
        new moodle_url($PAGE->url, ['lockedpage' => $lockedpage]),
        'issuedpage'
    ),
    'lockedcerts' => $lockedcerts,
    'locked_pagingbar' => $OUTPUT->paging_bar(
        count($locked),
        $lockedpage,
        LOCAL_CERTIMAGEGEN_PERPAGE,
        new moodle_url($PAGE->url, ['issuedpage' => $issuedpage]),
        'lockedpage'
    ),
    'hasbadges' => !empty($badges),
    'badge_count_padded' => sprintf('%02d', count($badges)),
    'badges' => $badges,
]);
echo $OUTPUT->footer();
