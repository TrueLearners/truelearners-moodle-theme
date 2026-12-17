<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();
function xmldb_aiprovider_trueagent_install(): void {
    foreach (['cloudflare'=>'Cloudflare Workers AI','openrouter'=>'OpenRouter','groq'=>'Groq'] as $host=>$label) {
        $model = get_config('theme_truelearners', "agent_{$host}_model");
        $key = get_config('theme_truelearners', "agent_{$host}_key");
        $account = (string)get_config('theme_truelearners','agent_account');
        if ($model && $key && ($host!=='cloudflare' || preg_match('/^[a-f0-9]{32}$/iD',$account))) {
            set_config('profile_p'.bin2hex(random_bytes(12)), json_encode([
                'label'=>$label,'host'=>$host,'model'=>$model,'key'=>$key,'account'=>$account,
                'priority'=>10,'enabled'=>true,'purposes'=>['search'],
            ]), 'aiprovider_trueagent');
        }
    }
}
