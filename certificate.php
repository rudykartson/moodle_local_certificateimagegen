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
 * Public page of a shared certificate. No login: the random certificate code is what grants access.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_certimagegen\local\certificate_image;
use local_certimagegen\local\course_info;

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Share links have to work without an account.
require_once('../../config.php');

$code = required_param('code', PARAM_ALPHANUMEXT);

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/certimagegen/certificate.php', ['code' => $code]));
$PAGE->set_pagelayout('standard');

$issue = $code === '' ? false : $DB->get_record('customcert_issues', ['code' => $code]);
$customcert = $issue ? $DB->get_record('customcert', ['id' => $issue->customcertid]) : false;
$course = $customcert ? $DB->get_record('course', ['id' => $customcert->course]) : false;
$user = $issue ? $DB->get_record('user', ['id' => $issue->userid, 'deleted' => 0]) : false;
$cm = $customcert ? get_coursemodule_from_instance('customcert', $customcert->id, $customcert->course) : false;
if (!$course || !$user || !$cm) {
    throw new moodle_exception('certimage_not_found', 'local_certimagegen');
}

$coursecontext = context_course::instance($course->id);
$certname = format_string($customcert->name, true, ['context' => $coursecontext]);
$coursename = format_string($course->fullname, true, ['context' => $coursecontext]);
$PAGE->set_title(get_string('shared_certificate', 'local_certimagegen'));

$imageready = certificate_image::get_file($issue->code) !== null;
if (!$imageready) {
    certificate_image::queue($issue->id);
}

// Texts from the settings. The learner's name is escaped because the settings allow HTML.
$placeholders = [
    '{username}' => s($user->firstname . ' ' . $user->lastname),
    '{activityname}' => $certname,
    '{coursename}' => $coursename,
];
$getlines = function (string $setting) use ($placeholders): array {
    $text = strtr((string)get_config('local_certimagegen', $setting), $placeholders);
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), 'strlen'));
};
$headlines = $getlines('customtextheadcontent');
$heading = array_shift($headlines);
// The first line of the card text is not shown: the course name takes its place.
$cardlines = array_map(function ($line) {
    return str_replace(['<p>', '</p>'], '', $line);
}, array_slice($getlines('customtextbodycontent'), 1));

// Tags that WhatsApp, LinkedIn and others read to build the link preview. They have to be inside the page head.
$sharemessage = (string)get_config('local_certimagegen', 'shareurlmessage');
$description = trim((string)get_config('local_certimagegen', 'sharedescription'));
if ($description === '') {
    $description = get_string('sharedescription_default', 'local_certimagegen', (object)[
        'user' => $user->firstname . ' ' . $user->lastname,
        'course' => html_entity_decode($coursename, ENT_QUOTES),
    ]);
}
$metatags = [
    'og:title' => $sharemessage !== '' ? $sharemessage : html_entity_decode($certname, ENT_QUOTES),
    'og:description' => $description,
    'og:url' => $PAGE->url->out(false),
    'og:type' => 'website',
];
if ($imageready) {
    $metatags['og:image'] = certificate_image::get_url($issue->code)->out(false);
}
$logo = $PAGE->theme->setting_file_url('logo', 'logo') ?: $PAGE->theme->setting_file_url('logo_white', 'logo_white');
if ($logo) {
    $metatags['og:logo'] = (string)$logo;
}
$CFG->additionalhtmlhead = $CFG->additionalhtmlhead ?? '';
foreach ($metatags as $property => $content) {
    $CFG->additionalhtmlhead .= "\n" . html_writer::empty_tag('meta', ['property' => $property, 'content' => $content]);
}
if ($imageready) {
    $CFG->additionalhtmlhead .= "\n" . html_writer::empty_tag('meta', [
        'name' => 'twitter:card',
        'content' => 'summary_large_image',
    ]);
}

// The owner downloads the PDF. The PDF link only works for them, so other visitors get the image.
$downloadurl = '';
if ((int)$USER->id === (int)$issue->userid) {
    $downloadurl = (new moodle_url('/mod/customcert/view.php', ['id' => $cm->id, 'downloadown' => 1]))->out(false);
} else if ($imageready) {
    $downloadurl = certificate_image::get_url($issue->code, true)->out(false);
}

$summary = file_rewrite_pluginfile_urls(
    (string)$course->summary,
    'pluginfile.php',
    $coursecontext->id,
    'course',
    'summary',
    null
);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_certimagegen/certificate', [
    'heading' => $heading ?? '',
    'headlines' => $headlines,
    'cardlines' => $cardlines,
    'colorcode' => (string)get_config('local_certimagegen', 'defaultcertcolorborder'),
    'imageready' => $imageready,
    'cert_image_url' => certificate_image::get_url($issue->code)->out(false),
    'course_image_url' => course_info::image_url($course),
    'course_name' => course_info::label($course, (int)$cm->section),
    'course_summary' => format_text($summary, $course->summaryformat, ['context' => $coursecontext]),
    'downloadurl' => $downloadurl,
]);
echo $OUTPUT->footer();
