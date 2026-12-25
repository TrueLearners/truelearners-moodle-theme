<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace webservice_trueagent\local;
defined('MOODLE_INTERNAL') || die();

/** ChatGPT's file input is a short-lived URL, never a server path or a password. */
final class attachment_upload {
    public const HOSTS = "files.oaiusercontent.com\n*.oaiusercontent.com\n*.openaiusercontent.com\n*.blob.core.windows.net";
    public static function endpoint(string $url): array {
        if (strlen($url)>16384 || preg_match('/[\x00-\x20\x7f\\\\]/',$url)) throw new \invalid_parameter_exception('Invalid attachment URL');
        $parts=parse_url($url);
        if (!$parts || ($parts['scheme']??'')!=='https' || !empty($parts['user']) || !empty($parts['pass']) ||
                isset($parts['fragment']) || (isset($parts['port']) && $parts['port']!==443)) throw new \invalid_parameter_exception('Attachment downloads require direct HTTPS on port 443');
        $host=strtolower($parts['host']??'');$approved=false;
        $configured=get_config('webservice_trueagent','attachmenthosts');
        $hosts=$configured===false?self::HOSTS:(string)$configured;
        foreach (preg_split('/\R/',$hosts) as $rule) {
            $rule=strtolower(trim($rule));
            if ($rule!=='' && ($host===$rule || (str_starts_with($rule,'*.') &&
                    str_ends_with($host,substr($rule,1)) && $host!==substr($rule,2)))) $approved=true;
        }
        if (!$approved || !preg_match('/^[a-z0-9][a-z0-9.-]*[a-z0-9]$/D',$host)) throw new \invalid_parameter_exception('Attachment host is not approved. Request a fresh ChatGPT file URL, or ask the administrator to review Attachment download hosts.');
        $ips=gethostbynamel($host);
        if (!$ips) throw new \invalid_parameter_exception('Could not resolve the attachment host');
        foreach ($ips as $ip) if (!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)) {
            throw new \invalid_parameter_exception('Private or reserved attachment addresses are blocked');
        }
        return [$host,$ips[0]];
    }
    public static function import(array $file, int $timeout=90): array {
        if (!plugin_install::allowed()) throw new \invalid_parameter_exception('Only a current site administrator may upload plugin attachments');
        $url=$file['download_url']??null;$fileid=$file['file_id']??null;
        if (!is_string($url) || !is_string($fileid) || $fileid==='' || strlen($fileid)>256) throw new \invalid_parameter_exception('ChatGPT must supply the attached file download_url and file_id. Do not invent a URL or use a sandbox path.');
        [$host,$ip]=self::endpoint($url);
        $filename=$file['file_name']??'chatgpt-plugin.zip';
        if (!is_string($filename)) throw new \invalid_parameter_exception('Invalid attachment filename');
        // Preserve a harmless display name; uploaded bytes determine the actual package identity.
        $filename=preg_replace('/[^a-zA-Z0-9._ -]/','_',basename(str_replace('\\','/',$filename)));
        if (!preg_match('/^[a-zA-Z0-9]/',$filename)) $filename='plugin-'.$filename;
        if (strlen($filename)>160 || !preg_match('/\.zip$/iD',$filename)) throw new \invalid_parameter_exception('Attach a Moodle plugin ZIP file');
        $start=plugin_install::call('trueagent_plugin_upload_start',['filename'=>$filename,'bytes'=>plugin_install::LIMIT,'sha256'=>str_repeat('0',64)]);
        $record=plugin_install::read($start['upload_id']);
        $stream=null;$curl=null;
        try {
            $stream=fopen(plugin_install::zip($record),'wb');
            if (!$stream) throw new \invalid_parameter_exception('Cannot open attachment staging file');
            $written=0;$status=0;$exceeded=false;
            $curl=curl_init($url);
            curl_setopt_array($curl,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>max(1,min(90,$timeout)),
                CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_PROXY=>'',CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_RESOLVE=>[$host.':443:'.$ip],
                CURLOPT_USERAGENT=>'TrueAgent-Moodle-attachment/1.0',
                CURLOPT_HEADERFUNCTION=>static function($handle,string $header) use (&$status,&$exceeded): int {
                    if (preg_match('~^HTTP/\S+\s+(\d{3})~i',$header,$match)) $status=(int)$match[1];
                    if (preg_match('/^Content-Length:\s*(\d+)/i',$header,$match) && (int)$match[1]>plugin_install::LIMIT) {$exceeded=true;return 0;}
                    return strlen($header);
                },
                CURLOPT_WRITEFUNCTION=>static function($handle,string $bytes) use ($stream,&$written,&$status,&$exceeded): int {
                    if ($status!==200) return 0;
                    if ($written+strlen($bytes)>plugin_install::LIMIT) {$exceeded=true;return 0;}
                    $count=fwrite($stream,$bytes);$written+=$count?:0;
                    return $count===false?0:$count;
                }]);
            $ok=curl_exec($curl);
            $code=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);
            fclose($stream);$stream=null;
            if ($exceeded) throw new \invalid_parameter_exception('Attached ZIP exceeds the 50 MiB limit');
            if ($ok===false || $code!==200 || $written<1) throw new \invalid_parameter_exception('Could not download the attachment. Its link may have expired, redirected or been blocked by hosting. Have ChatGPT refresh the file reference, or reattach the ZIP; no installation was performed.');
            $record->bytes=$written;$record->received=$written;$record->sha256=hash_file('sha256',plugin_install::zip($record));
            plugin_install::save($record);
            return plugin_install::call('trueagent_plugin_validate',['upload_id'=>$record->id]);
        } catch (\Throwable $error) {
            foreach ([plugin_install::zip($record),plugin_install::directory().'/'.$record->id.'.json'] as $path) if (is_file($path)) unlink($path);
            throw $error;
        } finally {
            if (is_resource($stream)) fclose($stream);
            if ($curl!==null) curl_close($curl);
        }
    }
}
