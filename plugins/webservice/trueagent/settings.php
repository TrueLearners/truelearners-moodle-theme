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
    $settings->add(new admin_setting_configtextarea('webservice_trueagent/attachmenthosts','Attachment download hosts',
        'Approved ChatGPT file-download hosts, one per line; *.example.com allows subdomains only. HTTPS/public IPv4 only; redirects and private networks are blocked. Leave empty to disable attachment downloads. Never enter keys or URLs here.',
        \webservice_trueagent\local\attachment_upload::HOSTS,PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_heading('webservice_trueagent/clerk','Optional Clerk identity',
        html_writer::link(new moodle_url('/webservice/trueagent/account.php'),'Your accounts and connections')));
    $settings->add(new admin_setting_configcheckbox('webservice_trueagent/clerk_oauth','Require Clerk OAuth for MCP',
        'Before enabling, link your account, confirm dedicated service membership and verify Clerk sign-in. Existing MCP clients must reconnect. Ordinary Moodle login remains available.',0));
    $settings->add(new admin_setting_configcheckbox('webservice_trueagent/clerk_enabled','Enable optional Clerk sign-in',
        'Moodle stays the OAuth server. Existing Moodle login remains available. Enable only after verifying this instance and frontend origin.',0));
    $settings->add(new admin_setting_configtext('webservice_trueagent/clerk_key','Clerk publishable key',
        'Public browser key for the TrueAgent MCP app. Never enter a secret key.',
        'pk_live_Y2xlcmsubWNwLnRydWVsZWFybmVycy5vcmck',PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_configtext('webservice_trueagent/clerk_issuer','Clerk session issuer',
        'Exact HTTPS Frontend API origin. JWKS is fetched only from this configured issuer at /.well-known/jwks.json.',
        'https://clerk.mcp.truelearners.org',PARAM_URL));
    $settings->add(new admin_setting_configtextarea('webservice_trueagent/clerk_parties','Clerk authorized frontend origins',
        'One exact origin per line. Empty uses this Moodle site origin. No roles are read from Clerk claims.',
        '',PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_heading('webservice_trueagent/setup','Moodle functions',
        html_writer::link(new moodle_url('/webservice/trueagent/setup.php'),'Refresh dedicated service with all registered Moodle functions')));
    $ADMIN->add('webservices',$settings);
}
