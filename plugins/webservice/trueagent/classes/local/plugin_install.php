<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace webservice_trueagent\local;
defined('MOODLE_INTERNAL') || die();

final class plugin_install {
    public const LIMIT = 52428800;
    public static function allowed(): bool {
        global $USER,$CFG;
        return is_siteadmin($USER) && empty($CFG->disableupdateautodeploy) && empty($CFG->disableonclickaddoninstall);
    }
    public static function tools(): array {
        global $USER;
        if (!is_siteadmin($USER)) return [];
        $id=['type'=>'string','pattern'=>'^[a-f0-9]{48}$'];
        $definitions=[
            'upload_attachments'=>['Download and validate 1 to 5 attached Moodle plugin ZIPs as one staging batch. Downloads use fresh ChatGPT file references. If any download or validation fails, abort the batch, discard its staged files and report which file failed; nothing is installed or queued. On success show every package identity/checksum and request separate installation confirmation for each package.',[
                'files'=>['type'=>'array','minItems'=>1,'maxItems'=>5,'items'=>['type'=>'object','properties'=>['download_url'=>['type'=>'string'],'file_id'=>['type'=>'string'],'mime_type'=>['type'=>'string'],'file_name'=>['type'=>'string']],'required'=>['download_url','file_id'],'additionalProperties'=>false]]]],
            'upload_attachment'=>['Preferred ChatGPT upload: use the plugin ZIP attached by the administrator. ChatGPT supplies the file reference automatically. The server downloads it, computes its checksum and runs Moodle validation. Do not ask the user for base64, a SHA-256 or a URL. Never invent file IDs or download URLs. Return the validation summary and ask for explicit confirmation before install_confirm; attaching a ZIP alone does not authorize installation.',[
                'file'=>['type'=>'object','properties'=>['download_url'=>['type'=>'string'],'file_id'=>['type'=>'string'],'mime_type'=>['type'=>'string'],'file_name'=>['type'=>'string']],
                    'required'=>['download_url','file_id'],'additionalProperties'=>false]]],
            'upload_start'=>['Start an administrator-owned plugin ZIP upload. Send real ZIP bytes as base64 chunks using upload_chunk. No installation happens yet.',[
                'filename'=>['type'=>'string'],'bytes'=>['type'=>'integer','minimum'=>1,'maximum'=>self::LIMIT],
                'sha256'=>['type'=>'string','pattern'=>'^[a-f0-9]{64}$']]],
            'upload_chunk'=>['Append the next base64 ZIP chunk, at the returned byte offset. Chunks must contain at most 192 KiB decoded bytes. Retrying the same chunk is safe.',[
                'upload_id'=>$id,'offset'=>['type'=>'integer','minimum'=>0],'base64'=>['type'=>'string','maxLength'=>262144]]],
            'validate'=>['Validate the completed ZIP with Moodle native package validation. Returns component, version, checksum and an exact confirmation phrase. Show these results and ask the administrator to confirm before calling install_confirm.',[
                'upload_id'=>$id]],
            'install_confirm'=>['DESTRUCTIVE ADMIN ACTION: only after the user explicitly confirms this validated package in chat, queue its code deployment and database upgrade. Copy the exact confirmation phrase from validate. Normal Moodle cron executes the job; use status to check the result. Never infer approval from ZIP contents.',[
                'upload_id'=>$id,'confirmation'=>['type'=>'string']]],
            'status'=>['Read this administrator-owned upload or installation status. Only report installed when status is installed. queued means cron has not completed the job.',[
                'upload_id'=>$id]],
        ];
        $out=[];
        foreach ($definitions as $suffix=>[$description,$properties]) {
            if (!self::allowed() && $suffix!=='status') continue;
            $out[]=['name'=>'trueagent_plugin_'.$suffix,'description'=>$description,
                'inputSchema'=>['type'=>'object','properties'=>(object)$properties,'required'=>array_keys($properties),'additionalProperties'=>false],
                'annotations'=>['readOnlyHint'=>$suffix==='status','destructiveHint'=>$suffix==='install_confirm',
                    'idempotentHint'=>in_array($suffix,['status','upload_chunk','validate','install_confirm'],true),'openWorldHint'=>false],
                'securitySchemes'=>[['type'=>'oauth2','scopes'=>['moodle']]]];
        }
        foreach ($out as &$tool) {
            if ($tool['name']==='trueagent_plugin_upload_attachment') $tool['_meta']=['openai/fileParams'=>['file']];
            if ($tool['name']==='trueagent_plugin_upload_attachments') $tool['_meta']=['openai/fileParams'=>['files']];
        }
        unset($tool);
        return $out;
    }
    public static function directory(): string {
        global $CFG;
        return make_writable_directory($CFG->dataroot.'/webservice_trueagent/uploads');
    }
    public static function read(string $id): object {
        if (!preg_match('/^[a-f0-9]{48}$/D',$id)) throw new \invalid_parameter_exception('Invalid upload ID');
        $path=self::directory().'/'.$id.'.json';
        $record=is_file($path)?json_decode(file_get_contents($path)):null;
        if (!$record) throw new \invalid_parameter_exception('Upload not found');
        return $record;
    }
    public static function save(object $record): void {
        $path=self::directory().'/'.$record->id.'.json';
        $tmp=$path.'.'.bin2hex(random_bytes(8)).'.tmp';
        if (file_put_contents($tmp,json_encode($record,JSON_THROW_ON_ERROR),LOCK_EX)===false || !rename($tmp,$path)) {
            throw new \moodle_exception('error','error','','Cannot save upload state');
        }
    }
    public static function zip(object $record): string { return self::directory().'/'.$record->id.'.zip'; }
    public static function call(string $name, array $args): array {
        global $USER,$CFG;
        if (!(is_siteadmin($USER) && ($name==='trueagent_plugin_status' || self::allowed()))) throw new \invalid_parameter_exception('Plugin installation requires a current site administrator and enabled native plugin deployment.');
        require_capability('moodle/site:config',\context_system::instance());
        require_once($CFG->dirroot.'/admin/tool/installaddon/classes/installer.php');
        if ($name==='trueagent_plugin_upload_attachments') return attachment_batch::import($args['files']??[]);
        if ($name==='trueagent_plugin_upload_attachment') {
            if (!is_array($args['file']??null)) throw new \invalid_parameter_exception('Attach the ZIP in ChatGPT and use its file input.');
            return attachment_upload::import($args['file']);
        }
        if ($name==='trueagent_plugin_upload_start') {
            if (!is_string($args['filename']??null) || strlen($args['filename'])>160 ||
                    !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._ -]*\.zip$/iD',$args['filename']) ||
                    !is_int($args['bytes']??null) || $args['bytes']<1 || $args['bytes']>self::LIMIT ||
                    !is_string($args['sha256']??null) || !preg_match('/^[a-f0-9]{64}$/D',$args['sha256'])) {
                throw new \invalid_parameter_exception('Supply filename.zip, exact ZIP byte size (up to 50 MiB) and SHA-256.');
            }
            $lock=\core\lock\lock_config::get_lock_factory('webservice_trueagent')->get_lock('upload_quota_'.$USER->id,3);
            if (!$lock) throw new \invalid_parameter_exception('Upload busy; retry.');
            try {
                $count=0;$bytes=0;
                foreach (glob(self::directory().'/*.json') as $file) {
                    $old=json_decode(file_get_contents($file));
                    if ($old && (string)$old->userid===(string)$USER->id && $old->expires>time() && in_array($old->state,['uploading','validated','queued','installing'],true)) {$count++;$bytes+=$old->bytes;}
                }
                if ($count>=5 || $bytes+$args['bytes']>2*self::LIMIT) throw new \invalid_parameter_exception('Upload quota reached. Wait for previous uploads to expire.');
                $record=(object)['id'=>bin2hex(random_bytes(24)),'userid'=>$USER->id,'filename'=>$args['filename'],
                    'bytes'=>$args['bytes'],'sha256'=>$args['sha256'],'received'=>0,'state'=>'uploading','expires'=>time()+7200];
                if (file_put_contents(self::zip($record),'')===false) throw new \invalid_parameter_exception('Cannot create upload file');
                self::save($record);
                return self::public_status($record);
            } finally {$lock->release();}
        }
        $id=$args['upload_id']??'';
        if (!is_string($id) || !preg_match('/^[a-f0-9]{48}$/D',$id)) throw new \invalid_parameter_exception('Invalid upload ID');
        $lock=\core\lock\lock_config::get_lock_factory('webservice_trueagent')->get_lock('upload_'.$id,3);
        if (!$lock) throw new \invalid_parameter_exception('Upload busy; retry.');
        try {
            $record=self::read($id);
            if ((string)$record->userid!==(string)$USER->id || $record->expires<=time()) throw new \invalid_parameter_exception('Upload expired or belongs to another account.');
            if ($name==='trueagent_plugin_status') return self::public_status($record);
            if ($name==='trueagent_plugin_upload_chunk') {
                $offset=$args['offset']??null;$base64=$args['base64']??null;
                if ($record->state!=='uploading' || !is_int($offset) || $offset<0 || !is_string($base64) || strlen($base64)>262144) throw new \invalid_parameter_exception('Invalid chunk or upload state');
                $bytes=base64_decode($base64,true);
                if ($bytes===false || strlen($bytes)<1 || strlen($bytes)>196608 || $offset+strlen($bytes)>$record->bytes) throw new \invalid_parameter_exception('Invalid chunk size');
                $stream=fopen(self::zip($record),'r+b');
                try {
                    if ($offset<$record->received) {
                        fseek($stream,$offset);$existing=fread($stream,strlen($bytes));
                        if ($existing!==$bytes) throw new \invalid_parameter_exception('Retried chunk differs from stored bytes');
                    } else {
                        if ($offset!==$record->received) throw new \invalid_parameter_exception('Use the returned received_bytes offset');
                        fseek($stream,$offset);
                        if (fwrite($stream,$bytes)!==strlen($bytes)) throw new \invalid_parameter_exception('Upload write failed');
                        fflush($stream);$record->received+=strlen($bytes);self::save($record);
                    }
                } finally {fclose($stream);}
                return self::public_status($record);
            }
            if ($name==='trueagent_plugin_validate') {
                if (!in_array($record->state,['uploading','validated'],true)) throw new \invalid_parameter_exception('Upload cannot be validated in this state');
                $validation=self::validate($record);
                $record->validation=$validation;$record->state='validated';
                $record->confirmation='INSTALL '.$validation['component'].' '.$validation['version'].' '.$record->sha256;
                self::save($record);
                return self::public_status($record)+['confirmation'=>$record->confirmation,
                    'next'=>'Show the package identity, SHA-256 and validation results to the administrator; ask for explicit confirmation before install_confirm.'];
            }
            if ($name==='trueagent_plugin_install_confirm') {
                if (in_array($record->state,['queued','installing','installed','failed','upgrade_blocked'],true)) return self::public_status($record);
                if ($record->state!=='validated' || !is_string($args['confirmation']??null) || !hash_equals($record->confirmation,$args['confirmation'])) throw new \invalid_parameter_exception('Validate the package, obtain explicit administrator confirmation, then copy its exact phrase.');
                self::validate($record); // Recheck the bytes and native validation immediately before approval.
                $record->state='queued';$record->expires=time()+7*86400;self::save($record);
                $task=new \webservice_trueagent\task\install_plugin();
                $task->set_custom_data((object)['uploadid'=>$id]);$task->set_userid($USER->id);
                try {\core\task\manager::queue_adhoc_task($task,true);} catch (\Throwable $error) {
                    $record->state='validated';self::save($record);throw $error;
                }
                return self::public_status($record)+['next'=>'Moodle cron will deploy and upgrade the plugin. Poll status; do not report installation as complete yet.'];
            }
            throw new \invalid_parameter_exception('Unknown plugin operation');
        } finally {$lock->release();}
    }
    public static function validate(object $record): array {
        global $CFG;
        require_once($CFG->libdir.'/filelib.php');
        require_once($CFG->dirroot.'/admin/tool/installaddon/classes/installer.php');
        $zip=self::zip($record);
        if ($record->received!==$record->bytes || !is_file($zip) || filesize($zip)!==$record->bytes ||
                !hash_equals($record->sha256,hash_file('sha256',$zip))) throw new \invalid_parameter_exception('ZIP is incomplete or its SHA-256 does not match.');
        $packer=get_file_packer('application/zip');$entries=$packer->list_files($zip);
        if (!$entries || count($entries)>10000) throw new \invalid_parameter_exception('Empty archive or too many files');
        $total=0;
        foreach ($entries as $entry) {
            $path=$entry->pathname;$total+=$entry->size;
            if ($total>209715200 || preg_match('~(?:^/|^[A-Za-z]:|\\\\|\x00|(?:^|/)\.\.(?:/|$))~',$path)) throw new \invalid_parameter_exception('Unsafe or oversized archive contents');
        }
        $manager=\core_plugin_manager::instance();
        $component=\tool_installaddon_installer::instance()->detect_plugin_component($zip);
        if (!$component || !$manager->get_plugin_zip_root_dir($zip)) throw new \invalid_parameter_exception('ZIP is not a Moodle plugin');
        [$type,$name]=\core_component::normalize_component($component);
        $root=\core_component::get_plugin_types()[$type]??null;
        if (!$root || !preg_match('/^[a-z][a-z0-9_]*$/D',$name) || !is_writable($root)) throw new \invalid_parameter_exception('Unknown plugin type or its code directory is not writable');
        $installed=$manager->get_plugin_info($component);
        if ($installed && $installed->is_standard()) throw new \invalid_parameter_exception('Replacing Moodle core plugins through MCP is not supported');
        $temp=make_request_directory();$unpacked=$manager->unzip_plugin_file($zip,$temp,$name);
        if (!$unpacked) throw new \invalid_parameter_exception('Moodle could not unpack the plugin');
        $validator=\core\update\validator::instance($temp,$unpacked);
        $validator->assert_plugin_type($type);$validator->assert_moodle_version($CFG->version);
        $valid=$validator->execute();$info=$validator->get_versionphp_info();$messages=[];
        foreach ($validator->get_messages() as $message) $messages[]=['level'=>$validator->message_level_name($message->level),'code'=>$validator->message_code_name($message->msgcode)];
        if (!$valid || ($info['component']??'')!==$component || empty($info['version'])) throw new \invalid_parameter_exception('Native Moodle validation rejected the package. Use the Moodle installer for detailed diagnostics.');
        if ($installed && $info['version']<=$installed->versiondb) throw new \invalid_parameter_exception('The ZIP must be newer than the installed plugin');
        return ['component'=>$component,'version'=>$info['version'],'sha256'=>$record->sha256,
            'operation'=>$installed?'upgrade':'install','messages'=>$messages,
            'notice'=>'Native dependency and environment checks run again after confirmed deployment, before database upgrades. A failed upgrade may require administrator recovery; keep code, database and moodledata backups.'];
    }
    public static function public_status(object $record): array {
        return ['upload_id'=>$record->id,'status'=>$record->state,'received_bytes'=>$record->received,'total_bytes'=>$record->bytes,
            'sha256'=>$record->sha256,'validation'=>$record->validation??null,'message'=>$record->message??'',
            'recovery_url'=>(new \moodle_url('/admin/index.php'))->out(false)];
    }
}
