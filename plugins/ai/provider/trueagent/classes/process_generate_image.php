<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace aiprovider_trueagent;

defined('MOODLE_INTERNAL') || die();

final class process_generate_image extends \aiprovider_openai\process_generate_image {
    protected function get_endpoint(): \Psr\Http\Message\UriInterface {
        return new \GuzzleHttp\Psr7\Uri('https://api.openai.com/v1/images/generations');
    }
    protected function get_model(): string {
        return $this->provider->image_profile()->model;
    }
    protected function query_ai_api(): array {
        try {
            return parent::query_ai_api();
        } catch (\Throwable $exception) {
            return ['success'=>false,'errorcode'=>502,'errormessage'=>'The configured image model did not return an image.'];
        }
    }
    protected function handle_api_error(\Psr\Http\Message\ResponseInterface $response): array {
        return ['success'=>false,'errorcode'=>$response->getStatusCode(),'errormessage'=>'The configured image model rejected the request.'];
    }
}
