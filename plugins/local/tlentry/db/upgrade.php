<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

/** Plugin upgrade steps. */
function xmldb_local_tlentry_upgrade(int $oldversion): bool {
    if ($oldversion < 2026120300) {
        if (get_config('local_tlentry', 'autoimportenabled') === false) {
            set_config('autoimportenabled', 1, 'local_tlentry');
        }
        if (!get_config('local_tlentry', 'importdomain')) {
            set_config('importdomain', 'truelearners.org', 'local_tlentry');
        }
        \core\task\manager::queue_adhoc_task(new \local_tlentry\task\auto_import_accounts());
        upgrade_plugin_savepoint(true, 2026120300, 'local', 'tlentry');
    }
    if ($oldversion < 2026120301) {
        // Moodle will reload the corrected scheduled task definition.
        upgrade_plugin_savepoint(true, 2026120301, 'local', 'tlentry');
    }
    return true;
}
