<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace aiprovider_trueagent;

defined('MOODLE_INTERNAL') || die();

final class provider extends \core_ai\provider {
    public function get_action_list(): array {
        return [\core_ai\aiactions\generate_text::class, \core_ai\aiactions\summarise_text::class,
            \core_ai\aiactions\generate_image::class];
    }

    public function is_provider_configured(): bool {
        return (bool)(local\profiles::all('generate_text') || local\profiles::all('summarise_text') || local\profiles::all('generate_image'));
    }

    public function image_profile(): \stdClass {
        $profiles = local\profiles::all('generate_image');
        return reset($profiles) ?: throw new \RuntimeException('No OpenAI image profile is configured.');
    }

    public function generate_userid(string $userid): string {
        global $CFG;
        return hash('sha256', $CFG->siteidentifier . $userid);
    }

    public function add_authentication_headers(\Psr\Http\Message\RequestInterface $request): \Psr\Http\Message\RequestInterface {
        return $request->withHeader('Authorization', 'Bearer '.$this->image_profile()->key);
    }

    public function is_request_allowed(\core_ai\aiactions\base $action): array|bool {
        $userid = (int)$action->get_configuration('userid');
        $context = \context::instance_by_id((int)$action->get_configuration('contextid'));
        if (!$userid || (!has_capability('moodle/site:config', \context_system::instance(), $userid) &&
                !has_capability('moodle/course:update', $context, $userid))) {
            return ['success'=>false,'errorcode'=>403,'errormessage'=>'TrueAgent AI requires staff permissions.'];
        }
        $limiter = \core\di::get(\core_ai\rate_limiter::class);
        if (!$limiter->check_user_rate_limit('aiprovider_trueagent', 30, $userid)) {
            return ['success'=>false,'errorcode'=>429,'errormessage'=>'AI request limit reached.'];
        }
        return true;
    }
}
