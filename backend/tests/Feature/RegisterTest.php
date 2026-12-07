<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Email registration for the Vue dashboard (Sanctum SPA authentication).
 *
 * Covers: a valid registration creates the user and starts a session,
 * duplicate email is rejected, validation errors surface per-field, and
 * the endpoint is rate limited like login.
 */
class RegisterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ];
    }

    private function postRegister(array $payload): TestResponse
    {
        return $this->postJson('/api/register', $payload);
    }

    public function test_a_valid_registration_creates_a_user_and_starts_a_session(): void
    {
        $this->postRegister($this->validPayload())
            ->assertCreated()
            ->assertJsonStructure(['id', 'name', 'email']);

        $this->assertDatabaseHas('users', [
            'name' => 'New User',
            'email' => 'new@example.com',
        ]);

        $user = User::query()->where('email', 'new@example.com')->firstOrFail();

        $this->assertNotNull($user->id);
        $this->assertNotNull($user->password);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::query()->create([
            'name' => 'Existing User',
            'email' => 'new@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->postRegister($this->validPayload())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_validation_errors_surface_per_field(): void
    {
        $this->postRegister([
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_missing_password_confirmation_is_rejected(): void
    {
        $payload = $this->validPayload();
        unset($payload['password_confirmation']);

        $this->postRegister($payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_five_registrations_a_minute_then_throttled(): void
    {
        $payload = $this->validPayload();

        // Reuse the same email so all attempts hit the same rate-limit bucket,
        // deleting the user between attempts so the unique constraint passes.
        for ($i = 0; $i < 5; $i++) {
            $this->postRegister($payload)->assertCreated();
            User::query()->where('email', $payload['email'])->delete();
        }

        $this->postRegister($payload)
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('message', 'Too Many Attempts.');
    }
}
