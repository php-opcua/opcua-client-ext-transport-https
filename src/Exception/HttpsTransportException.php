<?php

declare(strict_types=1);

namespace PhpOpcua\Client\ExtTransportHttps\Exception;

use Throwable;

/**
 * Common type of every exception raised by the HTTPS transport.
 *
 * Each class also extends the matching `opcua-client` exception, so the core
 * handles it like the same problem on `opc.tcp://`: a request that did not
 * complete is a {@see \PhpOpcua\Client\Exception\ConnectionException}, which
 * the client can retry after reconnecting.
 */
interface HttpsTransportException extends Throwable
{
}
