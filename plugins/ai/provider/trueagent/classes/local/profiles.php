<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace aiprovider_trueagent\local;

defined('MOODLE_INTERNAL') || die();

final class profiles {
    public const COMPONENT = 'aiprovider_trueagent';
    public const HOSTS = ['cloudflare'=>'Cloudflare Workers AI', 'openrouter'=>'OpenRouter', 'groq'=>'Groq', 'openai'=>'OpenAI'];
    public const PURPOSES = ['search'=>'TrueAgent search', 'generate_text'=>'Moodle generate text', 'summarise_text'=>'Moodle summarise text', 'generate_image'=>'Moodle generate image (OpenAI)'];

    public static function all(?string $purpose = null): array {
        $profiles = [];
        foreach ((array)get_config(self::COMPONENT) as $key=>$value) {
            if (!preg_match('/^profile_(p[a-f0-9]{24})$/D', $key, $match)) {
                continue;
            }
            $profile = json_decode($value);
            if ($profile && isset(self::HOSTS[$profile->host]) &&
                    ($purpose === null || ($profile->enabled && in_array($purpose, $profile->purposes, true)))) {
                $profiles[$match[1]] = $profile;
            }
        }
        uasort($profiles, fn($a,$b)=>[$a->priority, $a->label] <=> [$b->priority, $b->label]);
        return $profiles;
    }

    public static function endpoint(\stdClass $profile): string {
        return match ($profile->host) {
            'cloudflare' => preg_match('/^[a-f0-9]{32}$/iD', $profile->account)
                ? 'https://api.cloudflare.com/client/v4/accounts/'.$profile->account.'/ai/v1/chat/completions'
                : throw new \InvalidArgumentException('Missing Cloudflare account ID'),
            'openrouter' => 'https://openrouter.ai/api/v1/chat/completions',
            'groq' => 'https://api.groq.com/openai/v1/chat/completions',
            'openai' => 'https://api.openai.com/v1/chat/completions',
        };
    }

    public static function request(\stdClass $profile, string $instruction, string $prompt, int $tokens): array {
        global $CFG;
        require_once($CFG->libdir.'/filelib.php');
        $client = new \curl();
        $client->setHeader(['Content-Type: application/json', 'Authorization: Bearer '.$profile->key]);
        $payload = json_encode(['model'=>$profile->model, 'messages'=>[
            ['role'=>'system','content'=>$instruction], ['role'=>'user','content'=>$prompt],
        ], 'max_tokens'=>$tokens], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        $raw = $client->post(self::endpoint($profile), $payload, [
            'CURLOPT_TIMEOUT'=>18,'CURLOPT_CONNECTTIMEOUT'=>4,'CURLOPT_FOLLOWLOCATION'=>false,
        ]);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $data = $decoded['result'] ?? $decoded;
        $choice = $data['choices'][0] ?? [];
        $text = $choice['message']['content'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            return ['success'=>false,'errorcode'=>502,'errormessage'=>'The configured AI model did not return text.'];
        }
        return ['success'=>true,'id'=>(string)($data['id'] ?? ''),
            'fingerprint'=>(string)($data['system_fingerprint'] ?? ''),'generatedcontent'=>$text,
            'finishreason'=>(string)($choice['finish_reason'] ?? 'stop'),
            'prompttokens'=>(int)($data['usage']['prompt_tokens'] ?? 0),
            'completiontokens'=>(int)($data['usage']['completion_tokens'] ?? 0)];
    }
}
