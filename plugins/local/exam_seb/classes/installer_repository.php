<?php
// This file is part of Moodle - http://moodle.org/

namespace local_exam_seb;

defined('MOODLE_INTERNAL') || die();

/**
 * Access to the single SEB installer managed in the plugin settings.
 */
final class installer_repository {
    /**
     * Return the configured installer, if it exists.
     */
    public static function get_file(): ?\stored_file {
        $filename = (string) get_config('local_exam_seb', 'installer');
        if ($filename !== approved_installer::FILENAME) {
            return null;
        }

        $file = get_file_storage()->get_file(
            \context_system::instance()->id,
            'local_exam_seb',
            'installer',
            0,
            '/',
            $filename,
        );

        if (!$file || $file->is_directory()) {
            return null;
        }

        // Moodle's content hash is SHA-1 of the exact bytes stored in File API.
        if (!hash_equals(approved_installer::SHA1, $file->get_contenthash())
                || (int) $file->get_filesize() !== approved_installer::FILESIZE) {
            return null;
        }

        return $file;
    }
}
