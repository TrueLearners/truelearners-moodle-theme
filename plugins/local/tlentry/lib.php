<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

/**
 * Apply the gateway as Moodle's runtime login URL without saving
 * $CFG->alternateloginurl in the site configuration.
 *
 * @return void
 */
function local_tlentry_after_config(): void {
    global $CFG;

    // Do not change command-line tasks or override another administrator's
    // explicitly configured alternate login page.
    if ((defined('CLI_SCRIPT') && CLI_SCRIPT) || !empty($CFG->alternateloginurl)) {
        return;
    }

    if (get_config('local_tlentry', 'enabled')) {
        $CFG->alternateloginurl = rtrim($CFG->wwwroot, '/') . '/local/tlentry/index.php';
    }
}

function local_tlentry_pluginfile($course,$cm,$context,$filearea,$args,$forcedownload,array $options=[]){
 if($context->contextlevel!==CONTEXT_SYSTEM||$filearea!=='carousel'||!get_config('local_tlentry','carouselenabled')||(int)array_shift($args)!==0)return false;
 $name=array_pop($args);$filepath='/'.($args?implode('/',$args).'/':'');$file=get_file_storage()->get_file($context->id,'local_tlentry','carousel',0,$filepath,$name);
 if(!$file||!in_array($file->get_mimetype(),['image/jpeg','image/png','image/webp']))return false;send_stored_file($file,3600,0,false,$options);
}
