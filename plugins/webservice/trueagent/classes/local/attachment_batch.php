<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace webservice_trueagent\local;
defined('MOODLE_INTERNAL') || die();

/** All-or-abort attachment staging. Installation remains separately confirmed per package. */
final class attachment_batch {
    public static function import(array $files): array {
        global $USER;
        if (!plugin_install::allowed()) throw new \invalid_parameter_exception('Only a current site administrator may upload plugin batches');
        if (!array_is_list($files) || count($files)<1 || count($files)>5) throw new \invalid_parameter_exception('Attach between one and five plugin ZIPs');
        $lock=\core\lock\lock_config::get_lock_factory('webservice_trueagent')->get_lock('attachment_batch_'.$USER->id,3);
        if (!$lock) throw new \invalid_parameter_exception('Another attachment batch is running. Retry after it finishes.');
        $staged=[];$components=[];$index=0;$deadline=microtime(true)+60;
        try {
            foreach ($files as $index=>$file) {
                if (!is_array($file)) throw new \invalid_parameter_exception('Invalid attachment reference');
                $remaining=(int)floor($deadline-microtime(true));
                if ($remaining<1) throw new \invalid_parameter_exception('The batch download deadline was reached');
                $result=attachment_upload::import($file,min(20,$remaining));
                $staged[]=$result;
                $component=$result['validation']['component'];
                if (isset($components[$component])) throw new \invalid_parameter_exception('Duplicate plugin component in this batch');
                $components[$component]=true;
            }
            return ['status'=>'validated','packages'=>$staged,'installation_queued'=>false,
                'message'=>'All ZIPs downloaded and passed native validation. Show each identity and SHA-256, then obtain administrator confirmation for each installation.'];
        } catch (\Throwable $error) {
            $clean=true;
            foreach ($staged as $result) {
                try {
                    $record=plugin_install::read($result['upload_id']);
                    if ((string)$record->userid!==(string)$USER->id || $record->state!=='validated') {$clean=false;continue;}
                    $record->state='aborted';$record->expires=time();$record->confirmation='';
                    plugin_install::save($record);
                    $zip=plugin_install::zip($record);
                    if (is_file($zip) && !@unlink($zip)) {$clean=false;continue;}
                    $path=plugin_install::directory().'/'.$record->id.'.json';
                    if (is_file($path) && !@unlink($path)) $clean=false;
                } catch (\Throwable $cleanup) {$clean=false;}
            }
            $detail=strtolower((string)($error->debuginfo??$error->getMessage()));
            $reason='package_validation_failed';$explanation='A ZIP failed Moodle validation or its attachment reference is invalid.';
            if (str_contains($detail,'download') || str_contains($detail,'resolve') || str_contains($detail,'host') || str_contains($detail,'https')) {$reason='download_failed';$explanation='The attachment could not be downloaded securely. Its link may have expired, been blocked or redirected.';}
            if (str_contains($detail,'quota') || str_contains($detail,'limit') || str_contains($detail,'exceeds')) {$reason='quota_exceeded';$explanation='The upload quota or ZIP size limit was exceeded.';}
            if (str_contains($detail,'deadline')) {$reason='download_timeout';$explanation='The batch download time limit was reached.';}
            if (str_contains($detail,'duplicate')) {$reason='duplicate_component';$explanation='More than one ZIP contains the same Moodle component.';}
            // Do not return signed file URLs, tokens or host/transport diagnostics to the agent.
            return ['status'=>'aborted','failed_file_index'=>$index+1,'packages'=>[],
                'installation_queued'=>false,'cleanup_complete'=>$clean,'reason'=>$reason,
                'message'=>'Batch aborted at attachment '.($index+1).': '.$explanation.' No installation was queued. Refresh or reattach the ZIPs and retry. All earlier packages in this batch were invalidated.'.($clean?'':' Temporary-file cleanup needs administrator review.')];
        } finally {$lock->release();}
    }
}
