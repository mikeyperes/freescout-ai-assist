<?php
/** Route a Core model request and return usage details to the editor. */
namespace Modules\HexawebAIAssist\Drivers;

use Modules\HexaCore\Core\Core;
use App\Option;
use Modules\HexaCore\Core\Contracts\AiModel;
use Modules\HexawebAIAssist\Logs\Pricing;
use Modules\HexawebAIAssist\Settings\Features;

/** Route a Core model request and return usage details to the editor. */
final class Dispatcher implements AiModel
{
    private ?array $receipt = null;

    /** Collect metadata only for an editor call, clearing it even on an exception. */
    public function complete(string $id, string $model, #[\SensitiveParameter] string $prompt): array
    {
        $this->receipt = [];
        try {
            $text = Core::ask(Features::ID, $prompt, $id.'/'.$model);
            return ['success'=>true, 'text'=>$text] + $this->receipt;
        } catch (\RuntimeException | \LogicException) {
            return ['success'=>false, 'error'=>'AI request failed.'] + $this->receipt;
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
            $this->receipt = ['api_url'=>$driver::ENDPOINT, 'request_json'=>json_encode($body, JSON_PRETTY_PRINT)];
        }
        $result = Core::network()->request(Features::ID, $id, 'POST', $driver::ENDPOINT,
            $adapter->headers($key), $body, timeout: 30);
        $raw = (string) $result->response->getBody();
        if (str_contains($raw, $key)) {
            throw new \RuntimeException('Invalid response.');
        }
        [$text, $input, $output] = $adapter->answer(json_decode($raw, true, 512, JSON_THROW_ON_ERROR));
        if (!is_string($text) || trim($text) === '') {
            throw new \RuntimeException('Empty response.');
        }
        if ($this->receipt !== null) {
            $this->receipt += ['duration_ms'=>$result->milliseconds, 'raw'=>$raw,
                'input_tokens'=>(int) $input, 'output_tokens'=>(int) $output,
                'cost_usd'=>Pricing::cost($model, (int) $input, (int) $output, $driver::RATES)];
        }
        return trim($text);
    }
}
