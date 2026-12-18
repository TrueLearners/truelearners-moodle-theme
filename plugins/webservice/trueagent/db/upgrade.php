<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();
function xmldb_webservice_trueagent_upgrade($oldversion) {
    global $DB;
    if ($oldversion < 2026121807) {
        $dbman=$DB->get_manager();
        if (!$dbman->table_exists(new xmldb_table('trueagent_clerk_links'))) {
            $dbman->install_from_xmldb_file(__DIR__.'/install.xml');
        }
        upgrade_plugin_savepoint(true,2026121807,'webservice','trueagent');
    }
    return true;
}
