<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../../config.php');
require_once($CFG->libdir.'/adminlib.php');

use aiprovider_trueagent\form\profile_form;
use aiprovider_trueagent\local\profiles;

admin_externalpage_setup('aiprovider_trueagent_profiles');
require_capability('moodle/site:config', context_system::instance());
$url = new moodle_url('/ai/provider/trueagent/profiles.php');
$id = optional_param('profileid','',PARAM_ALPHANUM);
$oldid = optional_param('id','',PARAM_ALPHANUM);
if ($id === '' && $oldid !== '') {
    redirect(new moodle_url($url,['profileid'=>$oldid]));
}
$existing = profiles::all();
if ($id !== '' && !isset($existing[$id])) {
    throw new moodle_exception('invalidrequest');
}
$record = $existing[$id] ?? null;
$form = new profile_form(new moodle_url($url,$id === '' ? [] : ['profileid'=>$id]),
    ['profileid'=>$id,'existing'=>$record !== null]);
$values = $record ? (array)$record : ['host'=>'openrouter','priority'=>10,'enabled'=>1,'purposes'=>['search']];
unset($values['key']);
$values['purposes'] = array_fill_keys($values['purposes'],1);
$form->set_data($values + ['profileid'=>$id]);
if ($form->is_cancelled()) {
    redirect(new moodle_url('/admin/settings.php',['section'=>'aiprovider_trueagent']));
}
$error = '';
if ($data = $form->get_data()) {
    require_sesskey();
    $key = trim($data->apikey ?? '') ?: ($record->key ?? '');
    $target = $id ?: 'p'.bin2hex(random_bytes(12));
    $saved = [
        'label'=>trim($data->label), 'host'=>$data->host,
        'account'=>$data->host === 'cloudflare' ? $data->account : '',
        'model'=>trim($data->model),'priority'=>(int)($data->priority ?? 10),
        'enabled'=>!empty($data->enabled),
        'purposes'=>array_values(array_intersect(array_keys(profiles::PURPOSES),
            array_keys(array_filter((array)$data->purposes)))),
        'key'=>$key,
    ];
    if (set_config('profile_'.$target,json_encode($saved,JSON_THROW_ON_ERROR),profiles::COMPONENT)) {
        redirect(new moodle_url($url,['profileid'=>$target]),'Profile saved.',null,\core\output\notification::NOTIFY_SUCCESS);
    }
    $error = 'Moodle could not save this profile. Your earlier profiles are unchanged.';
}
echo $OUTPUT->header(), '<div class="container-fluid" style="max-width:57rem"><h2>API keys and models</h2>',
    '<p>Add a profile for each key or model. Moodle uses the enabled profile with the lowest priority number for each action.</p>',
    html_writer::link($url,'Add a profile',['class'=>'btn btn-secondary mb-3']);
if ($error) {
    echo $OUTPUT->notification(s($error),'error');
}
echo '<ul class="list-group mb-4">';
foreach ($existing as $profileid=>$profile) {
    echo '<li class="list-group-item">',html_writer::link(new moodle_url($url,['profileid'=>$profileid]),s($profile->label)),
        ' · ',s(profiles::HOSTS[$profile->host]),' · ',s($profile->model),$profile->enabled?'':' (disabled)','</li>';
}
echo '</ul><h3>',$id?'Edit profile':'New profile','</h3>';
$form->display();
echo '</div>',$OUTPUT->footer();
