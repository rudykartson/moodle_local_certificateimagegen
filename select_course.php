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
 * Lets an administrator pick the courses that show the section name.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_certimagegen\local\course_info;

require_once('../../config.php');

require_login(null, false);
$context = context_system::instance();
$PAGE->set_context($context);
require_capability('moodle/site:config', $context);

$PAGE->set_url(new moodle_url('/local/certimagegen/select_course.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('selectcourse', 'local_certimagegen'));
$PAGE->set_heading(get_string('selectcourse', 'local_certimagegen'));

$courses = $DB->get_records_select('course', 'category <> 0 AND visible = 1', [], 'fullname ASC', 'id, fullname');

if (optional_param('save', false, PARAM_BOOL)) {
    require_sesskey();
    $selected = array_intersect(optional_param_array('courses', [], PARAM_INT), array_keys($courses));
    set_config('allowSectionCertificates', implode(',', $selected), 'local_certimagegen');
    redirect(
        new moodle_url('/admin/settings.php', ['section' => 'local_certimagegen']),
        get_string('changessaved'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$selected = course_info::section_name_courses();

echo $OUTPUT->header();
echo html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url->out(false)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'save', 'value' => 1]);
echo html_writer::start_div('border p-2 mb-3', ['style' => 'height: 400px; overflow-y: auto;']);
foreach ($courses as $course) {
    echo html_writer::div(html_writer::checkbox(
        'courses[]',
        $course->id,
        in_array((int)$course->id, $selected, true),
        format_string($course->fullname),
        ['id' => 'certimagegen-course-' . $course->id]
    ));
}
echo html_writer::end_div();
echo html_writer::empty_tag('input', [
    'type' => 'submit',
    'class' => 'btn btn-primary',
    'value' => get_string('savechanges'),
]);
echo html_writer::end_tag('form');
echo $OUTPUT->footer();
