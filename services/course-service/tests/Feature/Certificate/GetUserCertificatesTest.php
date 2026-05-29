<?php

namespace Tests\Feature\Certificate;

use App\Models\Certificate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Str;
use Tests\TestCase;

class GetUserCertificatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_certificate_works_when_certificate_exists(): void
    {
        $userId = Str::uuid7();
        Certificate::factory(3)->create([
            'user_id' => $userId
        ]);

        $this->getJson("/api/users/{$userId}/certificates")
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_get_certificate_fails_when_certificate_does_not_exist(): void
    {
        $fakeCertificateCode = fake()->uuid();
        $this->getJson("/api/certificates/{$fakeCertificateCode}")
            ->assertStatus(404);
    }
}
