<?php
// This file is part of Moodle - http://moodle.org/
namespace local_tlentry\task;

defined('MOODLE_INTERNAL') || die();

/**
 * Daily retry for automatic Clerk account provisioning.
 *
 * @package local_tlentry
 */
class daily_import_accounts extends \core\task\scheduled_task {
    /** Return the task name. */
    public function get_name(): string {
        return get_string('taskdailyimportaccounts', 'local_tlentry');
    }

    /** Run the shared importer. */
    public function execute(): void {
        $task = new auto_import_accounts();
        $task->execute();
    }
}
