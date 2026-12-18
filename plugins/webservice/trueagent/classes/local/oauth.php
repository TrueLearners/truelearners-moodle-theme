<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace webservice_trueagent\local;
defined('MOODLE_INTERNAL') || die();

final class oauth {
    public static function issuer(): string {
        return (new \moodle_url('/webservice/trueagent'))->out(false);
    }
    public static function resource(): string { return self::issuer().'/server.php'; }
    public static function stored(string $name): ?object {
        global $DB;
        $value=$DB->get_field('config_plugins','value',['plugin'=>'webservice_trueagent','name'=>$name]);
        $record=json_decode((string)$value);
        return is_object($record)?$record:null;
    }
    public static function key(string $id): string { return 'client_'.hash('sha256', $id); }
    public static function client(string $id): ?object {
        $record = json_decode((string)get_config('webservice_trueagent', self::key($id)));
        return $record ?: null;
    }
    public static function save(object $record): void {
        set_config(self::key($record->client_id), json_encode($record), 'webservice_trueagent');
    }
    public static function valid_redirect(string $url): bool {
        $parts = parse_url($url);
        return strlen($url) <= 2048 && $parts && ($parts['scheme'] ?? '') === 'https' &&
            !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) &&
            !isset($parts['fragment']) && !preg_match('/[\x00-\x20\x7f]/', $url);
    }
    public static function resolve(string $id, string $redirect): ?object {
        if (strlen($id) > 2048 || !self::valid_redirect($redirect)) return null;
        $record = self::client($id);
        if ($record) {
            if (empty($record->enabled) || !in_array($redirect, $record->redirect_uris, true)) return null;
            if (get_config('webservice_trueagent','autoclients') === '0' || $record->source !== 'cimd' || ($record->checked ?? 0) > time() - 3600) return $record;
        }
        // Only the pinned ChatGPT metadata origin is fetched. Other clients use DCR or manual entries.
        if (get_config('webservice_trueagent', 'autoclients') !== '0' &&
                preg_match('~^https://chatgpt\.com/oauth/(?:[a-zA-Z0-9_-]+/)?client\.json$~D', $id)) {
            global $CFG;
            require_once($CFG->libdir.'/filelib.php');
            $curl = new \curl();
            $raw = $curl->get($id, [], ['CURLOPT_FOLLOWLOCATION'=>false, 'CURLOPT_TIMEOUT'=>8,
                'CURLOPT_CONNECTTIMEOUT'=>4, 'CURLOPT_MAXFILESIZE'=>65536]);
            $info = $curl->get_info();
            $doc = is_string($raw) && strlen($raw) <= 65536 ? json_decode($raw) : null;
            $methods = $doc->token_endpoint_auth_methods_supported ?? [$doc->token_endpoint_auth_method ?? 'none'];
            if (($info['http_code'] ?? 0) !== 200 || !$doc || ($doc->client_id ?? '') !== $id ||
                    !is_array($doc->redirect_uris ?? null) || !is_array($methods) || !in_array('none', $methods, true) ||
                    !in_array($redirect, $doc->redirect_uris, true) || parse_url($redirect, PHP_URL_HOST) !== 'chatgpt.com') return null;
            $record = (object)['client_id'=>$id, 'client_name'=>'ChatGPT', 'redirect_uris'=>$doc->redirect_uris,
                'source'=>'cimd', 'enabled'=>1, 'created'=>$record->created ?? time(), 'checked'=>time()];
            self::save($record);
            return $record;
        }
        foreach (preg_split('/\R/', (string)get_config('webservice_trueagent', 'oauthclients')) as $line) {
            $parts = array_map('trim', explode('|', $line, 2));
            if ($parts === [$id, $redirect]) {
                $record = (object)['client_id'=>$id, 'client_name'=>$id, 'redirect_uris'=>[$redirect],
                    'source'=>'manual', 'enabled'=>1, 'created'=>time()];
                self::save($record);
                return $record;
            }
        }
        return null;
    }
    public static function register(array $input): object {
        if (get_config('webservice_trueagent', 'autoclients') === '0') throw new \invalid_parameter_exception('Registration disabled');
        $redirects = $input['redirect_uris'] ?? null;
        if (!is_array($redirects) || !$redirects || count($redirects) > 10 ||
                ($input['token_endpoint_auth_method'] ?? 'none') !== 'none' ||
                (!is_array($input['grant_types'] ?? ['authorization_code']) ||
                    !in_array('authorization_code',$input['grant_types'] ?? ['authorization_code'],true) ||
                    array_filter($input['grant_types'] ?? ['authorization_code'],static fn($type)=>!is_string($type) || !in_array($type,['authorization_code','refresh_token'],true))) ||
                ($input['response_types'] ?? ['code']) !== ['code']) throw new \invalid_parameter_exception('Invalid client metadata');
        foreach ($redirects as $url) {
            if (!is_string($url) || !self::valid_redirect($url)) throw new \invalid_parameter_exception('Exact HTTPS redirects required');
        }
        $name = $input['client_name'] ?? 'MCP application';
        if (!is_string($name) || strlen($name) > 120) throw new \invalid_parameter_exception('Invalid name');
        $record = (object)['client_id'=>'tl_'.bin2hex(random_bytes(24)), 'client_name'=>$name,
            'redirect_uris'=>array_values(array_unique($redirects)), 'source'=>'dynamic', 'enabled'=>1, 'created'=>time()];
        self::save($record);
        return $record;
    }
    public static function access_allowed(string $token): bool {
        $grant = json_decode((string)get_config('webservice_trueagent', 'access_'.hash('sha256', $token)));
        if (!$grant) return true; // Existing native Moodle service tokens retain native authentication.
        if (!empty($grant->family)) {
            $family=json_decode((string)get_config('webservice_trueagent','family_'.$grant->family));
            if (!$family || !empty($family->revoked) || $family->expires<=time() ||
                    (!empty($family->clerklink) && !clerk_identity::grant_allowed($family))) return false;
        }
        $client = self::client($grant->client);
        return $grant->expires > time() && $grant->resource === self::resource() && $client && !empty($client->enabled);
    }
    public static function clerk_required(): bool {
        return (string)get_config('webservice_trueagent','clerk_oauth')==='1';
    }
    public static function metadata_url(): string {
        $r=parse_url(self::resource());
        return $r['scheme'].'://'.$r['host'].(isset($r['port'])?':'.$r['port']:'').
            '/.well-known/oauth-protected-resource'.$r['path'];
    }
    public static function challenge(): string {
        if (self::clerk_required()) return 'Bearer resource_metadata="'.self::metadata_url().'"';
        return 'Bearer resource_metadata="'.self::issuer().'/metadata.php?resource=1", scope="moodle"';
    }
    public static function routes(): string {
        global $CFG;
        $path = trim((string)parse_url($CFG->wwwroot, PHP_URL_PATH), '/');
        $target = '/'.($path === '' ? '' : $path.'/').'webservice/trueagent/metadata.php';
        $suffix = preg_quote(($path === '' ? '' : $path.'/').'webservice/trueagent', '~');
        return "# BEGIN TrueAgent OAuth discovery\nRewriteEngine On\n".
            'RewriteRule ^\\.well-known/oauth-authorization-server/'.$suffix.'$ '.$target." [END]\n".
            'RewriteRule ^\\.well-known/oauth-protected-resource/'.$suffix.'/server\\.php$ '.$target."?resource=1 [END]\n".
            "# END TrueAgent OAuth discovery\n";
    }
}
