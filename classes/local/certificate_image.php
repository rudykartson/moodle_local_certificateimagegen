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
 * Creates, finds and deletes the stored images of issued certificates.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_certimagegen\local;

use context_system;
use moodle_url;
use stdClass;
use stored_file;

/**
 * Single place for everything that touches a certificate image.
 */
class certificate_image {
    /** @var string File component. */
    const COMPONENT = 'local_certimagegen';

    /** @var string File area. */
    const FILEAREA = 'content';

    /**
     * Image file name for a certificate code.
     *
     * @param string $code
     * @return string
     */
    public static function filename(string $code): string {
        return 'certimage_' . $code . '.jpg';
    }

    /**
     * Get the certificate code back from an image file name.
     *
     * @param string $filename
     * @return string|null
     */
    public static function code_from_filename(string $filename): ?string {
        return preg_match('/^certimage_(.+)\.jpg$/', $filename, $matches) ? $matches[1] : null;
    }

    /**
     * Get the stored image, if there is one.
     *
     * @param string $code
     * @return stored_file|null
     */
    public static function get_file(string $code): ?stored_file {
        $file = get_file_storage()->get_file(
            context_system::instance()->id,
            self::COMPONENT,
            self::FILEAREA,
            0,
            '/',
            self::filename($code)
        );
        return $file ?: null;
    }

    /**
     * Public URL of the image. Knowing the code is what grants access.
     *
     * @param string $code
     * @param bool $forcedownload
     * @return moodle_url
     */
    public static function get_url(string $code, bool $forcedownload = false): moodle_url {
        return moodle_url::make_pluginfile_url(
            context_system::instance()->id,
            self::COMPONENT,
            self::FILEAREA,
            0,
            '/',
            self::filename($code),
            $forcedownload
        );
    }

    /**
     * Delete the image of one certificate.
     *
     * @param string $code
     */
    public static function delete(string $code): void {
        if ($file = self::get_file($code)) {
            $file->delete();
        }
    }

    /**
     * Queue the image to be created in the background. Does nothing if the same task is already waiting.
     *
     * @param int $issueid
     * @param bool $replace Recreate the image even if there is one.
     */
    public static function queue(int $issueid, bool $replace = false): void {
        $task = new \local_certimagegen\task\generate_cert_image();
        $data = ['issueid' => $issueid];
        if ($replace) {
            $data['replace'] = true;
        }
        $task->set_custom_data((object)$data);
        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * Find the pdftoppm program.
     *
     * @return string|null Full path, or null if it is not available.
     */
    public static function pdftoppm_path(): ?string {
        global $CFG;

        if (!empty($CFG->pathtopdftoppm) && is_executable($CFG->pathtopdftoppm)) {
            return $CFG->pathtopdftoppm;
        }
        $path = trim((string)shell_exec('command -v pdftoppm 2>/dev/null'));
        return $path === '' ? null : $path;
    }

    /**
     * Create the image of an issued certificate. An existing image stays in place until the new one is ready.
     *
     * @param stdClass $issue Record from customcert_issues.
     * @return bool False if the certificate it belongs to no longer exists.
     */
    public static function generate(stdClass $issue): bool {
        global $DB;

        $customcert = $DB->get_record('customcert', ['id' => $issue->customcertid]);
        $template = $customcert ? $DB->get_record('customcert_templates', ['id' => $customcert->templateid]) : false;
        $userexists = $DB->record_exists('user', ['id' => $issue->userid, 'deleted' => 0]);
        if (!$template || !$userexists) {
            return false;
        }

        $pdftoppm = self::pdftoppm_path();
        if ($pdftoppm === null) {
            throw new \moodle_exception('pdftoppm_missing', 'local_certimagegen');
        }

        $dir = make_request_directory();
        $pdfpath = $dir . '/certificate.pdf';
        $pdf = self::render_pdf($template, $issue);
        if ($pdf === '') {
            throw new \moodle_exception('generationfailed', 'local_certimagegen', '', $issue->id, 'Empty PDF');
        }
        file_put_contents($pdfpath, $pdf);

        $command = escapeshellarg($pdftoppm) . ' -jpeg -r 150 -f 1 -singlefile '
            . escapeshellarg($pdfpath) . ' ' . escapeshellarg($dir . '/certificate') . ' 2>&1';
        exec($command, $output, $status);
        $imagepath = $dir . '/certificate.jpg';
        if ($status !== 0 || !is_file($imagepath)) {
            throw new \moodle_exception(
                'generationfailed',
                'local_certimagegen',
                '',
                $issue->id,
                "pdftoppm exit code $status: " . implode("\n", $output)
            );
        }

        self::delete($issue->code);
        get_file_storage()->create_file_from_pathname([
            'contextid' => context_system::instance()->id,
            'component' => self::COMPONENT,
            'filearea' => self::FILEAREA,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => self::filename($issue->code),
            'userid' => $issue->userid,
        ], $imagepath);
        return true;
    }

    /**
     * Get the real (not preview) PDF of a certificate as a string.
     *
     * @param stdClass $template Record from customcert_templates.
     * @param stdClass $issue Record from customcert_issues.
     * @return string
     */
    private static function render_pdf(stdClass $template, stdClass $issue): string {
        if (class_exists('\mod_customcert\service\pdf_generation_service')) {
            // Custom certificate for Moodle 5.2 and later.
            return (string)\mod_customcert\service\pdf_generation_service::create()->generate_pdf(
                \mod_customcert\template::from_record($template),
                false,
                (int)$issue->userid,
                true,
                false,
                (int)$issue->id
            );
        }
        return (string)(new \mod_customcert\template($template))->generate_pdf(false, (int)$issue->userid, true);
    }
}
