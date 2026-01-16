<?php

namespace App\Services;

class SoapApiClient
{
    protected $client;

    public function __construct(string $wsdlPath, string $certPath, string $passphrase)
    {
        $sslOptions = [
            'ssl' => [
                'local_cert'       => $certPath,
                'passphrase'       => $passphrase,
                'verify_peer'      => false,
                'verify_peer_name' => false,
            ]
        ];

        $options = [
            'stream_context' => stream_context_create($sslOptions),
            'trace'          => true,
            'exceptions'     => true,
            'cache_wsdl'     => 0,
            'keep_alive'     => true,
        ];

        $this->client = new \SoapClient($wsdlPath, $options);
    }

    public function getFunctions(): array
    {
        return $this->client->__getFunctions();
    }

    public function call(string $method, array $params = [])
    {
        return $this->client->__soapCall($method, [$params]);
    }

    // Optional: expose last request/response for debugging
    public function getLastRequest(): string
    {
        return $this->client->__getLastRequest();
    }

    public function getLastResponse(): string
    {
        return $this->client->__getLastResponse();
    }
}
