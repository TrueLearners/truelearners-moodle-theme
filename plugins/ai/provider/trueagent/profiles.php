<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../../config.php');
require_once($CFG->libdir.'/adminlib.php');

use aiprovider_trueagent\local\profiles;

admin_externalpage_setup('aiprovider_trueagent_profiles');
require_capability('moodle/site:config', context_system::instance());
$url = new moodle_url('/ai/provider/trueagent/profiles.php');
$id = optional_param('id', '', PARAM_ALPHANUM);
$existing = profiles::all();
if ($id !== '' && !isset($existing[$id])) {
    throw new moodle_exception('invalidrequest');
}
$record = $existing[$id] ?? (object)['label'=>'','host'=>'cloudflare','account'=>'','model'=>'',
    'priority'=>10,'enabled'=>true,'purposes'=>[]];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    if ($id && optional_param('remove', 0, PARAM_BOOL)) {
        unset_config('profile_'.$id, profiles::COMPONENT);
        redirect($url);
    }
    $key = trim((string)optional_param('apikey','',PARAM_RAW_TRIMMED));
    $key = $key !== '' ? $key : ($record->key ?? '');
    $record = (object)[
        'label'=>required_param('label', PARAM_TEXT), 'host'=>required_param('host', PARAM_ALPHA),
        'account'=>optional_param('account','',PARAM_ALPHANUM), 'model'=>required_param('model', PARAM_TEXT),
        'priority'=>required_param('priority', PARAM_INT), 'enabled'=>optional_param('enabled',0,PARAM_BOOL),
        'purposes'=>array_values(array_intersect(array_keys(profiles::PURPOSES),
            optional_param_array('purposes',[],PARAM_ALPHANUMEXT))), 'key'=>$key,
    ];
    if (!isset(profiles::HOSTS[$record->host]) || trim($record->label)==='' || trim($record->model)==='' ||
            !preg_match('/^[!-~]{5,4096}$/D',$key) || !$record->purposes ||
            (in_array('generate_image',$record->purposes,true) && $record->host!=='openai') ||
            ($record->host==='cloudflare' && !preg_match('/^[a-f0-9]{32}$/iD',$record->account))) {
        $error = 'Enter a name, model, valid key and usage. Image generation requires OpenAI. Cloudflare requires its 32-character account ID.';
    } else {
        $id = $id ?: 'p'.bin2hex(random_bytes(12));
        set_config('profile_'.$id, json_encode($record, JSON_THROW_ON_ERROR), profiles::COMPONENT);
        redirect($url);
    }
}
echo $OUTPUT->header(), '<div class="container-fluid" style="max-width:57rem"><h2>API keys and models</h2>',
    '<p>Create a profile for each model, key or use. Lower priority numbers take precedence for Moodle AI actions.</p>';
if ($error) { echo $OUTPUT->notification(s($error), 'error'); }
echo '<ul class="list-group mb-4">';
foreach ($existing as $profileid=>$profile) {
    echo '<li class="list-group-item">',html_writer::link(new moodle_url($url,['id'=>$profileid]),s($profile->label)),
        ' · ',s(profiles::HOSTS[$profile->host]),' · ',s($profile->model),$profile->enabled?'':' (disabled)','</li>';
}
echo '</ul><h3>', $id ? 'Edit profile' : 'Add a profile', '</h3><form method="post" action="',$url->out(),'">',
    '<input type="hidden" name="sesskey" value="',sesskey(),'"><input type="hidden" name="id" value="',s($id),'">';
foreach (['label'=>'Profile name','model'=>'Model ID','account'=>'Cloudflare account ID','priority'=>'Priority'] as $field=>$caption) {
    echo '<div class="mb-3"><label for="p-',$field,'">',$caption,'</label><input class="form-control" id="p-',
        $field,'" name="',$field,'" value="',s($record->$field),'"></div>';
}
echo '<div class="mb-3"><label for="p-host">Provider</label>',
    html_writer::select(profiles::HOSTS,'host',$record->host,false,['id'=>'p-host','class'=>'form-control']),'</div>',
    '<div class="mb-3"><label for="p-key">API key</label><input class="form-control" id="p-key" name="apikey" type="password" autocomplete="new-password">',
    $id ? '<small>Leave blank to keep the saved key.</small>' : '', '</div><fieldset><legend>Use for</legend>';
foreach (profiles::PURPOSES as $purpose=>$label) {
    echo '<label class="d-block"><input type="checkbox" name="purposes[]" value="',$purpose,'"',
        in_array($purpose,$record->purposes,true)?' checked':'','> ',s($label),'</label>';
}
echo '</fieldset><label class="d-block"><input type="checkbox" name="enabled" value="1"',
    $record->enabled?' checked':'','> Enabled</label><button class="btn btn-primary">Save profile</button> ';
if ($id) {
    echo html_writer::link($url,'Add another profile',['class'=>'btn btn-secondary']);
}
echo '</form></div>',$OUTPUT->footer();
