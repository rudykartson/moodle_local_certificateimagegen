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
 * Admin settings.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_certimagegen', new lang_string('pluginname', 'local_certimagegen'));

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_heading(
            'local_certimagegen/mainheading',
            '',
            new lang_string('pageheading', 'local_certimagegen')
        ));

        if (\local_certimagegen\local\certificate_image::pdftoppm_path() === null) {
            $settings->add(new admin_setting_heading(
                'local_certimagegen/pdftoppmwarning',
                new lang_string('pdftoppm_required', 'local_certimagegen'),
                html_writer::div(get_string('pdftoppm_missing', 'local_certimagegen'), 'alert alert-danger')
            ));
        }

        $settings->add(new admin_setting_heading(
            'local_certimagegen/headerinfo',
            new lang_string('header_instructions_title', 'local_certimagegen'),
            html_writer::div(get_string(
                'header_instructions',
                'local_certimagegen',
                (new moodle_url('/local/certimagegen/certificates.php'))->out(false)
            ), 'alert alert-info')
        ));

        $settings->add(new admin_setting_configstoredfile(
            'local_certimagegen/defaultcertimage',
            new lang_string('default_cert_image', 'local_certimagegen'),
            new lang_string('default_cert_image_desc', 'local_certimagegen'),
            'defaultcertimage',
            0,
            ['maxfiles' => 1, 'accepted_types' => ['web_image']]
        ));

        $settings->add(new admin_setting_configtext(
            'local_certimagegen/shareurlmessage',
            new lang_string('messagelabel', 'local_certimagegen'),
            new lang_string('messagedesc', 'local_certimagegen'),
            'Check this out:'
        ));

        $settings->add(new admin_setting_configtextarea(
            'local_certimagegen/sharedescription',
            new lang_string('sharedescription', 'local_certimagegen'),
            new lang_string('sharedescription_desc', 'local_certimagegen'),
            '',
            PARAM_TEXT
        ));

        $settings->add(new admin_setting_confightmleditor(
            'local_certimagegen/customtextheadcontent',
            new lang_string('customtextlabel', 'local_certimagegen'),
            new lang_string('customtextdesc', 'local_certimagegen'),
            "Masterclass Certificate of Completion - {username},\n" .
            'This certificate is proudly presented to {username} in recognition of their successful completion ' .
            'of the {activityname} activity as part of the {coursename} course.'
        ));

        $settings->add(new admin_setting_confightmleditor(
            'local_certimagegen/customtextbodycontent',
            new lang_string('customtextcardlabel', 'local_certimagegen'),
            new lang_string('customtextcarddesc', 'local_certimagegen'),
            ''
        ));

        // Only the courses picked on the separate page are listed, because a site can have thousands.
        $savedcourses = \local_certimagegen\local\course_info::section_name_courses();
        $choices = [];
        if ($savedcourses) {
            foreach ($DB->get_records_list('course', 'id', $savedcourses, 'fullname ASC', 'id, fullname') as $course) {
                $choices[$course->id] = format_string($course->fullname);
            }
        }
        $settings->add(new admin_setting_configmultiselect(
            'local_certimagegen/allowSectionCertificates',
            new lang_string('sectionCertificates', 'local_certimagegen'),
            html_writer::link(
                new moodle_url('/local/certimagegen/select_course.php'),
                get_string('selectcourseslink', 'local_certimagegen')
            ) . html_writer::empty_tag('br') . get_string('sectionCertificates_desc', 'local_certimagegen'),
            [],
            $choices ?: ['0' => get_string('notselected', 'local_certimagegen')]
        ));

        $settings->add(new admin_setting_configcolourpicker(
            'local_certimagegen/defaultcertcolorborder',
            new lang_string('default_sharecert_color', 'local_certimagegen'),
            new lang_string('default_sharecert_color_desc', 'local_certimagegen'),
            '#ffbb00'
        ));
    }

    $ADMIN->add('localplugins', $settings);
}
