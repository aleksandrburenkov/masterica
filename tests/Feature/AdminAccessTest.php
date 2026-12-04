<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/system_portal')->assertRedirect();
    }

    public function test_client_cannot_access_admin_panel(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($client)->get('/system_portal')->assertForbidden();
    }

    public function test_owner_can_access_admin_panel(): void
    {
        $owner = User::where('email', 'owner@korni.local')->firstOrFail();

        $this->actingAs($owner)->get('/system_portal')->assertOk();
    }

    public function test_owner_can_open_settings_page(): void
    {
        $owner = User::where('email', 'owner@korni.local')->firstOrFail();

        $this->actingAs($owner)->get('/system_portal/studio-settings')->assertOk();
    }

    public function test_client_cannot_open_settings_page(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);

        $this->actingAs($client)->get('/system_portal/studio-settings')->assertForbidden();
    }

    public function test_security_headers_are_sent_on_admin_panel(): void
    {
        $this->get('/system_portal/login')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Content-Security-Policy');
    }

    /** @return array<string, array{string}> */
    public static function staffEmails(): array
    {
        return [
            'owner' => ['owner@korni.local'],
            'manager' => ['manager@korni.local'],
            'master' => ['master@korni.local'],
        ];
    }

    #[DataProvider('staffEmails')]
    public function test_staff_can_log_in_through_the_panel_form(string $email): void
    {
        $user = User::where('email', $email)->firstOrFail();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
    }
}
