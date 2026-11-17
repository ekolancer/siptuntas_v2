<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HttpErrorResponseTest extends TestCase
{
    public static function statuses(): array
    {
        return [
            [403, 'Akses tidak diizinkan'],
            [404, 'Halaman tidak ditemukan'],
            [413, 'Berkas terlalu besar'],
            [419, 'Sesi Anda berakhir'],
            [422, 'Permintaan tidak dapat diproses'],
            [429, 'Terlalu banyak permintaan'],
            [500, 'Terjadi gangguan'],
            [503, 'Layanan sementara tidak tersedia'],
        ];
    }

    #[DataProvider('statuses')]
    public function test_error_response_matches_the_request_format(int $status, string $title): void
    {
        config(['app.debug' => false]);
        Route::get('/test-http-error', fn () => abort($status, 'Detail internal pengujian'));

        $html = $this->get('/test-http-error')
            ->assertStatus($status)
            ->assertSee($title)
            ->assertDontSee('Detail internal pengujian');

        $inertia = $this->get('/test-http-error', ['X-Inertia' => 'true'])
            ->assertStatus($status)
            ->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'Error')
            ->assertJsonPath('props.title', $title);

        if ($status >= 500) {
            $html->assertSee('Kode referensi');
            $this->assertNotEmpty($inertia->json('props.reference'));
        }

        $this->getJson('/test-http-error')
            ->assertStatus($status)
            ->assertJsonStructure(['message']);
    }

    public function test_unmatched_url_renders_localized_not_found_page(): void
    {
        $this->get('/test-http-error-missing-route')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan');
    }
}
