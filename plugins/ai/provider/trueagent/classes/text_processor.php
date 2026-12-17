<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace aiprovider_trueagent;

defined('MOODLE_INTERNAL') || die();

abstract class text_processor extends \core_ai\process_base {
    protected function query_ai_api(): array {
        $purpose = $this->action instanceof \core_ai\aiactions\summarise_text ? 'summarise_text' : 'generate_text';
        $profiles = local\profiles::all($purpose);
        // One selected route per action, with separate keys/models and an explicit priority.
        if ($profile = reset($profiles)) {
            try {
                return local\profiles::request($profile, $this->action::get_system_instruction(),
                    (string)$this->action->get_configuration('prompttext'), 1200);
            } catch (\Throwable $exception) {
                return ['success'=>false,'errorcode'=>502,'errormessage'=>'Could not contact the configured AI model.'];
            }
        }
        return ['success'=>false,'errorcode'=>503,'errormessage'=>'No active TrueAgent model profile for this action.'];
    }
}
