<?php
// This file is part of Moodle - http://moodle.org/
namespace local_tlentry\local;

defined('MOODLE_INTERNAL') || die();

/** Helpers for Moodle-managed OAuth 2 issuers. */
class issuer {
    /** Return issuers currently available for interactive login. */
    public static function options(): array {
        $options = [0 => get_string('noissuer', 'local_tlentry')];
        if (!class_exists('core\\oauth2\\api')) {
            return $options;
        }
        foreach (\core\oauth2\api::get_all_issuers(true) as $issuer) {
            if ($issuer->is_available_for_login()) {
                $options[(int)$issuer->get('id')] = format_string($issuer->get_display_name());
            }
        }
        return $options;
    }

    /** Return a selected issuer only if Moodle says it is available for login. */
    public static function get_available(int $id): ?\core\oauth2\issuer {
        if ($id < 1 || !class_exists('core\\oauth2\\api')) {
            return null;
        }
        try {
            $issuer = \core\oauth2\api::get_issuer($id);
            if (!$issuer || !$issuer->is_available_for_login()) {
                return null;
            }
            return $issuer;
        } catch (\Throwable $e) {
            debugging('TrueLearners Login Gateway: selected OAuth issuer could not be loaded.', DEBUG_DEVELOPER);
            return null;
        }
    }
}
