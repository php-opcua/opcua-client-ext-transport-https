<?php

declare(strict_types=1);

namespace PhpOpcua\Client\ExtTransportHttps\Exception;

use PhpOpcua\Client\Exception\ConfigurationException;

/**
 * Raised when the transport is given an endpoint URL it cannot use.
 */
class HttpsConfigurationException extends ConfigurationException implements HttpsTransportException
{
}
