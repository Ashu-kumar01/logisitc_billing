<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacAndSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacAndSettingsSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/bookings')->assertRedirect('/login');
    }

    public function test_active_user_can_login_and_logout(): void
    {
        $admin = User::where('email', 'admin@logisticserp.local')->firstOrFail();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'Admin@12345',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($admin);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $viewerRole = Role::where('slug', 'viewer')->firstOrFail();
        $user = User::factory()->create([
            'role_id' => $viewerRole->id,
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_role_permissions_are_enforced(): void
    {
        $viewer = User::where('email', 'viewer@logisticserp.local')->firstOrFail();
        $bookingStaff = User::where('email', 'booking@logisticserp.local')->firstOrFail();
        $admin = User::where('email', 'admin@logisticserp.local')->firstOrFail();

        // Viewer can view dashboard & bookings but cannot create bookings or manage users
        $this->actingAs($viewer)->get('/')->assertOk();
        $this->actingAs($viewer)->get('/bookings')->assertOk();
        $this->actingAs($viewer)->get('/bookings/create')->assertForbidden();
        $this->actingAs($viewer)->get('/users')->assertForbidden();

        // Booking staff can access booking create but cannot access settings or users
        $this->actingAs($bookingStaff)->get('/bookings/create')->assertOk();
        $this->actingAs($bookingStaff)->get('/settings')->assertForbidden();
        $this->actingAs($bookingStaff)->get('/users')->assertForbidden();

        // Admin has access to users & settings
        $this->actingAs($admin)->get('/users')->assertOk();
        $this->actingAs($admin)->get('/settings')->assertOk();
    }
}
