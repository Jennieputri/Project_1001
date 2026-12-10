<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DataGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_visit_without_ajax_header_is_refused(): void
    {
        $this->get('/ajax/lobby')->assertForbidden();
    }

    public function test_missing_page_token_fails_soft(): void
    {
        $this->withHeader('X-Requested-With', 'XMLHttpRequest')->get('/ajax/lobby')->assertStatus(419);
    }

    public function test_forged_page_token_is_rejected(): void
    {
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-Page-Token' => '9999999999.abc.def'])
            ->get('/ajax/lobby')
            ->assertForbidden();
    }

    public function test_expired_page_token_fails_soft(): void
    {
        $this->withPageToken();
        $this->travel(9)->hours();

        $this->get('/ajax/lobby')->assertStatus(419);
    }

    public function test_cross_origin_request_is_rejected(): void
    {
        $this->withPageToken()->withHeader('Sec-Fetch-Site', 'cross-site')->get('/ajax/lobby')->assertForbidden();
    }

    public function test_admin_data_requires_login(): void
    {
        $this->withPageToken()->getJson('/ajax/admin/rooms')->assertUnauthorized();
    }

    #[DataProvider('unboundedLengths')]
    public function test_unbounded_page_size_is_refused(int $length): void
    {
        $this->actingAs(User::factory()->create())->withPageToken()
            ->getJson('/ajax/admin/templates?length='.$length)
            ->assertUnprocessable();
    }

    public static function unboundedLengths(): array
    {
        return [[-1], [0], [101]];
    }

    public function test_every_response_carries_security_headers(): void
    {
        $expectedHeaders = [
            'X-Frame-Options',
            'X-Content-Type-Options',
            'Strict-Transport-Security',
            'Referrer-Policy',
            'Cross-Origin-Opener-Policy',
            'Cross-Origin-Resource-Policy',
            'X-Robots-Tag',
        ];

        foreach (['/', '/admin/login', '/missing-page'] as $path)
        {
            $response = $this->get($path);

            foreach ($expectedHeaders as $header)
            {
                $response->assertHeader($header);
            }

            $policy = $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("frame-ancestors 'none'", $policy);
            $this->assertStringNotContainsString('unsafe-inline', $policy);
        }
    }
}
