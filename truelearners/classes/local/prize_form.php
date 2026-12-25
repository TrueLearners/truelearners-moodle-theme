<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace theme_truelearners\local;
defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');
final class prize_form extends \moodleform {
    public const FILES = ['maxfiles'=>1, 'maxbytes'=>2097152, 'accepted_types'=>['.jpg','.jpeg','.png','.webp']];
    protected function definition() {
        $m = $this->_form;
        $m->addElement('hidden', 'id', 0);
        $m->setType('id', PARAM_INT);
        $m->addElement('text', 'name', 'Prize name', ['maxlength'=>120]);
        $m->setType('name', PARAM_TEXT);
        $m->addRule('name', null, 'required');
        $m->addElement('textarea', 'description', 'Description', ['rows'=>3]);
        $m->setType('description', PARAM_TEXT);
        $m->addElement('text', 'price', 'Price in Sparks', ['type'=>'number','min'=>0,'max'=>1000000]);
        $m->setType('price', PARAM_INT);
        $m->addRule('price', null, 'required');
        $m->addElement('filemanager', 'image', 'Prize image', null, self::FILES);
        $m->addElement('advcheckbox', 'active', 'Available in shop');
        $m->setDefault('active', 1);
        $this->add_action_buttons(true, 'Save prize');
    }
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if ($data['price'] < 0 || $data['price'] > 1000000) {
            $errors['price'] = 'Enter a price between 0 and 1,000,000 Sparks.';
        }
        return $errors;
    }
}
