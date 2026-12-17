<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig) {
    $settings = new \core_ai\admin\admin_settingspage_provider('aiprovider_trueagent',
        new lang_string('pluginname','aiprovider_trueagent'), 'moodle/site:config', true);
    $settings->add(new admin_setting_heading('aiprovider_trueagent/manage', get_string('profiles','aiprovider_trueagent'),
        html_writer::link(new moodle_url('/ai/provider/trueagent/profiles.php'), 'Manage API keys and models')));
    $ADMIN->add('root', new admin_externalpage('aiprovider_trueagent_profiles', 'TrueAgent model profiles',
        new moodle_url('/ai/provider/trueagent/profiles.php'), 'moodle/site:config', true));
}
