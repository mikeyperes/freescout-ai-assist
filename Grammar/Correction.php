<?php
/** Correct a text on the website through the same calls the phone app uses. */
namespace Modules\HexawebAIAssist\Grammar;

use App\Module;
use app_hexa_package_engine\Callers\Authenticator;
use app_hexa_package_engine\Callers\Caller;
use app_hexa_package_engine\Callers\CallerKind;
use app_hexa_package_engine\Engine;
use app_hexa_package_engine\Errors\ApiError;
use app_hexa_package_engine\Http\Context;
use app_hexa_package_engine\Http\Request;
use app_hexa_package_engine\Security\Validator;
use Modules\HexaCore\Core\Core;
use Modules\HexawebAIAssist\Drivers\PhoneKeys;
use Modules\HexawebAIAssist\Settings\Features;

/**
 * Correct a text on the website through the same calls the phone app uses. The styles, their instructions, the longest
 * text, the AI service, its model and its key all belong to those calls. Nothing of them is repeated here, so a style
 * added for the app is on the website as well.
 */
final class Correction
{
    private const STATUS = ['GET', '/m/grammar-fix'];
    private const FIX = ['POST', '/m/grammar-fix/fix'];
    private const NO_API = 'Grammar correction is not available on this help desk. It needs the "Mobile app & API" module. Ask an administrator.';
    private const NO_KEY = 'Grammar correction has no AI key yet. An administrator can add one under Manage, "Mobile app & API".';

    /** Whether the button belongs on this person's pages: both switches are on and they are not viewing as a colleague. */
    public static function offered(): bool
    {
        if (!auth()->check() || !Features::on('polish') || !Features::on('model')) {
            return false;
        }
        try {
            Core::access()->requireWrite();
            return true;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException) {
            return false;
        }
    }

    /** The styles on offer, or the plain reason why there are none, so the button never opens onto nothing. */
    public function status(): array
    {
        $this->allow();
        $status = $this->call(self::STATUS, []);
        if ($status === null) {
            return ['available'=>false, 'styles'=>[], 'msg'=>self::NO_API];
        }
        return $status + ['msg'=>$status['available'] ? '' : self::NO_KEY];
    }

    /** The corrected text and whether anything changed, or the reason the app would show. */
    public function fix(mixed $text, mixed $style): array
    {
        $this->allow();
        $input = array_filter(['text'=>$text, 'style'=>$style], static fn ($value) => $value !== null);
        try {
            $answer = $this->call(self::FIX, $input);
        } catch (ApiError $error) {
            $this->record($input, 'failed');
            return ['status'=>'error', 'msg'=>implode(' ', $error->fields) ?: $error->getMessage()];
        }
        if ($answer === null) {
            return ['status'=>'error', 'msg'=>self::NO_API];
        }
        $this->record($input, $answer['changed'] ? 'changed' : 'nothing to fix');
        return ['status'=>'success'] + $answer;
    }

    /** Refuse direct requests while the button itself would be hidden. */
    private function allow(): void
    {
        Core::access()->requireWrite();
        abort_unless(self::offered(), 403);
    }

    /**
     * Run one of the app's calls as the signed-in person, with the app's own checks of what was sent. Null means this
     * help desk has no such call. The website's session has already proven who is asking, so the phone's sign-in is
     * the only step left out.
     */
    private function call(array $which, array $input): ?array
    {
        if (!Module::isActive('hexacoreapi') || !class_exists(Engine::class) || !app()->bound(Engine::class)) {
            return null;
        }
        [$method, $path] = $which;
        [$call, $params] = app(Engine::class)->registry->match($method, $path) ?? [null, []];
        $caller = new Caller(CallerKind::Person, 'web', (string) auth()->id(), [Authenticator::ACCOUNT_SCOPE]);
        if ($call === null || !$call->accepts(CallerKind::Person) || !$caller->can((string) $call->scope)) {
            return null;
        }
        (new PhoneKeys())->lend();
        $body = $input === [] ? '' : json_encode($input, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        $request = new Request($method, $path, [], [], $body, (string) request()->ip(), true);
        $checked = Validator::body($body, $call->fields, $call->isWrite());
        return ($call->handler)(new Context($request, $call, $caller, $params, $checked, time()))->data();
    }

    /**
     * One activity line for each correction: who, which style, how long and how it ended, never the text. FreeScout's
     * own log is used because Core's event log keeps no details beyond the event's name.
     */
    private function record(array $input, string $result): void
    {
        $person = auth()->user();
        activity('ai_assist')->causedBy($person)->withProperties([
            'by_user_name'=>$person->getFullName(),
            'style'=>is_string($input['style'] ?? null) ? mb_substr($input['style'], 0, 40) : 'default',
            'characters'=>is_string($input['text'] ?? null) ? mb_strlen($input['text']) : 0,
            'result'=>$result,
        ])->log('Grammar correction');
    }
}
