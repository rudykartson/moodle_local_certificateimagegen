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
 * Library functions.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_certimagegen\local\certificate_image;

/**
 * Serves the plugin files.
 *
 * Certificate images are public on purpose: the share link has to work for people without an account.
 * They can only be reached with the random certificate code, and only while the certificate exists.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args Item id, path and file name.
 * @param bool $forcedownload
 * @param array $options
 * @return bool False if the file is not found. Does not return otherwise.
 */
function local_certimagegen_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB;

    if ($context->contextlevel != CONTEXT_SYSTEM || !in_array($filearea, ['content', 'defaultcertimage'], true)) {
        return false;
    }

    $itemid = (int)array_shift($args);
    $filename = (string)array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    if ($filearea === certificate_image::FILEAREA) {
        $code = certificate_image::code_from_filename($filename);
        if ($code === null || !$DB->record_exists('customcert_issues', ['code' => $code])) {
            return false;
        }
    }

    $file = get_file_storage()->get_file($context->id, 'local_certimagegen', $filearea, $itemid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, 0, 0, $forcedownload, $options);
}
