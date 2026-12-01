<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_probe', fn (Request $r) => $r->ip().'|'.($r->isSecure() ? 'https' : 'http'));
    }

    private function probe(string $remote = '10.0.0.1'): string
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $remote])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
            ->get('/_probe')
            ->getContent();
    }

    public function test_forwarded_headers_are_ignored_by_default(): void
    {
        config(['bengkel.trusted_proxies' => '']);

        $this->assertSame('10.0.0.1|http', $this->probe());
    }

    public function test_forwarded_headers_are_used_for_a_listed_proxy(): void
    {
        config(['bengkel.trusted_proxies' => '10.0.0.1']);

        $this->assertSame('203.0.113.9|https', $this->probe());
    }

    public function test_unlisted_proxy_is_not_trusted(): void
    {
        config(['bengkel.trusted_proxies' => '10.0.0.1']);

        $this->assertSame('10.9.9.9|http', $this->probe('10.9.9.9'));
    }

    public function test_wildcard_trusts_the_connecting_proxy(): void
    {
        config(['bengkel.trusted_proxies' => '*']);

        $this->assertSame('203.0.113.9|https', $this->probe());
    }
}