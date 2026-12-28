<?php
/** Preserve the reply editor endpoints and their JSON responses. */
namespace Modules\HexawebAIAssist\Http\Controllers;

use Illuminate\Http\Request;
use Modules\HexawebAIAssist\Compose\Reply;

/** Preserve the reply editor endpoints and their JSON responses. */
final class ReplyController
{
    /** Receive the shared editor service. */
    public function __construct(private Reply $reply) {}

    /** Generate a reply from staff instructions. */
    public function compose(Request $request)
    {
        return response()->json($this->reply->run('compose', $request));
    }

    /** Apply an authorized template. */
    public function template(Request $request)
    {
        return response()->json($this->reply->run('template', $request));
    }

    /** Polish an existing reply or selection. */
    public function polish(Request $request)
    {
        return response()->json($this->reply->run('polish', $request));
    }

    /** Preview the same prompt without contacting a provider. */
    public function previewPrompt(Request $request)
    {
        $action = $request->input('action', 'compose');
        abort_unless(is_string($action), 422);
        return response()->json($this->reply->run($action, $request, true));
    }
}
