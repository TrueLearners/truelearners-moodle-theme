<?php
defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig) {
    $settings = new admin_settingpage('webservice_trueagent','TrueAgent MCP');
    $settings->add(new admin_setting_configcheckbox('webservice_trueagent/enabled','Enable MCP endpoint','',0));
    $settings->add(new admin_setting_configcheckbox('webservice_trueagent/autoclients','Automatic OAuth clients',
        'ChatGPT registers automatically from its official metadata. Other compatible clients register dynamically. Registration never signs in a user or grants roles.',1));
    $settings->add(new admin_setting_heading('webservice_trueagent/clients','Connections and discovery',
        html_writer::link(new moodle_url('/webservice/trueagent/clients.php'),'Manage OAuth clients and enable discovery routes')));
    $settings->add(new admin_setting_configtextarea('webservice_trueagent/oauthclients','Manual OAuth clients (optional)',
        'Leave empty for ChatGPT and automatic registration. Optional legacy entries: client ID | exact HTTPS redirect URL. Review, edit or disable automatically registered clients on the management page.','',PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_heading('webservice_trueagent/setup','Moodle functions',
        html_writer::link(new moodle_url('/webservice/trueagent/setup.php'),'Refresh dedicated service with all registered Moodle functions')));
    $ADMIN->add('webservices',$settings);
}
