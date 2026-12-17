<?php
defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig) {
    $settings = new admin_settingpage('webservice_trueagent','TrueAgent MCP');
    $settings->add(new admin_setting_configcheckbox('webservice_trueagent/enabled','Enable MCP endpoint','',0));
    $settings->add(new admin_setting_configtextarea('webservice_trueagent/oauthclients','OAuth clients',
        'One client per line: client ID | exact HTTPS redirect URL. Register the redirect shown by your MCP client.','',PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_heading('webservice_trueagent/setup','Moodle functions',
        html_writer::link(new moodle_url('/webservice/trueagent/setup.php'),'Refresh dedicated service with all registered Moodle functions')));
    $ADMIN->add('webservices',$settings);
}
