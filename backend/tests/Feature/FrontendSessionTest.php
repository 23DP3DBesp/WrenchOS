<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FrontendSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Route::middleware('api')->get('/api/session-probe', fn (Request $request) => response()->json([
            'session_started' => $request->hasSession() && $request->session()->isStarted(),
        ]));
    }

    public function test_session_is_loaded_for_same_origin_on_an_alternate_frontend_port(): void
    {
        $this->getJson('http://127.0.0.1:5174/api/session-probe', [
            'Origin' => 'http://127.0.0.1:5174',
            'Referer' => 'http://127.0.0.1:5174/portal',
        ])->assertOk()->assertJsonPath('session_started', true);
    }

    public function test_untrusted_origin_does_not_start_a_browser_session(): void
    {
        $this->getJson('http://127.0.0.1:5174/api/session-probe', [
            'Origin' => 'https://untrusted.example',
            'Referer' => 'https://untrusted.example/',
        ])->assertOk()->assertJsonPath('session_started', false);
    }
}
