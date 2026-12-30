<?php

declare(strict_types=1);

use PhpOpcua\Client\Client;
use PhpOpcua\Client\ClientBuilder;
use PhpOpcua\Client\ExtTransportHttps\Encoding\BinaryHttpsEncoding;
use PhpOpcua\Client\ExtTransportHttps\Exception\HttpsRequestException;
use PhpOpcua\Client\ExtTransportHttps\Exception\HttpsResponseTooLargeException;
use PhpOpcua\Client\ExtTransportHttps\Http\CurlHttpClient;
use PhpOpcua\Client\ExtTransportHttps\Http\HttpClientInterface;
use PhpOpcua\Client\ExtTransportHttps\Http\HttpRequest;
use PhpOpcua\Client\ExtTransportHttps\Http\HttpResponse;
use PhpOpcua\Client\ExtTransportHttps\HttpsTransport;

const HTTPS_ENDPOINT = 'opc.https://localhost:4852/UA/TestServer';

function httpsConnect(HttpClientInterface $http, ?Closure $configure = null): Client
{
    $builder = ClientBuilder::create()
        ->setTransport(new HttpsTransport($http, new BinaryHttpsEncoding(), HTTPS_ENDPOINT, timeoutSeconds: 10.0))
        ->setUserCredentials('admin', 'admin123');
    if ($configure !== null) {
        $configure($builder);
    }

    return $builder->connect(HTTPS_ENDPOINT);
}

/**
 * Real HTTP client whose network can be cut.
 */
function httpsBreakableClient(): HttpClientInterface
{
    return new class() implements HttpClientInterface {
        public int $failures = 0;

        private readonly CurlHttpClient $inner;

        public function __construct()
        {
            $this->inner = new CurlHttpClient(verifyTls: false);
        }

        public function post(HttpRequest $request, float $timeoutSeconds): HttpResponse
        {
            if ($this->failures > 0) {
                $this->failures--;

                throw new HttpsRequestException('network down');
            }

            return $this->inner->post($request, $timeoutSeconds);
        }

        public function close(): void
        {
            $this->inner->close();
        }
    };
}

/**
 * @return list<array{nodeId: string, attributeId: int}>
 */
function httpsLargeRead(): array
{
    return array_fill(0, 3000, ['nodeId' => 'i=2255', 'attributeId' => 13]);
}

describe('HTTPS Binary E2E against UA-.NETStandard', function () {

    it('connects, reads, reconnects and disconnects', function () {
        $client = httpsConnect(new CurlHttpClient(verifyTls: false));
        expect($client->read('i=2259')->getValue())->toBe(0);

        $client->reconnect();
        expect($client->read('i=2259')->getValue())->toBe(0);

        $client->disconnect();
        expect($client->isConnected())->toBeFalse();
    });

    it('retries after a network failure', function () {
        $http = httpsBreakableClient();
        $client = httpsConnect($http, fn (ClientBuilder $builder) => $builder->setAutoRetry(1));

        $http->failures = 1;
        expect($client->read('i=2259')->getValue())->toBe(0);
        $client->disconnect();
    });

    it('disconnects cleanly when the server is unreachable', function () {
        $http = httpsBreakableClient();
        $client = httpsConnect($http);

        $http->failures = PHP_INT_MAX;
        $client->disconnect();
        expect($client->isConnected())->toBeFalse();
    });

    it('reads a response larger than a UA-TCP chunk', function () {
        $client = httpsConnect(new CurlHttpClient(verifyTls: false));

        expect($client->readMulti(httpsLargeRead()))->toHaveCount(3000);
        $client->disconnect();
    });

    it('stops a response larger than the maximum message size', function () {
        $client = httpsConnect(
            new CurlHttpClient(verifyTls: false),
            fn (ClientBuilder $builder) => $builder->setMaxMessageSize(65536),
        );

        expect(fn () => $client->readMulti(httpsLargeRead()))->toThrow(HttpsResponseTooLargeException::class, '65536 bytes');
        $client->disconnect();
    });

    it('refuses an untrusted server certificate by default', function () {
        expect(fn () => httpsConnect(new CurlHttpClient()))->toThrow(HttpsRequestException::class, 'certificate');
    });
})->group('integration');
