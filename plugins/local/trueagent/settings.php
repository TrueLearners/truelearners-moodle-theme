<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig) {
    $section = new admin_settingpage('local_trueagent', get_string('pluginname','local_trueagent'));
    if ($ADMIN->fulltree) {
        $section->add(new admin_setting_configcheckbox('local_trueagent/mcp_enabled', 'Enable Moodle MCP',
            'Requires the dedicated restricted Moodle service and its token.', 0));
        $section->add(new admin_setting_configtextarea('local_trueagent/agent_notes', 'Approved reference notes',
            'Site administrators can send this text to the AI provider they select.', '', PARAM_TEXT));
        $section->add(new admin_setting_configstoredfile('local_trueagent/agent_files', 'Approved reference files',
            'UTF-8 text files approved for external AI processing.', 'agentfiles', 0,
            ['maxfiles'=>5,'maxbytes'=>16384,'accepted_types'=>['.txt']]));
    }
    $ADMIN->add('localplugins',$section);
}
