<?php
/** Exercise the real editor and Core request path against failed offline responses. */
namespace Modules\HexawebAIAssist\Tests;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\DB;
use Modules\HexawebAIAssist\Drivers\Catalog;
use Modules\HexawebAIAssist\Drivers\Credentials;
use Modules\HexawebAIAssist\Drivers\ProviderError;

/** Check provider-specific diagnostics and the smaller staff response independently. */
final class FailureTest
{
    /** Verify both drivers using realistic error envelopes and no real credentials. */
    public function run(Desk $desk): void
    {
        foreach (['claude','gpt'] as $id) {
            $cases = $id === 'claude' ? [
                [400, 'invalid_request_error', null, 'Your credit balance is too low to access the API.', ProviderError::CREDITS],
                [401, 'authentication_error', null, 'Invalid credentials.', ProviderError::KEY],
                [429, 'rate_limit_error', null, 'Rate exceeded.', ProviderError::RATE],
                [529, 'overloaded_error', null, 'Overloaded.', ProviderError::UNREACHABLE],
            ] : [
                [429, 'insufficient_quota', 'insufficient_quota', 'You have no credits remaining.', ProviderError::CREDITS],
                [401, 'invalid_request_error', 'invalid_api_key', 'Incorrect key.', ProviderError::KEY],
                [429, 'requests', 'rate_limit_exceeded', 'Rate exceeded.', ProviderError::RATE],
                [503, 'server_error', null, 'Unavailable.', ProviderError::UNREACHABLE],
            ];
            $cases[] = [504, 'gateway_error', null, 'Gateway timeout.', ProviderError::TIMEOUT];
            $cases[] = [400, 'invalid_request_error', null, 'Unsupported field.', ProviderError::UNKNOWN];
            foreach ($cases as [$status,$type,$code,$message,$hint]) {
                $payload = ['error'=>compact('type','code','message')];
                if ($id === 'claude') {
                    $payload['type'] = 'error';
                }
                $record = $this->submit($desk,$id,new Response($status,[],json_encode($payload)),$hint);
                $desk->check('errors', $id.' '.$status.' '.$type, str_contains($record,'HTTP '.$status)
                    && str_contains($record,'type='.$type) && str_contains($record,'message='.$message)
                    && (!$code || str_contains($record,'code='.$code)));
            }
            $this->network($desk,$id);
            $this->redaction($desk,$id);
            $this->coreRefusal($desk,$id);
        }
        $admin = $desk->visit('/hexaweb/ai/logs')->getContent();
        $desk->check('errors','admin sees safe details for both drivers',str_contains($admin,'You have no credits remaining.')
            && str_contains($admin,'Your credit balance is too low') && !str_contains($admin,'header-canary'),true);
        $before = DB::table('ai_request_logs')->count();
        $desk->switches(['logs'=>false]);
        $desk->mock->append(new Response(429));
        $result = $desk->post('compose',['prompt'=>'Test']);
        $desk->check('errors','logging disabled still gives a hint', $result['msg']===ProviderError::RATE
            && DB::table('ai_request_logs')->count()===$before);
        $desk->switches(['logs'=>true]);
        $desk->answer('Recovered');
        $next = $desk->post('compose',['prompt'=>'Test']);
        $desk->check('errors','next response has no stale diagnostic', $next['text']==='Recovered'
            && !isset($next['msg']) && DB::table('ai_request_logs')->orderByDesc('id')->first()->error_message===null);
    }

    /** A malformed body or network exception must not expose arbitrary upstream text. */
    private function network(Desk $desk, string $id): void
    {
        $request = new Request('POST','https://example.invalid/');
        foreach (['Connection refused'=>ProviderError::UNREACHABLE, 'cURL error 28: Operation timed out'=>ProviderError::TIMEOUT] as $error=>$hint) {
            $record = $this->submit($desk,$id,new ConnectException($error.' header-canary',$request),$hint);
            $desk->check('errors',$id.' '.$error,str_contains($record,$hint) && !str_contains($record,'header-canary'));
        }
        $record = $this->submit($desk,$id,new Response(502,[],'<html>header-canary</html>'),ProviderError::UNREACHABLE);
        $desk->check('errors',$id.' malformed body',str_contains($record,'HTTP 502') && !str_contains($record,'header-canary'));
    }

    /** An echoed key, foreign authorization header and unrelated error fields never reach storage or staff. */
    private function redaction(Desk $desk, string $id): void
    {
        $key = Credentials::read($id);
        $payload = ['error'=>['message'=>"Refused $key\nAuthorization: Bearer header-canary",
            'type'=>'authentication_error','code'=>$key,'debug'=>$key], 'headers'=>['x-api-key'=>$key]];
        $record = $this->submit($desk,$id,new Response(401,['Authorization'=>'header-canary'],json_encode($payload)),ProviderError::KEY);
        $stored = json_encode(DB::table('ai_request_logs')->orderByDesc('id')->first());
        $desk->check('errors',$id.' redacted before logging', str_contains($record,'Refused [redacted]')
            && !str_contains($stored,$key) && !str_contains($stored,'header-canary') && stripos($stored,'authorization')===false);
        $payload = ['error'=>['type'=>'invalid_request_error','message'=>str_repeat('é ',10000)]];
        $record = $this->submit($desk,$id,new Response(400,[],json_encode($payload,JSON_UNESCAPED_UNICODE)),ProviderError::UNKNOWN);
        $desk->check('errors',$id.' bounded UTF-8 reason',mb_check_encoding($record,'UTF-8')
            && mb_strlen($record)<500 && str_contains($record,'message=é'));
    }

    /** Verify Core media types and bounds, then exercise the driver's independent credential filter. */
    private function coreRefusal(Desk $desk, string $id): void
    {
        $payload = ['error'=>['type'=>'authentication_error', 'message'=>'Credential refused.']];
        foreach (['Application/JSON; charset=UTF-8','application/problem+json'] as $type) {
            $mock = new Response(400, ['Content-Type'=>$type], json_encode($payload));
            $record = $this->submit($desk, $id, $mock, ProviderError::KEY);
            $desk->check('errors', $id.' '.$type, $record==='HTTP 400 | type=authentication_error | message=Credential refused.');
        }
        $wrong = new Response(400, ['Content-Type'=>'text/html'], json_encode($payload));
        $truncated = new Response(400, ['Content-Type'=>'application/json'],
            json_encode(['error'=>['type'=>'authentication_error','message'=>str_repeat('x',70000)]]));
        foreach (['non-JSON media type'=>$wrong,'truncated JSON'=>$truncated] as $case=>$mock) {
            $record = $this->submit($desk, $id, $mock, ProviderError::UNKNOWN);
            $desk->check('errors', $id.' '.$case, $record==='HTTP 400 | '.ProviderError::UNKNOWN);
        }
        $driver = Catalog::all()[$id];
        $key = Credentials::read($id);
        $payload['error']['message'] = 'Refused '.$key;
        $reason = (new $driver())->failure(401, $payload, $key);
        $desk->check('errors', $id.' second credential filter', str_contains($reason->detail,'Refused [redacted]')
            && !str_contains($reason->detail.$reason->staff,$key));
    }

    /** Require a single guarded compose failure, one log row and no diagnostic data in the public JSON. */
    private function submit(Desk $desk, string $id, $mock, string $hint): string
    {
        $before = DB::table('ai_request_logs')->count();
        $desk->mock->append($mock);
        $result = $desk->post('compose',['provider'=>$id,'prompt'=>'Test']);
        $row = DB::table('ai_request_logs')->orderByDesc('id')->first();
        $public = json_encode($result);
        if ($result['status']!=='error' || $result['msg']!==$hint || $result['_raw']!=='' || isset($result['diagnostic'])
            || str_contains($public,Credentials::read($id)) || str_contains($public,'header-canary')
            || $row->response_json!=='' || $row->status!=='error' || $row->provider!==$id
            || DB::table('ai_request_logs')->count()!==$before+1 || $desk->mock->count()!==0) {
            throw new \RuntimeException('Failed public/administrator separation for '.$id.' expecting '.$hint);
        }
        return $row->error_message;
    }
}
