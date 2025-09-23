<?php
declare (strict_types = 1);

namespace Designerkarten\DWK\Api\PrintjobsClient;

use Psr\Http\Message\ResponseInterface;

/**
 * PrintjobsResponse
 *
 * Response wrapper for DWK Printjobs API calls.
 * Normalizes the PSR-7 Response into:
 *  - status code
 *  - headers
 *  - raw body (string)
 *  - decoded payload (array) if JSON
 *
 * Behavior:
 *  - If the body is valid JSON, it gets decoded into $data.
 *  - If the body is not valid JSON and the status code is non-200,
 *    a standardized error envelope is synthesized via createErrorMessage().
 *
 * Type aliases:
 * @phpstan-type HeaderMap      array<string, list<string>>
 * @phpstan-type AssocMixed     array<int|string, mixed>
 * @phpstan-type SuccessEnvelope array{message?: string, data?: AssocMixed}
 * @phpstan-type ErrorEnvelope   array{code?: int, message?: string, data?: AssocMixed}
 */
class PrintjobsResponse
{
    /** @var int HTTP status code */
    private int $statusCode;

    /** @var HeaderMap Response headers (PSR-7: array<string, string[]>) */
    private array $headers;

    /** @var string Raw (unmodified) response body */
    private string $body;

    /** @var array<string, mixed>|null Decoded JSON payload if available, otherwise null */
    private ?array $data;

    /**
     * Constructor.
     *
     * Parses the PSR-7 Response:
     *  - captures status, headers, and raw body
     *  - attempts to decode JSON (sets $data on success)
     *  - on invalid JSON and non-200 status, creates a standardized error envelope
     *
     * @param ResponseInterface $response PSR-7 response instance
     */
    public function __construct(ResponseInterface $response)
    {
        $this->statusCode = $response->getStatusCode();

        /** @var HeaderMap $headers */
        $headers       = $response->getHeaders(); // PSR-7: array<string, string[]>
        $this->headers = $headers;

        $this->body = (string) $response->getBody();

        $this->data = null;

        if ($this->body !== '') {
            try {
                /** @var mixed $decoded */
                $decoded = json_decode($this->body, true, flags: JSON_THROW_ON_ERROR);
                if (is_array($decoded)) {
                    /** @var array<string, mixed> $decoded */
                    $this->data = $decoded;
                }
            } catch (\JsonException) {
                // Not valid JSON.
                // Likely an HTML error page.
                if ($this->statusCode !== 200) {
                    // Build a standardized error structure.
                    $error =  $this->createErrorMessage($response);
                    /** @var array<string, mixed> $error */
                    $this->data = $error;

                }
            }
        }
    }

    /**
     * Get the HTTP status code.
     *
     * @return int HTTP status code (e.g., 200, 404)
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get response headers.
     *
     * @return HeaderMap Map of header name => list of values
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Check whether the response indicates success.
     *
     * Defines success as any 2xx status code.
     *
     * @return bool True if 200 <= status < 300, false otherwise
     */
    public function isOk(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    /**
     * Get the raw (unmodified) response body.
     *
     * @return string Raw body as received from the transport layer
     */
    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * Get the decoded payload as an associative array.
     *
     * Returns an empty array if there is no JSON payload.
     *
     * @return AssocMixed Decoded response data
     */
    public function toArray(): array
    {
        return $this->data ?? [];
    }

    /**
     * Get the payload as a JSON string.
     *
     * If decoding failed previously and an error envelope was synthesized,
     * that envelope will be used here. For 404 and similar, a standardized
     * error JSON is returned.
     *
     * @return string JSON representation of the payload; guaranteed to be a string
     */
    public function toJson(): string
    {
        $json = json_encode(
            $this->data ?? [],
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_INVALID_UTF8_SUBSTITUTE // prevents false for invalid UTF-8
        );

        return $json !== false ? $json : '[]'; // guaranteed string
    }

    // -------- Envelope helpers (success/error) --------

    /**
     * Extract the "success" envelope if present.
     *
     * Expected shape:
     *   {
     *     "success": {
     *       "message"?: string,
     *       "data"?: AssocMixed
     *     }
     *   }
     *
     * @return array{message?: string, data?: array<int|string, mixed>}|null
     */
    public function getSuccess(): ?array
    {
        $arr = $this->toArray();

        if (! isset($arr['success'])) {
            return null;
        }

        if (! is_array($arr['success'])) {
            return null;
        }

        return $this->typedArray($arr['success']);
    }

    /**
     * Extract the "error" envelope if present.
     *
     * Expected shape:
     *   {
     *     "error": {
     *       "code"?: int,
     *       "message"?: string,
     *       "data"?: AssocMixed
     *     }
     *   }
     *
     * @return array{message?: string, data?: array<int|string, mixed>}|null
     */
    public function getError(): ?array
    {
        $arr = $this->toArray();

        if (! isset($arr['error'])) {
            return null;
        }

        if (! is_array($arr['error'])) {
            return null;
        }

        return $this->typedArray($arr['error']);
    }

    /**
     * Build a strongly-typed envelope array from a loosely-typed array.
     *
     * Keeps only supported keys with expected types.
     *
     * @param array<mixed, mixed> $err Arbitrary array (usually the "success"/"error" payload)
     * @return array{message?: string, data?: array<int|string, mixed>}|null Normalized envelope or null if empty
     */
    private function typedArray(array $err): ?array
    {
        $out = [];

        if (isset($err['message']) && is_string($err['message'])) {
            $out['message'] = $err['message'];
        }

        if (isset($err['data']) && is_array($err['data'])) {
            /** @var array<int|string, mixed> $data */
            $data        = $err['data'];
            $out['data'] = $data;
        }

        return $out ?: null;
    }

    /**
     * Convenience accessor for a human-readable message.
     *
     * Returns "success.message" if present, otherwise "error.message",
     * otherwise null.
     *
     * @return string|null Message string if available, null otherwise
     */
    public function getMessage(): ?string
    {
        $succ = $this->getSuccess();
        if ($succ !== null && isset($succ['message'])) {
            return $succ['message'];
        }

        $err = $this->getError();
        if ($err !== null && isset($err['message'])) {
            return $err['message'];
        }

        return null;
    }

    /**
     * Convenience accessor for the "data" payload.
     *
     * Returns "success.data" or, if absent, "error.data".
     * Falls back to an empty array if neither is available.
     *
     * @return AssocMixed Data array (possibly empty)
     */
    public function getData(): array
    {
        $succ = $this->getSuccess();
        if ($succ !== null && isset($succ['data'])) {
            return $succ['data'];
        }

        $err = $this->getError();
        if ($err !== null && isset($err['data'])) {
            return $err['data'];
        }

        return [];
    }

    /**
     * Extract a "status" field from the data payload, if present.
     *
     * @return string|null Status value cast to string, or null if absent/invalid
     */
    public function getStatusField(): ?string
    {
        $data = $this->getData();
        if (isset($data['status']) && (is_string($data['status']) || is_int($data['status']))) {
            return (string) $data['status'];
        }
        return null;
    }

    /**
     * Create a standardized error envelope for non-JSON error responses.
     *
     * Used when the server returned a non-200 status and the body was not valid JSON
     * (e.g., HTML error pages). Maps common HTTP status codes to generic messages.
     *
     * Returned shape:
     *   {
     *     "error": {
     *       "code": int,
     *       "message": string
     *     }
     *   }
     *
     * @param ResponseInterface $response PSR-7 response to extract status code from
     * @return AssocMixed Standardized error payload
     */
    protected function createErrorMessage(ResponseInterface $response): array
    {
        $message = 'Error';

        $errors = [
            400 => 'Bad Request',
            404 => 'Not Found',
            403 => 'Forbidden',
            405 => 'Method Not Allowed',
            500 => 'Internal Server Error',
        ];

        if (isset($errors[$response->getStatusCode()])) {
            $message = $errors[$response->getStatusCode()];
        }

        return [
            'error' => [
                'code'    => $response->getStatusCode(),
                'message' => $message,
            ],
        ];
    }
}