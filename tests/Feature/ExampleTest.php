<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Dashboard;
use App\Livewire\Profiles\Manager as ProfileManager;
use App\Livewire\Schemes\Editor as SchemeEditor;
use App\Livewire\Terms\Create as TermCreate;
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

    public function test_teacher_profile_can_be_saved_with_resources_and_special_needs(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ProfileManager::class)
            ->set('school', 'Test Primary')
            ->set('circuit', 'Test Circuit')
            ->set('district', 'Test District')
            ->set('teacher', 'Ama Teacher')
            ->set('communityType', 'Rural')
            ->set('localContext', 'A farming community')
            ->set('resources.0.name', 'Textbooks')
            ->set('resources.0.quantity', 12)
            ->set('specialNeedsText', "Visual impairment\nDyslexia")
            ->call('save')
            ->assertSet('saved', true);

        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'school' => 'Test Primary',
            'circuit' => 'Test Circuit',
            'district' => 'Test District',
            'community_type' => 'Rural',
        ]);

        $profile = $user->profiles()->firstOrFail();
        $this->assertSame([['name' => 'Textbooks', 'quantity' => 12]], $profile->resources);
        $this->assertSame(['Visual impairment', 'Dyslexia'], $profile->special_needs);
    }

    public function test_term_loads_only_published_matching_curriculum(): void
    {
        $user = User::factory()->create();
        $profile = Profile::create(['user_id' => $user->id, 'school' => 'Test Primary']);
        $published = Curriculum::create([
            'level_group' => 'Basic',
            'class' => 'Basic 4',
            'subject' => 'Mathematics',
            'version' => '1',
            'status' => 'available',
        ]);
        Curriculum::create([
            'level_group' => 'Basic',
            'class' => 'Basic 4',
            'subject' => 'Science',
            'version' => '1',
            'status' => 'draft',
        ]);

        Livewire::actingAs($user)
            ->test(TermCreate::class)
            ->set('profileId', $profile->id)
            ->set('level', 'Basic')
            ->set('className', 'Basic 4')
            ->set('subject', 'Mathematics')
            ->set('classSize', 35)
            ->set('lessonDays', ['Monday', 'Wednesday'])
            ->set('lessonMinutes.Monday', 40)
            ->set('lessonMinutes.Wednesday', 45)
            ->call('save')
            ->assertSet('saved', true)
            ->assertSet('curriculumId', $published->id);

        $this->assertDatabaseHas('terms', [
            'user_id' => $user->id,
            'profile_id' => $profile->id,
            'curriculum_id' => $published->id,
            'class' => 'Basic 4',
            'class_size' => 35,
        ]);
    }

    public function test_weekly_scheme_assigns_curriculum_items_by_hand(): void
    {
        $user = User::factory()->create();
        $profile = Profile::create(['user_id' => $user->id, 'school' => 'Test Primary']);
        $curriculum = Curriculum::create([
            'level_group' => 'Basic',
            'class' => 'Basic 4',
            'subject' => 'Mathematics',
            'version' => '1',
            'status' => 'available',
        ]);
        $item = CurriculumItem::create([
            'curriculum_id' => $curriculum->id,
            'strand' => 'TEST',
            'sub_strand' => 'TEST',
            'type' => 'indicator',
            'code' => 'TEST.1',
            'description' => 'A fake test indicator',
        ]);
        $term = Term::create([
            'user_id' => $user->id,
            'profile_id' => $profile->id,
            'curriculum_id' => $curriculum->id,
            'class' => 'Basic 4',
            'class_size' => 35,
            'start_date' => '2026-01-05',
            'lesson_days' => ['Monday'],
            'lesson_minutes' => ['Monday' => 40],
        ]);

        Livewire::actingAs($user)
            ->test(SchemeEditor::class)
            ->set('termId', $term->id)
            ->set('weekNumber', 1)
            ->set('weekEnding', '2026-01-09')
            ->set('topic', 'Test topic')
            ->set('selectedItemIds', [$item->id])
            ->call('save')
            ->assertSet('saved', true);

        $week = $user->terms()->firstOrFail()->weeks()->firstOrFail();
        $this->assertSame('Test topic', $week->topic);
        $this->assertTrue($week->curriculumItems()->whereKey($item->id)->exists());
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
