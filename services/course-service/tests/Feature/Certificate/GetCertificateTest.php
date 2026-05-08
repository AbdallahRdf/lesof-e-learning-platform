<?php

namespace Tests\Feature\Certificate;

use App\Models\Certificate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class GetCertificateTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_certificate_works_when_certificate_exists(): void
    {
        $certificate = Certificate::factory()->create();

        $this->getJson("/api/certificates/{$certificate->certificate_code}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $certificate->id);
    }

    public function test_get_certificate_fails_when_certificate_does_not_exist(): void
    {
        $fakeCertificateCode = fake()->uuid();
        $this->getJson("/api/certificates/{$fakeCertificateCode}")
            ->assertStatus(404);
    }
}
