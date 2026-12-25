<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\Console\Input\StringInput;
use Symfony\Component\Console\Output\BufferedOutput;

class MembershipActivityResetController extends Controller
{
    private const PREVIEW_TOKEN = 'membership_reset_preview_token';

    private const RESULT = 'membership_reset_result';

    public function show(Request $request, Kernel $artisan): Response
    {
        $result = $request->session()->pull(self::RESULT);
        $output = new BufferedOutput;
        $previewExit = $artisan->call('membership:reset-activity', [], $output);
        $token = $previewExit === 0 ? Str::random(48) : null;
        $request->session()->put(self::PREVIEW_TOKEN, $token);

        return response()->view('database_backup.membership-reset', [
            'preview' => $output->fetch(), 'token' => $token, 'result' => $result,
        ])->header('Cache-Control', 'no-store');
    }

    public function apply(Request $request, Kernel $artisan): RedirectResponse
    {
        $data = $request->validate([
            'preview_token' => ['required', 'string', 'size:48'],
            'confirmation' => ['required', 'in:RESET'],
        ]);
        $token = $request->session()->pull(self::PREVIEW_TOKEN);
        if (! is_string($token) || ! hash_equals($token, $data['preview_token'])) {
            return redirect()->route('membership.reset-activity.show')->withErrors([
                'confirmation' => 'This preview is no longer valid. Review the new preview before trying again.',
            ]);
        }

        // Supply the existing Artisan confirmation only after an authenticated, CSRF-protected form submission.
        $input = new StringInput('membership:reset-activity --apply');
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, "yes\n");
        rewind($stream);
        $input->setStream($stream);
        $output = new BufferedOutput;

        try {
            $exit = $artisan->handle($input, $output);
        } finally {
            fclose($stream);
        }

        return redirect()->route('membership.reset-activity.show')->with(self::RESULT, [
            'success' => $exit === 0,
            'output' => $output->fetch(),
        ]);
    }
}
