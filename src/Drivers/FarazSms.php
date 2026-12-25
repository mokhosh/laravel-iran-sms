<?php

namespace Mokhosh\Sms\Drivers;

use Illuminate\Support\Facades\Http;

class FarazSms extends Driver
{
    protected string $apiKey;

    protected string $baseUrl = 'https://api.farazsms.com';

    public function __construct()
    {
        $this->from = (string) config('sms.drivers.farazsms.from', '');
        $this->apiKey = (string) config('sms.drivers.farazsms.api_key', '');
    }

    public function handle(): void
    {
        $this->request('/ws/v1/sms/simple', [
            'text' => $this->text,
            'recipients' => [$this->to],
            'line_number' => $this->from,
            'number_format' => 'english',
        ]);
    }

    public function verify(string $number, string $template, ?array $parameters = null): void
    {
        $this->request('/ws/v1/sms/pattern', [
            'code' => $template,
            'attributes' => (object) ($parameters ?? []),
            'recipient' => $number,
            'line_number' => $this->from,
            'number_format' => 'english',
        ]);
    }

    protected function request(string $path, array $payload): void
    {
        Http::withHeaders([
            'Api-Key' => $this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->post($this->baseUrl.$path, $payload)->throw();
    }
}
