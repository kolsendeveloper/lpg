<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Dashboard;
use App\Models\Curriculum;
use App\Models\CurriculumItem;
use App\Models\GenerationLog;
use App\Models\Lesson;
use App\Models\Profile;
use App\Models\Term;
use App\Models\User;
use App\Models\Week;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_can_register_and_is_not_an_admin(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Ama Teacher')
            ->set('email', 'ama@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', [
            'email' => 'ama@example.com',
            'is_admin' => false,
        ]);
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->call('logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_user_owned_records_are_not_visible_to_another_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $curriculum = Curriculum::create([
            'level_group' => 'TEST',
            'class' => 'TEST',
            'subject' => 'Test',
            'version' => '1',
            'status' => 'draft',
        ]);
        $profile = Profile::create(['user_id' => $owner->id, 'school' => 'Test School']);
        $term = Term::create([
            'user_id' => $owner->id,
            'profile_id' => $profile->id,
            'curriculum_id' => $curriculum->id,
            'class' => 'TEST',
            'class_size' => 1,
            'start_date' => '2026-01-05',
        ]);
        $week = Week::create(['term_id' => $term->id, 'number' => 1]);
        $lesson = Lesson::create(['week_id' => $week->id, 'day' => 'Monday', 'minutes' => 40]);
        $log = GenerationLog::create([
            'user_id' => $owner->id,
            'kind' => 'test',
            'model' => 'test',
            'status' => 'success',
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $profile));
        $this->assertFalse(Gate::forUser($other)->allows('view', $profile));
        $this->assertFalse(Gate::forUser($other)->allows('view', $term));
        $this->assertFalse(Gate::forUser($other)->allows('view', $week));
        $this->assertFalse(Gate::forUser($other)->allows('view', $lesson));
        $this->assertFalse(Gate::forUser($other)->allows('view', $log));
        $this->assertTrue($owner->terms()->whereKey($term->id)->exists());
        $this->assertFalse($other->terms()->whereKey($term->id)->exists());
    }

    public function test_fake_csv_importer_imports_valid_rows_and_reports_invalid_rows(): void
    {
        $curriculum = Curriculum::create([
            'level_group' => 'TEST',
            'class' => 'TEST',
            'subject' => 'Test',
            'version' => '1',
            'status' => 'draft',
        ]);

        $path = tempnam(sys_get_temp_dir(), 'curriculum-');
        file_put_contents($path, implode("\n", [
            'strand,sub_strand,type,parent_code,code,description,source_page',
            'Test Strand,Test Sub-strand,indicator,,TEST.1,A fake description,1',
            'Real-looking Strand,,indicator,,REAL.1,,',
        ]));

        $exitCode = Artisan::call('curriculum:import-fake-csv', [
            'file' => $path,
            'curriculum_id' => $curriculum->id,
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertDatabaseHas('curriculum_items', [
            'curriculum_id' => $curriculum->id,
            'code' => 'TEST.1',
            'description' => 'A fake description',
        ]);
        $this->assertSame(1, CurriculumItem::where('curriculum_id', $curriculum->id)->count());
        $this->assertDatabaseHas('curriculum_import_rows', [
            'code' => 'REAL.1',
            'status' => 'rejected',
        ]);
        $this->assertDatabaseHas('curriculum_imports', [
            'curriculum_id' => $curriculum->id,
            'status' => 'completed_with_errors',
        ]);

        @unlink($path);
    }
}
