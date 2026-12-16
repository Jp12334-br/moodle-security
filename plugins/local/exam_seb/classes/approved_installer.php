<?php
// This file is part of Moodle - http://moodle.org/

namespace local_exam_seb;

defined('MOODLE_INTERNAL') || die();

/**
 * Immutable identity of the Windows installer approved for Moodle Security.
 */
final class approved_installer {
    public const VERSION = '3.10.2.920';
    public const FILENAME = 'SEB_3.10.2.920_SetupBundle.exe';
    public const FILESIZE = 378974944;
    public const SHA1 = '4a469df816d22b4a85ff98adc0a6449ab3a5948a';
    public const SHA256 = '45e463ff49dcc39d6bb48cde3749ab7fa31d502f7dd271e9a86b04a8948893f9';
    public const SIGNER = 'ETH Zurich';
    public const DOWNLOAD_URL =
        'https://github.com/SafeExamBrowser/seb-win-refactoring/releases/download/v3.10.2/' . self::FILENAME;
}
