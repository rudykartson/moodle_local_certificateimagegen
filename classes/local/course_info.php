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
 * Course name and picture shown next to a certificate.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_certimagegen\local;

use context_course;
use moodle_url;
use stdClass;

/**
 * Helpers shared by the certificate pages.
 */
class course_info {
    /**
     * Ids of the courses set to show the section name instead of the course name.
     *
     * @return int[]
     */
    public static function section_name_courses(): array {
        $setting = (string)get_config('local_certimagegen', 'allowSectionCertificates');
        return array_values(array_filter(array_map('intval', explode(',', $setting))));
    }

    /**
     * Course or section name for a certificate, ready for output.
     *
     * @param stdClass $course
     * @param int $sectionid
     * @return string
     */
    public static function label(stdClass $course, int $sectionid): string {
        global $DB;

        $name = $course->fullname;
        if (in_array((int)$course->id, self::section_name_courses(), true)) {
            $name = $DB->get_field('course_sections', 'name', ['id' => $sectionid]) ?: $name;
        }
        return format_string($name, true, ['context' => context_course::instance($course->id)]);
    }

    /**
     * Course picture, or a generated pattern if there is none.
     *
     * @param stdClass $course
     * @return string
     */
    public static function image_url(stdClass $course): string {
        foreach ((new \core_course_list_element($course))->get_course_overviewfiles() as $file) {
            if ($file->is_valid_image()) {
                return moodle_url::make_pluginfile_url(
                    $file->get_contextid(),
                    $file->get_component(),
                    $file->get_filearea(),
                    null,
                    $file->get_filepath(),
                    $file->get_filename()
                )->out(false);
            }
        }
        $colours = ['#81ecec', '#74b9ff', '#a29bfe', '#dfe6e9', '#00b894', '#0984e3', '#b2bec3', '#fdcb6e', '#fd79a8', '#6c5ce7'];
        $pattern = new \core_geopattern();
        $pattern->setColor($colours[$course->id % 10]);
        $pattern->patternbyid($course->id);
        return $pattern->datauri();
    }

    /**
     * Picture used on a certificate design, as a preview while the real image is not available.
     *
     * @param int $templateid
     * @return string Empty if the design has no picture.
     */
    public static function design_preview_url(int $templateid): string {
        global $DB;

        $elements = $DB->get_records_sql(
            "SELECT ce.id, ce.data
               FROM {customcert_pages} cp
               JOIN {customcert_elements} ce ON ce.pageid = cp.id
              WHERE cp.templateid = :templateid AND ce.element IN ('bgimage', 'image')
           ORDER BY ce.element, cp.sequence, ce.sequence",
            ['templateid' => $templateid]
        );
        foreach ($elements as $element) {
            $data = json_decode((string)$element->data);
            if (!empty($data->contextid) && !empty($data->filename)) {
                return moodle_url::make_pluginfile_url(
                    (int)$data->contextid,
                    'mod_customcert',
                    $data->filearea ?? 'image',
                    (int)($data->itemid ?? 0),
                    $data->filepath ?? '/',
                    $data->filename
                )->out(false);
            }
        }
        return '';
    }
}
