<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../config.php');
require_once($CFG->libdir.'/adminlib.php');
require_once($CFG->dirroot.'/admin/tool/installaddon/classes/installer.php');
require_login();
require_capability('moodle/site:config',context_system::instance());
if (!is_siteadmin() || !empty($CFG->disableupdateautodeploy) || !empty($CFG->disableonclickaddoninstall)) {
    throw new moodle_exception('nopermissions','error','','Plugin installation');
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/trueagent/install.php');
$PAGE->set_title('Install a plugin');
$PAGE->set_heading('Install a plugin');
$form=new \local_trueagent\form\install_form();
if ($form->is_cancelled()) redirect(new moodle_url('/'));
$error='';
if ($form->get_data()) {
    require_sesskey();
    $installer=tool_installaddon_installer::instance();
    $storage=$installer->make_installfromzip_storage();
    $zip=$storage.'/plugin.zip';
    if (!$form->save_file('zipfile',$zip)) throw new moodle_exception('error');
    $component=$installer->detect_plugin_component($zip);
    if (!$component || !\core_plugin_manager::instance()->get_plugin_zip_root_dir($zip)) {
        $error='The ZIP does not contain a recognizable Moodle plugin. Upload a package with version.php and a component name.';
        remove_dir($storage);
    } else {
        redirect(new moodle_url('/admin/tool/installaddon/index.php',[
            'installzipcomponent'=>$component,'installzipstorage'=>basename($storage),'sesskey'=>sesskey()]));
    }
}
echo $OUTPUT->header(),'<p>Upload a Moodle plugin ZIP. Moodle checks its package, dependencies and writable folders, then asks you to confirm installation and run the upgrade.</p>';
if ($error) echo $OUTPUT->notification(s($error),'error');
$form->display();
echo $OUTPUT->footer();
