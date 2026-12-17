<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace aiprovider_trueagent\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir.'/formslib.php');

use aiprovider_trueagent\local\profiles;

final class profile_form extends \moodleform {
    protected function definition() {
        $form = $this->_form;
        $form->addElement('hidden','profileid');
        $form->setType('profileid',PARAM_ALPHANUM);
        foreach (['label'=>'Profile name','model'=>'Model ID'] as $field=>$caption) {
            $form->addElement('text',$field,$caption,['maxlength'=>300]);
            $form->setType($field,PARAM_TEXT);
            $form->addRule($field,null,'required');
        }
        $form->addElement('select','host','Provider',profiles::HOSTS);
        $form->addElement('text','account','Cloudflare account ID',['maxlength'=>32]);
        $form->setType('account',PARAM_ALPHANUM);
        $form->hideIf('account','host','neq','cloudflare');
        $form->addElement('password','apikey','API key',['autocomplete'=>'new-password']);
        $form->setType('apikey',PARAM_RAW_TRIMMED);
        if ($this->_customdata['existing']) {
            $form->addElement('static','keynote','','Leave the API key blank to keep the saved key.');
        }
        $form->addElement('text','priority','Priority',['inputmode'=>'numeric']);
        $form->setType('priority',PARAM_INT);
        $form->setDefault('priority',10);
        $options = [];
        foreach (profiles::PURPOSES as $purpose=>$label) {
            $options[] = $form->createElement('advcheckbox',$purpose,'',$label);
        }
        $form->addGroup($options,'purposes','Use for', '<br>');
        $form->disabledIf('purposes[generate_image]','host','neq','openai');
        $form->addElement('advcheckbox','enabled','Enabled');
        $form->setDefault('enabled',1);
        $this->add_action_buttons(true,'Save profile');
    }

    public function validation($data,$files) {
        $errors = parent::validation($data,$files);
        if ($data['profileid'] !== $this->_customdata['profileid']) {
            $errors['label'] = 'This form belongs to another profile. Reopen it and try again.';
        }
        $key = trim($data['apikey'] ?? '');
        if (($key === '' && !$this->_customdata['existing']) ||
                ($key !== '' && !preg_match('/^[!-~]{5,4096}$/D',$key))) {
            $errors['apikey'] = 'Enter a valid API key.';
        }
        if ($data['host'] === 'cloudflare' && !preg_match('/^[a-f0-9]{32}$/iD',$data['account'] ?? '')) {
            $errors['account'] = 'Enter the 32-character Cloudflare account ID.';
        }
        $purposes = array_filter($data['purposes'] ?? []);
        if (!$purposes || (isset($purposes['generate_image']) && $data['host'] !== 'openai')) {
            $errors['purposes'] = 'Choose at least one use. Image generation requires OpenAI.';
        }
        return $errors;
    }
}
