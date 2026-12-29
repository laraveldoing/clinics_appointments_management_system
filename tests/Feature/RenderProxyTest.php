<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RenderProxyTest extends TestCase
{
    public function test_render_proxy_does_not_trust_forwarded_client_ip(): void
    {
        if (! filter_var(getenv('RENDER') ?: false, FILTER_VALIDATE_BOOLEAN)) {
            $this->markTestSkipped('Run this test with RENDER=true to verify Render proxy configuration.');
        }

        Route::get('/_test/render-proxy', fn (Request $request) => response()->json([
            'ip' => $request->ip(),
            'secure' => $request->isSecure(),
            'trusted_headers' => Request::getTrustedHeaderSet(),
        ]));

        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.42',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('/_test/render-proxy')
            ->assertOk()
            ->assertExactJson([
                'ip' => '127.0.0.1',
                'secure' => true,
                'trusted_headers' => Request::HEADER_X_FORWARDED_PROTO,
            ]);
    }
}
