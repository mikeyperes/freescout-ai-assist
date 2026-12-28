<?php
/** Retain only the failed result of an editor POST while Core handles the transport. */
namespace Modules\HexawebAIAssist\Drivers;

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\PromiseInterface;
use Modules\HexaCore\Core\Connection\Failure;
use Modules\HexaCore\Core\Connection\Result;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/** Observe the current model endpoint only, without replacing the shared HTTPS client. */
final class FailureObserver
{
    private \WeakMap $handlers;

    /** Keep no client alive beyond its normal lifetime. */
    public function __construct()
    {
        $this->handlers = new \WeakMap();
    }

    /** Remember available Guzzle stacks without reading any traffic. */
    public function remember(Client $client): void
    {
        $stack = $client->getConfig('handler');
        if ($stack instanceof HandlerStack) {
            $this->handlers[$stack] = true;
        }
    }

    /** Install a temporary read-only tap around exactly one synchronous editor call. */
    public function during(string $endpoint, callable $send, callable $failed): Result
    {
        // Summary: preserve an error description before Core discards the upstream response.
        // Issue: Core deliberately exposes only status and duration, losing the reason for a refusal.
        // Solution: inspect the settled promise for this POST only and always detach the tap.
        // Test: FailureTest covers HTTP errors, network failures, isolation and no retries.
        $pending = null;
        $tap = Middleware::tap(null, static function (RequestInterface $request, array $options, PromiseInterface $promise)
            use ($endpoint, &$pending) {
            if ($request->getMethod() === 'POST' && (string) $request->getUri() === $endpoint) {
                $pending = $promise;
            }
        });
        try {
            foreach ($this->handlers as $stack=>$unused) {
                $stack->push($tap);
            }
            return $send();
        } catch (Failure $error) {
            $failed($error, $pending);
            throw $error;
        } finally {
            foreach ($this->handlers as $stack=>$unused) {
                $stack->remove($tap);
            }
        }
    }

    /** Read only a completed transfer, never reissue a request or serialize the network exception. */
    public static function describe(Provider $driver, int $status, ?PromiseInterface $pending,
        #[\SensitiveParameter] string $key): ProviderError
    {
        $data = [];
        try {
            if ($pending && $pending->getState() !== 'pending') {
                $response = $pending->wait();
                if ($response instanceof ResponseInterface) {
                    $stream = $response->getBody();
                    if ($stream->isSeekable()) {
                        $stream->rewind();
                    }
                    $decoded = json_decode($stream->read(65536), true, 24);
                    $data = is_array($decoded) ? $decoded : [];
                }
            }
        } catch (\Throwable $reason) {
            if ($status === 0 && (str_ends_with(get_class($reason), 'TimeoutException')
                || preg_match('/timed?\s*out|curl error 28\b/i', $reason->getMessage()))) {
                return ProviderError::from(0, $key, ProviderError::TIMEOUT);
            }
        }
        return $driver->failure($status, $data, $key);
    }
}
