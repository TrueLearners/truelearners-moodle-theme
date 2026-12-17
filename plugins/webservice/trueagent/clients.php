<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../config.php');
require_once($CFG->libdir.'/adminlib.php');
use webservice_trueagent\local\oauth;
require_login();
require_capability('moodle/site:config',context_system::instance());
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/webservice/trueagent/clients.php');
$PAGE->set_title('MCP connections');
$PAGE->set_heading('MCP connections');
$message='';
$edit=optional_param('edit','',PARAM_ALPHANUMEXT);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_sesskey();
    $action=required_param('action',PARAM_ALPHA);
    if ($action==='routes' || $action==='repair') {
        $file=$CFG->dirroot.'/.htaccess';
        if (is_link($file)) throw new invalid_parameter_exception('Refusing a symbolic link.');
        $stream=@fopen($file,'c+');
        if (!$stream || !flock($stream,LOCK_EX)) throw new moodle_exception('error','error','','Root .htaccess is not writable. Ask your host to add the displayed rule.');
        try {
            $before=stream_get_contents($stream);
            {
                $backup=make_writable_directory($CFG->dataroot.'/webservice_trueagent').'/htaccess-'.time().'-'.bin2hex(random_bytes(4)).'.bak';
                if (file_put_contents($backup,$before)===false) throw new moodle_exception('error','error','','Cannot save routing backup.');
                $clean=preg_replace('/# BEGIN TrueAgent OAuth discovery\R.*?# END TrueAgent OAuth discovery\R?/s','',$before);
                $after=oauth::routes()."\n".$clean;
                rewind($stream);
                if (fwrite($stream,$after)!==strlen($after) || !ftruncate($stream,strlen($after))) {
                    rewind($stream); fwrite($stream,$before); ftruncate($stream,strlen($before));
                    throw new moodle_exception('error','error','','Cannot save discovery routes.');
                }
                fflush($stream);
                $message='Discovery rules installed. The previous file was backed up in moodledata/webservice_trueagent. Test the discovery link below.';
            }
        } finally { flock($stream,LOCK_UN); fclose($stream); }
        if ($action==='repair') {
            $protocols=array_filter(array_map('trim',explode(',',$CFG->webserviceprotocols??'')));
            if (!in_array('trueagent',$protocols,true)) $protocols[]='trueagent';
            set_config('webserviceprotocols',implode(',',$protocols));
            set_config('enablewebservices',1);
            set_config('enabled',1,'webservice_trueagent');
            set_config('autoclients',1,'webservice_trueagent');
            $message.=' MCP transport, web services, protocol and automatic OAuth are enabled. Existing user roles were kept.';
        }
    } else {
        $key=required_param('clientkey',PARAM_ALPHANUMEXT);
        if (!preg_match('/^client_[a-f0-9]{64}$/D',$key)) throw new invalid_parameter_exception('Invalid client key');
        $record=json_decode((string)get_config('webservice_trueagent',$key));
        if (!$record) throw new invalid_parameter_exception('Unknown client');
        if ($action==='toggle') {
            $record->enabled=empty($record->enabled)?1:0;
        } else if ($action==='save') {
            $name=required_param('clientname',PARAM_TEXT);
            $redirects=array_values(array_filter(array_map('trim',preg_split('/\R/',required_param('redirects',PARAM_RAW_TRIMMED)))));
            if (!$redirects || count($redirects)>10 || strlen($name)>120) throw new invalid_parameter_exception('Provide a name and up to ten exact redirects.');
            foreach ($redirects as $url) if (!oauth::valid_redirect($url)) throw new invalid_parameter_exception('Redirects must be exact HTTPS URLs.');
            $record->client_name=$name;
            $record->redirect_uris=$redirects;
            $record->source='manual'; // Administrator overrides are never silently replaced by metadata refresh.
        } else throw new invalid_parameter_exception('Unknown action');
        oauth::save($record);
        redirect($PAGE->url,'Client updated. Disabling immediately blocks its OAuth tokens.');
    }
}
echo $OUTPUT->header(),'<p>',s($message),'</p><h2>Automatic registration</h2><p>Leave Manual OAuth clients empty. Each person connects through Moodle login and explicitly authorizes their own account. Registering an application does not grant access. Disable a client below to block its issued OAuth tokens.</p>';
if ($edit) {
    $record=json_decode((string)get_config('webservice_trueagent',$edit));
    if ($record && preg_match('/^client_[a-f0-9]{64}$/D',$edit)) {
        echo '<form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'">',
            '<input type="hidden" name="action" value="save"><input type="hidden" name="clientkey" value="',s($edit),'">',
            '<p><label>Application name <input name="clientname" maxlength="120" value="',s($record->client_name),'" required></label></p>',
            '<p><label>Exact HTTPS redirects, one per line<br><textarea name="redirects" rows="4" cols="60" required>',s(implode("\n",$record->redirect_uris)),'</textarea></label></p>',
            '<button class="btn btn-primary">Save changes</button></form>';
    }
}
$table=new html_table();
$table->head=['Application','Client ID','Redirects','Registration','Status','Actions'];
foreach ((array)get_config('webservice_trueagent') as $key=>$value) {
    if (!str_starts_with($key,'client_')) continue;
    $record=json_decode($value);
    if (!$record) continue;
    $toggle='<form method="post"><input type="hidden" name="sesskey" value="'.sesskey().'">'.
        '<input type="hidden" name="action" value="toggle"><input type="hidden" name="clientkey" value="'.s($key).'">'.
        '<button class="btn btn-secondary">'.(empty($record->enabled)?'Enable':'Revoke').'</button></form>';
    $table->data[]=[s($record->client_name),s($record->client_id),implode('<br>',array_map('s',$record->redirect_uris)),
        s($record->source),empty($record->enabled)?'Revoked':'Enabled',
        html_writer::link(new moodle_url($PAGE->url,['edit'=>$key]),'Edit').$toggle];
}
echo '<div class="table-responsive" style="overflow-wrap:anywhere">',html_writer::table($table),'</div>';
$path=trim((string)parse_url($CFG->wwwroot,PHP_URL_PATH),'/');
$origin=preg_replace('~/'.preg_quote($path,'~').'$~','',$CFG->wwwroot);
if ($path==='') $origin=$CFG->wwwroot;
$discovery=$origin.'/.well-known/oauth-authorization-server/'.($path===''?'':$path.'/').'webservice/trueagent';
echo '<h2>OAuth discovery routing</h2><p>Apache and LiteSpeed need one exact discovery route at the Moodle root. This button prepends only that rule and backs up the existing .htaccess in moodledata. It does not replace existing site rules. No rewrite changes happen just by installing this plugin.</p>',
    '<form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'">',
    '<button class="btn btn-primary" name="action" value="repair">Enable MCP and repair discovery</button> ',
    '<button class="btn btn-secondary" name="action" value="routes">Enable OAuth discovery route</button></form>',
    '<p>The repair button enables Moodle web services, the TrueAgent protocol, endpoint and automatic OAuth registration. It preserves other protocols and does not grant roles. It also updates the marked discovery rules, preserving unrelated rules.</p>',
    '<p>',html_writer::link($discovery,'Test OAuth discovery (must return JSON)'),'</p>',
    '<p>If root files are not writable, give your host this exact rule for the Moodle root .htaccess. Nginx needs an equivalent host-managed location.</p><pre>',s(oauth::routes()),'</pre>',
    '<p>Rollback routing: remove only the BEGIN/END TrueAgent OAuth discovery block. Restore the backup only if no other rules changed since installation.</p>',
    '<p>',html_writer::link(new moodle_url('/admin/settings.php',['section'=>'webservice_trueagent']),'Back to MCP settings'),'</p>',$OUTPUT->footer();
