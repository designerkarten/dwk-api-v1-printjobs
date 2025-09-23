<?php
declare (strict_types = 1);

namespace Designerkarten\DWK\Api\PrintjobsClient;

use Designerkarten\DWK\Api\PrintjobsClient\Enum\PrintjobsStates;
use Designerkarten\DWK\Api\PrintjobsClient\Exception\ApiException;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;

/**
 * PrintjobsClient
 *
 * Guzzle-based DWK Printjobs API client.
 *
 * Endpoints:
 * - GET   /info/printjobs/objectmap
 * - PATCH /printjobs/{id}/state
 * - GET   /printjobs/{id}/state/history
 *
 * Note: The client throws an ApiException only for transport-level errors (network/DNS/timeout).
 * 4xx/5xx responses are returned as PrintjobsResponse and can be inspected via
 * ->getError(), ->getMessage(), ->toArray(), ->toJson().
 */
final class PrintjobsClient
{
    private string $baseUri;

    private string $token;

    /** @var array<string,mixed> Additional Guzzle options */
    private array $clientOptions;

    /** @var bool Whether to verify SSL certificates (true) or not (false) */
    private bool $verify = true;

    /** @var ClientInterface|null Optional injected HTTP client (useful for tests/DI) */
    private ?ClientInterface $httpClient;

    /**
     * Constructor.
     *
     * @param string                $baseUri       e.g. https://api.domain.tld/v1/
     * @param string                $token         Bearer token (without the 'Bearer ' prefix)
     * @param ClientInterface|null  $httpClient    Optional custom Guzzle client (for tests/DI)
     * @param array<string,mixed>   $clientOptions Additional Guzzle options (override defaults)
     */
    public function __construct(
        string $baseUri,
        string $token,
        ?ClientInterface $httpClient = null,
        array $clientOptions = []
    ) {
        $this->baseUri       = $baseUri;
        $this->token         = $token;
        $this->httpClient    = $httpClient;
        $this->clientOptions = $clientOptions;
    }

    /**
     * Enable/disable SSL verification.
     *
     * When disabled (false), HTTPS certificate verification is turned off.
     * Use with caution and only in trusted environments (e.g., local testing).
     *
     * @param bool $state True to verify SSL certificates, false to disable verification.
     * @return self Fluent interface
     */
    public function verify(bool $state = true): self
    {
        $this->verify = $state;
        return $this;
    }

    /**
     * Build and return a configured Guzzle client.
     *
     * Merges class defaults with any user-provided $clientOptions. If a custom
     * ClientInterface was injected via constructor, that instance is returned.
     *
     * @return ClientInterface Configured HTTP client
     */
    protected function getClient(): ClientInterface
    {
        $defaults = [
            'base_uri'    => rtrim($this->baseUri, '/') . '/',
            'verify'      => $this->verify, // bool|string (path) is valid in Guzzle
            'headers'     => [
                'Authorization' => 'Bearer ' . $this->token,
                'Accept'        => 'application/json',
                'Content-Type'  => 'application/json',
                'User-Agent'    => 'DWK-Printjobs-PHP-Client/1.0',
            ],
            'http_errors' => false,
            'timeout'     => 15,
        ];

        $options = array_replace_recursive($defaults, $this->clientOptions);

        return $this->httpClient ?? new GuzzleClient($options);
    }

    /**
     * Fetch the object map.
     *
     * Example contents: product types, formats, fold models, substrates, etc.
     * GET /info/printjobs/objectmap
     *
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function getObjectMap(): PrintjobsResponse
    {
        $resp = $this->request('GET', 'info/printjobs/objectmap');
        return new PrintjobsResponse($resp);
    }

    /**
     * Retrieve the state history of a print job.
     * GET /printjobs/{id}/state/history
     *
     * @param int $id Print job ID
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function getHistory(int $id): PrintjobsResponse
    {
        $resp = $this->request('GET', "printjobs/{$id}/state/history");
        return new PrintjobsResponse($resp);
    }

    /**
     * Update the state of a print job (generic).
     * PATCH /printjobs/{id}/state
     *
     * @param int                   $id     Print job ID
     * @param int                   $status Target status code (see PrintjobsStates enum)
     * @param array<string,mixed>   $extra  Additional payload fields to merge into the request body
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function updateStatus(int $id, int $status, array $extra = []): PrintjobsResponse
    {
        $payload = array_merge(['status' => $status], $extra);
        $resp    = $this->request('PATCH', "printjobs/{$id}/state", ['json' => $payload]);

        return new PrintjobsResponse($resp);
    }

    /**
     * Confirm order.
     *
     * Confirms the print job with a production-side job identifier and the final price.
     *
     * @param int    $id     Print job ID
     * @param string $jobId  Production system job identifier
     * @param float  $price  Confirmed price (gross or net as defined by API contract)
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function confirm(int $id, string $jobId, float $price): PrintjobsResponse
    {
        return $this->updateStatus($id, PrintjobsStates::CONFIRMED->value, [
            'job_id' => $jobId,
            'price'  => $price,
        ]);
    }

    /**
     * Reject order.
     *
     * Marks the print job as rejected and provides a human-readable reason.
     *
     * @param int    $id       Print job ID
     * @param string $message  Rejection reason/message
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function reject(int $id, string $message): PrintjobsResponse
    {
        return $this->updateStatus($id, PrintjobsStates::REJECTED->value, [
            'message' => $message,
        ]);
    }

    /**
     * Confirm cancellation.
     *
     * Confirms that the cancellation of the order has been processed.
     *
     * @param int $id Print job ID
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function cancellationConfirm(int $id): PrintjobsResponse
    {
        return $this->updateStatus($id, PrintjobsStates::CANCELED_CONFIRMED->value);
    }

    /**
     * Report an error/exception.
     *
     * Reports an exceptional condition for the print job with a descriptive message.
     *
     * @param int    $id       Print job ID
     * @param string $message  Error/exception description
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function reportException(int $id, string $message): PrintjobsResponse
    {
        return $this->updateStatus($id, PrintjobsStates::EXCEPTION->value, [
            'msg' => $message,
        ]);
    }

    /**
     * Production started.
     *
     * Indicates that printing/production has begun.
     *
     * @param int $id Print job ID
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function productionStarted(int $id): PrintjobsResponse
    {
        return $this->updateStatus($id, PrintjobsStates::PRODUCTION_STARTED->value);
    }

    /**
     * Further processing started.
     *
     * Indicates that post-press/finishing steps have begun.
     *
     * @param int $id Print job ID
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function furtherProcessingStarted(int $id): PrintjobsResponse
    {
        return $this->updateStatus($id, PrintjobsStates::FURTHER_PROCESSING_STARTED->value);
    }

    /**
     * Shipping preparation.
     *
     * Indicates that packaging and preparation for shipment have started.
     *
     * @param int $id Print job ID
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function shippingPreparationStarted(int $id): PrintjobsResponse
    {
        return $this->updateStatus($id, PrintjobsStates::SHIPPING_PREPARATION->value);
    }

    /**
     * Shipping label created (tracking_id required).
     *
     * Attaches the carrier tracking identifier to the job once a label is created.
     *
     * @param int    $id          Print job ID
     * @param string $trackingId  Carrier tracking ID
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function shippingLabelCreated(int $id, string $trackingId): PrintjobsResponse
    {
        return $this->updateStatus($id, PrintjobsStates::SHIPPING_LABEL_CREATED->value, [
            'tracking_id' => $trackingId,
        ]);
    }

    /**
     * Shipped.
     *
     * Indicates that the shipment has left the facility.
     *
     * @param int $id Print job ID
     * @return PrintjobsResponse API response wrapper
     * @throws ApiException On transport errors (network/DNS/timeout)
     */
    public function shipped(int $id): PrintjobsResponse
    {
        return $this->updateStatus($id, PrintjobsStates::SHIPPED->value);
    }

    /**
     * Executes the HTTP request and wraps transport errors.
     *
     * Uses the configured Guzzle client to perform the request. API-level errors (HTTP 4xx/5xx)
     * are returned as-is in the ResponseInterface; transport-level errors are converted to ApiException.
     *
     * @param string                $method  HTTP method (GET, PATCH, etc.)
     * @param string                $uri     Relative endpoint path (without base URI)
     * @param array<string,mixed>   $options Guzzle request options (e.g., 'json' payload)
     * @return ResponseInterface Raw HTTP response from the API
     * @throws ApiException On transport errors (DNS resolution failure, timeouts, etc.)
     */
    private function request(string $method, string $uri, array $options = []): ResponseInterface
    {
        try {
            return $this->getClient()->request($method, $uri, $options);
        } catch (GuzzleException $e) {
            throw new ApiException('HTTP transport error: ' . $e->getMessage());
        }
    }
}
