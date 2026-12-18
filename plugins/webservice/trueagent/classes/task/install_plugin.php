<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace webservice_trueagent\task;
defined('MOODLE_INTERNAL') || die();
use webservice_trueagent\local\plugin_install;

final class install_plugin extends \core\task\adhoc_task {
    public function get_name() { return 'Install administrator-confirmed Moodle plugin'; }
    public function execute() {
        global $CFG,$DB;
        $data=$this->get_custom_data();
        $record=plugin_install::read($data->uploadid);
        if ($record->state!=='queued') return;
        $lock=\core\lock\lock_config::get_lock_factory('webservice_trueagent')->get_lock('plugin_deployment',0);
        if (!$lock) throw new \moodle_exception('error','error','','Another MCP plugin installation is running.');
        $stage='administrator and approval checks';
        try {
            $record=plugin_install::read($data->uploadid);
            if ($record->state!=='queued') return;
            $user=$DB->get_record('user',['id'=>$record->userid,'deleted'=>0,'suspended'=>0,'confirmed'=>1],'*',MUST_EXIST);
            if ((string)$record->userid!==(string)$this->get_userid() || !is_siteadmin($user) || $record->expires<=time()) {
                throw new \invalid_parameter_exception('Installation approval expired or its owner is no longer a site administrator.');
            }
            \core\session\manager::set_user($user);
            $stage='deployment settings';
            if (!plugin_install::allowed()) throw new \invalid_parameter_exception('Native plugin deployment has been disabled.');
            $stage='Moodle upgrade prerequisites';
            require_once($CFG->libdir.'/adminlib.php');
            require_once($CFG->libdir.'/upgradelib.php');
            require_once($CFG->libdir.'/environmentlib.php');
            if (!CLI_SCRIPT) throw new \invalid_parameter_exception('Run Moodle cron using its normal PHP CLI entry point.');
            if (!empty(get_config(null,'upgraderunning')) || moodle_needs_upgrading()) {
                throw new \invalid_parameter_exception('Complete the existing Moodle upgrade before installing another package.');
            }
            $stage='package revalidation';
            $validation=plugin_install::validate($record);
            if ($validation['component']!==$record->validation->component || (string)$validation['version']!==(string)$record->validation->version) {
                throw new \invalid_parameter_exception('Validated package identity changed.');
            }
            $stage='native file deployment';
            $record->state='installing';$record->message='Moodle cron is validating and deploying the confirmed package.';
            plugin_install::save($record);
            \core_shutdown_manager::register_function(static function() use ($record) {
                $latest=plugin_install::read($record->id);
                if ($latest->state==='installing') {
                    $latest->state='failed';$latest->message='Installation stopped before completion. Check Moodle upgrade logs and Site administration → Notifications before retrying. Files or database changes may already exist.';
                    plugin_install::save($latest);
                }
            });
            $level=ob_get_level();ob_start();
            try {
                $manager=\core_plugin_manager::instance();
                $installable=[(object)['component'=>$validation['component'],'zipfilepath'=>plugin_install::zip($record)]];
                if (!$manager->install_plugins($installable,true,true)) throw new \invalid_parameter_exception('Moodle rejected deployment of the package.');
                $stage='dependency checks';
                \core_component::reset();\core_plugin_manager::reset_caches();
                $failed=[];
                if (!\core_plugin_manager::instance()->all_plugins_ok($CFG->version,$failed,$CFG->branch)) {
                    $record->state='upgrade_blocked';$record->message='Files deployed, but native Moodle dependency checks blocked database upgrade. Open Notifications; resolve dependencies before continuing.';
                    plugin_install::save($record);return;
                }
                [$environmentok,$results]=check_moodle_environment(normalize_version($CFG->release),ENV_SELECT_RELEASE);
                if (!$environmentok) {
                    $record->state='upgrade_blocked';$record->message='Files deployed, but Moodle environment checks blocked database upgrade. Open Notifications for recovery.';
                    plugin_install::save($record);return;
                }
                $CFG->target_release=$CFG->release;
                $stage='database upgrade';
                upgrade_noncore(false);
                admin_apply_default_settings(null,false);
                upgrade_themes();upgrade_finished();
                $actual=$DB->get_field('config_plugins','value',['plugin'=>$validation['component'],'name'=>'version']);
                if ((string)$actual!==(string)$validation['version']) throw new \invalid_parameter_exception('Moodle did not record the expected installed version.');
                $record->state='installed';$record->message='Moodle deployed the package and completed its database upgrade. Installed version verified.';
                plugin_install::save($record);
                if (is_file(plugin_install::zip($record))) unlink(plugin_install::zip($record));
            } finally {while(ob_get_level()>$level) ob_end_clean();}
        } catch (\Throwable $error) {
            $record->state='failed';
            $record->message='Installation failed during '.$stage.' ('.get_class($error).', line '.$error->getLine().'). Recheck administrator status, deployment settings and pending upgrades; then inspect Moodle task/upgrade logs and Notifications. Do not assume database changes were rolled back.';
            plugin_install::save($record);
            mtrace($record->message);
        } finally {$lock->release();}
    }
}
