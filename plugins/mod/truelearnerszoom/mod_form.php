<?php
require_once($CFG->dirroot.'/course/moodleform_mod.php');
class mod_truelearnerszoom_mod_form extends moodleform_mod {
 public function definition(){global $CFG;$m=$this->_form;$m->addElement('text','name',get_string('name'));$m->setType('name',PARAM_TEXT);$m->addRule('name',null,'required',null,'client');$this->standard_intro_elements();$m->addElement('text','zoom_url',get_string('zoom_url','truelearnerszoom'),['size'=>70]);$m->setType('zoom_url',PARAM_URL);$m->addRule('zoom_url',null,'required',null,'client');$m->addHelpButton('zoom_url','zoom_url','truelearnerszoom');$m->addElement('date_time_selector','sessiondate',get_string('sessiondate','truelearnerszoom'),['optional'=>true]);$this->standard_coursemodule_elements();$this->add_action_buttons();}
 public function validation($data,$files){$errors=parent::validation($data,$files);try{\mod_truelearnerszoom\local\meeting::parse($data['zoom_url']??'');}catch(\Throwable $e){$errors['zoom_url']=$e->getMessage();}return $errors;}
}
