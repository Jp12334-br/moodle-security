<?php
namespace local_exam_seb\task;
defined('MOODLE_INTERNAL') || die();
final class cleanup_launches extends \core\task\scheduled_task {
    public function get_name(): string { return get_string('cleanuplaunches', 'local_exam_seb'); }
    public function execute(): void {
        global $DB;
        $DB->delete_records_select('local_exam_seb_launch', '(state = :issued AND expires <= :now) OR timecreated < :old', ['issued' => 'issued', 'now' => time(), 'old' => time() - DAYSECS]);
    }
}
