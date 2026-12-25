<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace webservice_trueagent\local;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_description;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * A stateless MCP transport for a dedicated, administrator-configured Moodle web service.
 */
final class mcp_server extends \webservice_base_server {
    public const SERVICE = 'truelearners_mcp';
    public const VERSION = '2025-06-18';
    private const SUPPORTED_VERSIONS = ['2025-03-26', '2025-06-18'];
    private const PAGE_SIZE = 40;

    public function connect(string $token): bool {
        global $DB, $USER;
        if (oauth::clerk_required()) {
            $identity=clerk_identity::access($token);
            $link=clerk_identity::linked($identity->issuer,$identity->subject);
            if (!$link || !$link->active) return false;
            $user=$DB->get_record('user',['id'=>$link->userid,'deleted'=>0,'suspended'=>0,'confirmed'=>1]);
            if (!$user || isguestuser($user) || $user->auth==='nologin' || !is_enabled_auth($user->auth)) return false;
            $auth=get_auth_plugin($user->auth);
            if (!empty($auth->config->expiration) && $auth->config->expiration==1 && (int)$auth->password_expire($user->username)<0) return false;
            $service=$DB->get_record('external_services',['shortname'=>self::SERVICE,'enabled'=>1,'restrictedusers'=>1]);
            if (!$service) return false;
            $this->restricted_serviceid=$service->id;
            $this->restricted_context=\context_system::instance();
            $this->wsname='trueagent';
            enrol_check_plugins($user,false);
            \core\session\manager::set_user($user);
            set_login_session_preferences();
            $this->userid=$user->id;
            if (!has_capability('webservice/trueagent:use',$this->restricted_context)) return false;
            external_api::set_context_restriction($this->restricted_context);
        } else {
            // Reuse Moodle's permanent-token authentication, including account and token IP restrictions.
            $this->wsname = 'trueagent';
            $this->token = $token;
            $this->authenticate_user();
        }

        $service = $DB->get_record('external_services', [
            'id'=>$this->restricted_serviceid, 'shortname'=>self::SERVICE, 'enabled'=>1, 'restrictedusers'=>1,
        ]);
        if (!$service || isguestuser() || ($service->requiredcapability &&
                !has_capability($service->requiredcapability, $this->restricted_context))) {
            return false;
        }
        $member = $DB->get_record('external_services_users', ['externalserviceid'=>$service->id, 'userid'=>$USER->id]);
        return $member && (!$member->validuntil || $member->validuntil > time()) &&
            (!$member->iprestriction || address_in_subnet(getremoteaddr(), $member->iprestriction));
    }

    public function dispatch(string $method, \stdClass $params): array {
        if (self::upgrading() && $method==='tools/call' && ($params->name??'')!=='trueagent_plugin_status') {
            return ['error'=>['code'=>-32000,'message'=>'Moodle upgrade is pending or running. Only installation status is available.']];
        }
        return match ($method) {
            'initialize' => $this->initialize($params),
            'ping' => ['result'=>(object)[]],
            'tools/list' => $this->tools($params),
            'tools/call' => $this->invoke($params),
            default => ['error'=>['code'=>-32601, 'message'=>'Method not found']],
        };
    }

    private static function upgrading(): bool {
        return !empty(get_config(null,'upgraderunning')) || moodle_needs_upgrading();
    }

    public static function supports(string $version): bool {
        return in_array($version, self::SUPPORTED_VERSIONS, true);
    }

    private function initialize(\stdClass $params): array {
        if (!is_string($params->protocolVersion ?? null)) {
            return self::invalid_parameters();
        }
        return ['result'=>[
            'protocolVersion'=>self::supports($params->protocolVersion) ? $params->protocolVersion : self::VERSION,
            'serverInfo'=>['name'=>'truelearners-moodle', 'version'=>(string)(get_config('webservice_trueagent','version')?:'2026121811')],
            'capabilities'=>['tools'=>(object)[]],
        ]];
    }

    private function tools(\stdClass $params): array {
        global $DB;
        if (self::upgrading()) return ['result'=>['tools'=>array_values(array_filter(plugin_install::tools(),
            static fn($tool)=>$tool['name']==='trueagent_plugin_status'))]];
        $cursor = $params->cursor ?? '0';
        if (!is_string($cursor) || !preg_match('/^\d{1,6}$/D', $cursor)) {
            return self::invalid_parameters();
        }
        $offset = (int)$cursor;
        $rows = $DB->get_records('external_services_functions',
            ['externalserviceid'=>$this->restricted_serviceid], 'functionname ASC', 'id,functionname',
            $offset, self::PAGE_SIZE + 1);
        $names = array_values($rows);
        $tools = $offset===0 ? plugin_install::tools() : [];
        foreach (array_slice($names, 0, self::PAGE_SIZE) as $row) {
            try {
                $function = external_api::external_function_info($row->functionname);
                if (empty($function->deprecated)) {
                    $tools[] = ['name'=>$function->name, 'description'=>$function->description ?: $function->name,
                        'inputSchema'=>self::schema($function->parameters_desc),
                        'annotations'=>['readOnlyHint'=>($function->type ?? '') === 'read']];
                }
            } catch (\Throwable $exception) {
                // A missing or broken installed plugin does not stop the remaining tools from being listed.
            }
        }
        $result = ['tools'=>$tools];
        if (count($names) > self::PAGE_SIZE) {
            $result['nextCursor'] = (string)($offset + self::PAGE_SIZE);
        }
        return ['result'=>$result];
    }

    private function invoke(\stdClass $params): array {
        global $DB;
        $name = $params->name ?? null;
        $args = $params->arguments ?? (object)[];
        if (!is_string($name) || !preg_match('/^[a-zA-Z0-9_]{1,128}$/D', $name) || !$args instanceof \stdClass) {
            return self::invalid_parameters();
        }
        if (str_starts_with($name,'trueagent_plugin_')) {
            try {
                $result=plugin_install::call($name,self::moodle_arguments($args));
                return ['result'=>['content'=>[['type'=>'text','text'=>json_encode($result,JSON_THROW_ON_ERROR)]], 'structuredContent'=>(object)$result]];
            } catch (\Throwable $exception) {
                return ['result'=>['isError'=>true,'content'=>[['type'=>'text','text'=>substr(strip_tags($exception->getMessage()),0,500)]]]];
            }
        }
        if (!$DB->record_exists('external_services_functions',
                ['externalserviceid'=>$this->restricted_serviceid, 'functionname'=>$name])) {
            return self::invalid_parameters('Tool is not available in this service');
        }

        try {
            $this->functionname = $name;
            $this->function = external_api::external_function_info($name);
            if (!empty($this->function->deprecated)) {
                return self::invalid_parameters('Tool is deprecated');
            }
            $this->parameters = self::moodle_arguments($args);
            \core\event\webservice_function_called::create(['other'=>['function'=>$name]])->trigger();
            $this->execute();
            $result = $this->function->returns_desc !== null
                ? external_api::clean_returnvalue($this->function->returns_desc, $this->returns)
                : $this->returns;
            return ['result'=>['content'=>[['type'=>'text', 'text'=>json_encode($result,
                JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR)]]]];
        } catch (\Throwable $exception) {
            if ($DB->is_transaction_started()) {
                abort_all_db_transactions();
            }
            // Moodle may include user data or credentials in exception detail or traces.
            return ['result'=>['isError'=>true, 'content'=>[['type'=>'text',
                'text'=>'Moodle rejected the call. Check the parameters and account capabilities.']]]];
        }
    }

    private static function moodle_arguments(mixed $value): mixed {
        if (is_array($value) || $value instanceof \stdClass) {
            return array_map([self::class, 'moodle_arguments'], (array)$value);
        }
        return $value;
    }

    private static function invalid_parameters(string $message = 'Invalid parameters'): array {
        return ['error'=>['code'=>-32602, 'message'=>$message]];
    }

    private static function schema(external_description $definition): array {
        if ($definition instanceof external_single_structure) {
            $properties = [];
            $required = [];
            foreach ($definition->keys as $key => $value) {
                $properties[$key] = self::schema($value);
                if ($value->required === VALUE_REQUIRED) {
                    $required[] = $key;
                }
            }
            $schema = ['type'=>'object', 'properties'=>(object)$properties, 'additionalProperties'=>false];
            if ($required) {
                $schema['required'] = $required;
            }
        } else if ($definition instanceof external_multiple_structure) {
            $schema = ['type'=>'array', 'items'=>self::schema($definition->content)];
        } else if ($definition instanceof external_value) {
            $schema = ['type'=>match ($definition->type) {
                PARAM_INT => 'integer',
                PARAM_FLOAT => 'number',
                PARAM_BOOL => 'boolean',
                default => 'string',
            }];
        } else {
            throw new \coding_exception('Unknown external parameter description');
        }
        if ($definition->allownull) {
            $schema['type'] = [$schema['type'], 'null'];
        }
        if ($definition->desc) {
            $schema['description'] = $definition->desc;
        }
        return $schema;
    }

    // The entry point handles JSON-RPC transport. The inherited execute() handles Moodle WS dispatch.
    protected function parse_request() {}
    protected function send_response() {}
    protected function send_error($ex = null) {}
}
