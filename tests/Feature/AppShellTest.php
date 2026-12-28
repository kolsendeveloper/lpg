<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_screens_render_with_shared_shell(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Profile::query()->create(['user_id' => $user->id, 'school' => 'Test School']);

        foreach (['dashboard', 'profiles', 'planning.setup', 'schemes', 'lesson-plans'] as $route) {
            $this->actingAs($user)
                ->get(route($route))
                ->assertOk()
                ->assertSee('Lesson Plan Generator')
                ->assertSee('fp-card');
        }
    }

    public function test_superadmin_panel_is_not_reachable_by_teacher_or_admin(): void
    {
        foreach (['user', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_admin' => $role === 'admin']);

            $this->actingAs($user)->get('/superadmin')->assertForbidden();
        }
    }

    public function test_superadmin_can_open_panel(): void
    {
        $user = User::factory()->create(['role' => 'superadmin', 'is_admin' => true]);

        $this->actingAs($user)->get('/superadmin')->assertRedirect();

        auth()->logout();

        $this->get('/superadmin/login')->assertOk()->assertSee('Lesson Plan Generator');
    }

    public function test_logout_route_ends_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
