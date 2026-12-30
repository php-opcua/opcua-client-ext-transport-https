---
eyebrow: 'Docs · Reference'
lede:    'Every exception the HTTPS transport can raise — a common interface and six classes, each extending the matching exception of the core.'

see_also:
  - { href: '../api/transport.md',           meta: '4 min' }
  - { href: '../api/encoding-strategies.md', meta: '3 min' }

prev: { label: 'Connection pooling', href: '../recipes/connection-pooling.md' }
next: { label: 'No next page', href: '#' }
---

# Exceptions

All classes live under `PhpOpcua\Client\ExtTransportHttps\Exception\` and
implement the interface `HttpsTransportException`. Each one also extends the
exception the core uses for the same situation, so code written for
`opc.tcp://` keeps working.

| Exception | Extends (core) | Raised when |
| --- | --- | --- |
| `HttpsRequestException` | `ConnectionException` | network or TLS failure, `receive()` without a pending response |
| `HttpsStatusException` | `ConnectionException` | non-2xx HTTP response |
| `HttpsConfigurationException` | `ConfigurationException` | invalid endpoint URL |
| `HttpsResponseTooLargeException` | `ProtocolException` | response larger than the negotiated limit |
| `EncodingException` | `EncodingException` | the strategy could not encode or decode |
| `UnsupportedEncodingException` | `EncodingException` | the strategy does not support a message |

Because request and status failures are `ConnectionException`s, the core
retries them according to `setAutoRetry()` and the retry limits of each
service, and `disconnect()` completes even when the server is down.

Catch `HttpsTransportException` for a single branch, or a specific class to
react differently.

## `HttpsRequestException`

Raised by the HTTP client backend when the request cannot complete
at the network layer:

- DNS resolution failure
- TLS handshake refused
- Connection timeout
- Read timeout
- Connection reset

`CurlHttpClient` builds the message in the form
`cURL request to <url> failed: [<errno>] <error>`.

No `HttpResponse` is available — that's the whole point of the
exception. Pair with `HttpsRequestFailed` event (statusCode = 0).

## `HttpsStatusException`

Raised when the HTTP layer succeeded but the server returned a
non-2xx status. Carries the status code and the response body so the
caller can route on it (`401` → re-auth, `503` → backoff, …) or
quote the body in logs.

<!-- @code-block language="php" label="public state" -->
```php
public readonly int $statusCode;
public readonly string $responseBody;
```
<!-- @endcode-block -->

For HTTPS Binary, UA-.NETStandard's `HttpsTransportListener` returns:

- `400 Bad Request` for unsupported Content-Type or malformed buffer
- `401 Unauthorized` when mTLS is required but the client cert is
  missing or mismatched against `CreateSessionRequest.ClientCertificate`
- `405 Method Not Allowed` for non-POST requests
- `500 Internal Server Error` for unhandled exceptions during request processing
- `501 Not Implemented` when no callback is wired

## `EncodingException`

Raised by `HttpsEncodingStrategy::encodeRequest()` /
`decodeResponse()` / `fakeAcknowledge()` when the input is structurally
invalid:

- Frame shorter than the expected prefix (`encodeRequest`)
- MessageType not in the accepted set (`encodeRequest`)
- Empty HTTP response body (`decodeResponse`)
- Wrong or truncated HEL frame (`fakeAcknowledge`)

## `UnsupportedEncodingException`

Raised by strategies that *deliberately* do not implement a given
service message yet. At the moment:

- `JsonHttpsEncoding` raises it when `encodeRequest()` receives a frame
  whose binary TypeId has no registered `ServiceCodecInterface` (the
  only codec registered by default is `GetEndpointsCodec`), or when
  `decodeResponse()` receives a JSON envelope with a `TypeId.Id` not in
  the registry. See [HTTPS JSON status](../implementations/json.md) for
  the recipe to register additional codecs.

<!-- @callout variant="note" -->
`BinaryHttpsEncoding` does not raise this exception — its support is
complete for the §7.4.4 surface.
<!-- @endcallout -->

## Catch hierarchy at a glance

| Application intent | Catch |
| --- | --- |
| Any transport failure | `HttpsTransportException` |
| Retry on network blips | `HttpsRequestException` |
| Route on HTTP status code | `HttpsStatusException` |
| Distinguish wire-format from policy failures | `EncodingException` vs `HttpsStatusException` |
| Detect missing strategy support | `UnsupportedEncodingException` |
