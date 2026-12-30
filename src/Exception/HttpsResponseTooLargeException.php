<?php

declare(strict_types=1);

namespace PhpOpcua\Client\ExtTransportHttps\Exception;

use PhpOpcua\Client\Exception\ProtocolException;

/**
 * Raised when a response is larger than the maximum message size of the client.
 *
 * @see \PhpOpcua\Client\ClientBuilder::setMaxMessageSize()
 */
class HttpsResponseTooLargeException extends ProtocolException implements HttpsTransportException
{
}
