<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

/** Queue first-install Clerk provisioning; the task waits until a secret is configured. */
function xmldb_local_tlentry_install(): void {
    set_config('autoimportenabled', 1, 'local_tlentry');
    set_config('importdomain', 'truelearners.org', 'local_tlentry');
    \core\task\manager::queue_adhoc_task(new \local_tlentry\task\auto_import_accounts());
}
