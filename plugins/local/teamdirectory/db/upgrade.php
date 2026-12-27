<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_teamdirectory_upgrade($oldversion) {
    global $DB; // Moodle's database handle must be imported into this function scope.
    if ($oldversion < 2026082301) {
        upgrade_plugin_savepoint(true, 2026082301, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026082302) {
        // 1.0.2 switches board images from URL settings to Moodle File API storage.
        // Existing image URLs remain harmless legacy settings, but newly uploaded
        // images take precedence on the public page.
        upgrade_plugin_savepoint(true, 2026082302, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026082303) {
        // 1.0.3: make the Meet the Team link appear in Moodle's primary navigation
        // and migrate the default footer credit to TrueLearners.
        set_config('showinnavigation', 1, 'local_teamdirectory');
        $footercredit = get_config('local_teamdirectory', 'footercredit');
        if ($footercredit === '' || $footercredit === '© 2026 · Your Organization') {
            set_config('footercredit', 'TrueLearners', 'local_teamdirectory');
        }
        upgrade_plugin_savepoint(true, 2026082303, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026082304) {
        // 1.0.4: fix the Moodle 4.5 primary navigation hook method name.
        upgrade_plugin_savepoint(true, 2026082304, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026082305) {
        // 1.0.5: add a public visibility switch and make cohort lookup robust
        // for cohorts that are hidden from normal cohort listings.
        if (get_config('local_teamdirectory', 'pageenabled') === false ||
                get_config('local_teamdirectory', 'pageenabled') === '') {
            set_config('pageenabled', 1, 'local_teamdirectory');
        }
        upgrade_plugin_savepoint(true, 2026082305, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026082306) {
        // 1.0.6: improve cohort diagnostics/lookup and refresh the warmer yellow-orange theme.
        upgrade_plugin_savepoint(true, 2026082306, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026082307) {
        // 1.0.7: improve the public page presentation and remove the duplicate
        // Moodle page heading/container framing around the custom design.
        upgrade_plugin_savepoint(true, 2026082307, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026082308) {
        // 1.0.8: fix board-image file-area sizing and soften the public palette.
        upgrade_plugin_savepoint(true, 2026082308, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026082309) {
        // 1.0.9: rename the tutor-facing section to Staff and add manual staff slots.
        upgrade_plugin_savepoint(true, 2026082309, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026082310) {
        // 1.0.10: replace the fixed 10 manual staff slots with a real unlimited staff table.
        $dbman = $DB->get_manager();
        $table = new xmldb_table('local_teamdirectory_staff');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
            $table->add_field('roleclass', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
            $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('sortorder', XMLDB_INDEX_NOTUNIQUE, ['sortorder']);
            $dbman->create_table($table);
        }
        // Migrate any populated 1.0.9 slots so an upgrade does not lose staff.
        $max = (int)$DB->get_field_sql('SELECT COALESCE(MAX(sortorder), 0) FROM {local_teamdirectory_staff}');
        for ($i = 1; $i <= 10; $i++) {
            $name = trim((string)get_config('local_teamdirectory', 'staff'.$i.'name'));
            if ($name === '') {
                continue;
            }
            $max++;
            $record = (object)[
                'name' => $name,
                'roleclass' => trim((string)get_config('local_teamdirectory', 'staff'.$i.'roleclass')),
                'sortorder' => $max,
                'timecreated' => time(),
                'timemodified' => time(),
            ];
            $newid = $DB->insert_record('local_teamdirectory_staff', $record);
            // Move the old slot's image into the new staff itemid.
            $fs = get_file_storage();
            $files = $fs->get_area_files(context_system::instance()->id, 'local_teamdirectory', 'staffimage', $i, 'id', false);
            foreach ($files as $file) {
                $filerecord = [
                    'contextid' => context_system::instance()->id,
                    'component' => 'local_teamdirectory',
                    'filearea' => 'staffimage',
                    'itemid' => $newid,
                    'filepath' => $file->get_filepath(),
                    'filename' => $file->get_filename(),
                    'userid' => $file->get_userid(),
                    'filesize' => $file->get_filesize(),
                    'mimetype' => $file->get_mimetype(),
                    'status' => $file->get_status(),
                    'source' => $file->get_source(),
                    'author' => $file->get_author(),
                    'license' => $file->get_license(),
                ];
                $fs->create_file_from_storedfile((object)$filerecord, $file);
            }
        }
        upgrade_plugin_savepoint(true, 2026082310, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026100800) {
        // 2.0.0: repair-safe upgrade release after fixing the DB manager scope.
        // Ensure the manual staff table exists even if a previous upgrade stopped partway through.
        $dbman = $DB->get_manager();
        $table = new xmldb_table('local_teamdirectory_staff');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
            $table->add_field('roleclass', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
            $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('sortorder', XMLDB_INDEX_NOTUNIQUE, ['sortorder']);
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026100800, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026100900) {
        // 2.0.1: add backend contact fields; these are plugin config values and need no schema change.
        if (get_config('local_teamdirectory', 'footercredit') === '' || get_config('local_teamdirectory', 'footercredit') === '© 2026 · Your Organization') {
            set_config('footercredit', 'TrueLearners', 'local_teamdirectory');
        }
        upgrade_plugin_savepoint(true, 2026100900, 'local', 'teamdirectory');
    }
    if ($oldversion < 2026100904) {
        // 2.1.2: role/class overrides are saved as authoritative admin values;
        // no database schema change is required.
        upgrade_plugin_savepoint(true, 2026100904, 'local', 'teamdirectory');
    }
    return true;
}
