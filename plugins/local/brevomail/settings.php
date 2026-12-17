<?php
defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig) {
 $settings=new admin_settingpage('local_brevomail','Brevo mail and contacts');
 $settings->add(new admin_setting_configpasswordunmask('local_brevomail/apikey','Brevo API key','Used only for contact synchronization.',''));
 $settings->add(new admin_setting_configcheckbox('local_brevomail/sync','Sync Moodle contacts',
     'Sends confirmed, active Moodle users to Brevo. Configure the appropriate privacy notices before enabling.',0));
 $settings->add(new admin_setting_configtext('local_brevomail/listid','Brevo contact list ID','',0,PARAM_INT));
 $settings->add(new admin_setting_heading('local_brevomail/mail','All Moodle email',
     'Set Moodle SMTP to smtp-relay.brevo.com:587 with TLS and your Brevo SMTP login and SMTP key. Moodle then sends password resets, notifications and messages through Brevo while preserving recipient preferences. The SMTP key differs from the API key.'));
 $settings->add(new admin_setting_heading('local_brevomail/apply','Apply SMTP settings',
     html_writer::link(new moodle_url('/local/brevomail/smtp.php'),'Configure Brevo SMTP for all Moodle email')));
 $ADMIN->add('localplugins',$settings);
}
