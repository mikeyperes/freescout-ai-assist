<?php
/** Route a Core model request and return usage details to the editor. */
namespace Modules\HexawebAIAssist\Drivers;

use Modules\HexaCore\Core\Core;
use App\Option;
use GuzzleHttp\Promise\PromiseInterface;
use Modules\HexaCore\Core\Connection\Failure;
use Modules\HexaCore\Core\Connection\Result;
use Modules\HexaCore\Core\Contracts\AiModel;
use Modules\HexawebAIAssist\Logs\Pricing;
use Modules\HexawebAIAssist\Settings\Features;

/** Route a Core model request and return usage details to the editor. */
final class Dispatcher implements AiModel
{
    private ?array $receipt = null;

    /** Share only transport discovery across requests, keeping each error on its own receipt. */
    public function __construct(private FailureObserver $observer) {}

    /** Collect metadata only for an editor call, clearing it even on an exception. */
    public function complete(string $id, string $model, #[\SensitiveParameter] string $prompt): array
    {
        $this->receipt = [];
        try {
            $text = Core::ask(Features::ID, $prompt, $id.'/'.$model);
            return ['success'=>true, 'text'=>$text] + $this->receipt;
        } catch (\RuntimeException | \LogicException) {
            return ['success'=>false] + $this->receipt + ['error'=>ProviderError::UNKNOWN];
        } finally {
            $this->receipt = null;
        }
    }

    /** Accept provider/model or a bare model for the preferred provider. */
    public function ask(#[\SensitiveParameter] string $prompt, ?string $model = null): string
    {
        if (str_contains((string) $model, '/')) {
            [$id, $model] = explode('/', $model, 2);
        } else {
            $id = Catalog::preferred(Catalog::available());
        }
        $driver = Catalog::all()[$id] ?? throw new \InvalidArgumentException('Unknown provider.');
        $model ??= Catalog::model($id);
        if (!Catalog::valid($model) || !Features::on('model') || !Features::on($id)) {
            throw new \LogicException('Invalid model selection.');
        }
        $key = Credentials::read($id) ?? throw new \LogicException('Missing key.');
        $adapter = new $driver();
        $system = (string) Option::get($id.'_assist.system_prompt', '');
        $limit = (int) Option::get($id.'_assist.max_tokens', 0) ?: 1024;
        $body = $adapter->payload($model, $prompt, $system, $limit);
        if ($this->receipt !== null) {
            $request = json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $this->receipt = ['api_url'=>$driver::ENDPOINT,
                'request_json'=>ProviderError::sensitive($request, $key) ? '' : $request];
        }
        $result = $this->send($adapter, $key, $body);
        $raw = (string) $result->response->getBody();
        $data = json_decode($raw, true, 64);
        $data = is_array($data) ? $data : [];
        [$text, $input, $output] = $adapter->answer($data);
        if (!is_string($text) || trim($text) === '' || ProviderError::sensitive($raw, $key)
            || ProviderError::sensitive($text, $key)) {
            if ($this->receipt !== null) {
                $reason = $adapter->failure($result->status, $data, $key);
                $this->recordFailure($reason, $result->milliseconds);
            }
            throw new \RuntimeException('Invalid response.');
        }
        if ($this->receipt !== null) {
            $this->receipt += ['duration_ms'=>$result->milliseconds, 'raw'=>$raw,
                'input_tokens'=>(int) $input, 'output_tokens'=>(int) $output,
                'cost_usd'=>Pricing::cost($model, (int) $input, (int) $output, $driver::RATES)];
        }
        return trim($text);
    }

    /** Preserve Core policy and its one POST while collecting safe details only for editor calls. */
    private function send(Provider $driver, #[\SensitiveParameter] string $key, #[\SensitiveParameter] array $body): Result
    {
        $network = Core::network();
        $send = static fn () => $network->request(Features::ID, $driver::ID, 'POST', $driver::ENDPOINT,
            $driver->headers($key), $body, timeout: 30);
        if ($this->receipt === null) {
            return $send();
        }
        return $this->observer->during($driver::ENDPOINT, $send,
            function (Failure $failure, ?PromiseInterface $pending) use ($driver, $key) {
                $reason = FailureObserver::describe($driver, $failure->status, $pending, $key);
                $this->recordFailure($reason, $failure->milliseconds);
            });
    }

    /** Only the fixed hint is returned by Reply. History stores the separate diagnostic. */
    private function recordFailure(ProviderError $reason, int $milliseconds): void
    {
        $this->receipt += ['error'=>$reason->staff, 'diagnostic'=>$reason->detail, 'duration_ms'=>$milliseconds];
    }
}
