<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_requires_authentication(): void
    {
        $this->getJson('/api/health')->assertUnauthorized();
    }

    public function test_authenticated_health_reports_user_database_and_laravel(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('health-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/health')
            ->assertOk()
            ->assertJson([
                'authenticated_user_id' => $user->id,
                'database_status' => 'connected',
                'laravel_version' => app()->version(),
            ]);
    }
}
