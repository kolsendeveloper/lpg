<?php

namespace Tests\Feature;

use App\Filament\Resources\AcademicYears\AcademicYearResource;
use App\Filament\Resources\AcademicYears\Pages\CreateAcademicYear;
use App\Filament\Resources\Curricula\CurriculumResource;
use App\Filament\Resources\Terms\TermResource;
use App\Jobs\GenerateLessonPlan;
use App\Jobs\GenerateWeeklyScheme;
use App\Jobs\ImportUploadedScheme;
use App\Livewire\LessonPlans\Editor as LessonPlanEditor;
use App\Livewire\Planning\Setup as PlanningSetup;
use App\Models\AcademicYear;
use App\Models\Curriculum;
use App\Models\CurriculumItem;
use App\Models\GenerationLog;
use App\Models\Lesson;
use App\Models\Profile;
use App\Models\Term;
use App\Models\User;
use App\Models\Week;
use App\Services\Documents\DocumentReaderContract;
use App\Services\Generation\GenerationGuard;
use App\Services\Generation\LessonPlanGenerator;
use App\Services\Generation\SchemeDocumentParser;
use App\Services\Generation\SchemeTopicSuggester;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class PlanningAndGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_academic_years_and_global_terms_are_superadmin_only(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_admin' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_admin' => true]);
        $teacher = User::factory()->create(['role' => 'user']);

        foreach ([$teacher, $admin] as $user) {
            $this->assertFalse(AcademicYearResource::canAccess());
            $this->assertFalse(TermResource::canAccess());

            $this->actingAs($user)
                ->get('/superadmin/academic-years')
                ->assertForbidden();
            $this->actingAs($user)
                ->get('/superadmin/terms')
                ->assertForbidden();
        }

        $this->actingAs($superadmin);
        $this->assertTrue(AcademicYearResource::canAccess());
        $this->assertTrue(TermResource::canAccess());
        $this->assertFalse(CurriculumResource::canCreate());
        $this->assertFalse(CurriculumResource::canEditAny());
        $this->assertFalse(CurriculumResource::canDeleteAny());
    }

    public function test_superadmin_can_create_an_academic_year_in_the_panel(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_admin' => true]);

        Livewire::actingAs($superadmin)
            ->test(CreateAcademicYear::class)
            ->fillForm([
                'name' => '2026/2027',
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('academic_years', [
            'name' => '2026/2027',
            'is_active' => true,
        ]);
    }

    public function test_generated_scheme_uses_code_for_order_and_week_counts_without_inventing_items(): void
    {
        $term = $this->createOwnedTerm();
        CurriculumItem::create([
            'curriculum_id' => $term->curriculum_id,
            'strand' => 'Numbers',
            'type' => 'indicator',
            'code' => 'MATH.2',
            'description' => 'Second indicator',
            'source_page' => 2,
        ]);
        CurriculumItem::create([
            'curriculum_id' => $term->curriculum_id,
            'strand' => 'Algebra',
            'type' => 'indicator',
            'code' => 'MATH.1',
            'description' => 'First indicator',
            'source_page' => 1,
        ]);

        $suggester = $this->mock(SchemeTopicSuggester::class);
        $suggester->shouldReceive('suggest')->once()->andReturn([
            'suggestions' => [],
            'usage' => null,
        ]);

        (new GenerateWeeklyScheme($term->id))->handle(
            app(\App\Services\Generation\SchemeAllocator::class),
            $suggester,
            app(GenerationGuard::class),
            app(\App\Services\Generation\GenerationLogger::class),
            app(\App\Services\AuditLogService::class),
        );

        $weeks = $term->weeks()->orderBy('number')->get();
        $this->assertCount(4, $weeks);
        $this->assertSame('2026-01-09', $weeks[0]->week_ending->toDateString());
        $this->assertSame('generated', $weeks[0]->source);

        $firstItemWeek = $weeks->first(fn (Week $week) => $week->curriculumItems()->exists());
        $this->assertNotNull($firstItemWeek);
        $this->assertSame('MATH.1', $firstItemWeek->curriculumItems()->orderBy('code')->firstOrFail()->code);
        $this->assertSame('ready', $term->fresh()->scheme_status);
        $this->assertDatabaseHas('generation_logs', [
            'user_id' => $term->user_id,
            'kind' => 'scheme_generation',
            'status' => 'success',
        ]);
    }

    public function test_uploaded_scheme_saves_extracted_weeks_and_flags_unknown_codes(): void
    {
        Storage::fake('local');
        $term = $this->createOwnedTerm();
        $term->update([
            'scheme_source' => 'uploaded',
            'scheme_file_path' => 'schemes/uploaded.txt',
            'scheme_original_filename' => 'scheme.txt',
            'scheme_uploaded_at' => now(),
        ]);
        Storage::disk('local')->put('schemes/uploaded.txt', "Week 1 — MATH.1");
        $item = CurriculumItem::create([
            'curriculum_id' => $term->curriculum_id,
            'strand' => 'Algebra',
            'type' => 'indicator',
            'code' => 'MATH.1',
            'description' => 'First indicator',
        ]);

        $reader = $this->mock(DocumentReaderContract::class);
        $reader->shouldReceive('read')->once()->andReturn([[
            'page_number' => 1,
            'text' => 'Week 1 — MATH.1',
            'image_base64' => null,
            'image_mime_type' => null,
            'scanned' => false,
        ]]);
        $parser = $this->mock(SchemeDocumentParser::class);
        $parser->shouldReceive('parse')->once()->andReturn([
            'weeks' => [[
                'number' => 1,
                'week_ending' => '2026-01-09',
                'topic' => 'Algebra basics',
                'codes' => ['MATH.1'],
                'keywords' => ['equations'],
                'resources' => ['textbook'],
                'summary' => null,
                'lesson_count_estimate' => 3,
            ]],
            'unknown_codes' => ['FAKE.9'],
            'usage' => ['input_tokens' => 120, 'output_tokens' => 40, 'cost_cents' => 1, 'model' => 'test-model'],
        ]);

        (new ImportUploadedScheme($term->id))->handle(
            $reader,
            $parser,
            app(GenerationGuard::class),
            app(\App\Services\Generation\GenerationLogger::class),
            app(\App\Services\AuditLogService::class),
        );

        $week = $term->weeks()->firstOrFail();
        $this->assertSame('uploaded', $week->source);
        $this->assertSame('Algebra basics', $week->topic);
        $this->assertSame(3, $week->lesson_count_estimate);
        $this->assertTrue($week->curriculumItems()->whereKey($item->id)->exists());
        $this->assertStringContainsString('FAKE.9', $term->fresh()->scheme_notes);
        $this->assertDatabaseHas('generation_logs', [
            'user_id' => $term->user_id,
            'kind' => 'scheme_import',
            'input_tokens' => 120,
            'output_tokens' => 40,
            'cost_cents' => 1,
            'status' => 'success',
        ]);
    }

    public function test_lesson_plan_can_be_generated_edited_and_exported_by_owner_only(): void
    {
        $term = $this->createOwnedTerm();
        $week = Week::create(['term_id' => $term->id, 'number' => 1, 'topic' => 'Algebra']);
        $other = User::factory()->create();

        $generator = $this->mock(LessonPlanGenerator::class);
        $generator->shouldReceive('generate')->once()->andReturn([
            'lessons' => [[
                'day' => 'Monday',
                'minutes' => 40,
                'objectives' => ['Solve simple equations'],
                'starter' => 'Warm-up questions',
                'main' => 'Guided practice',
                'plenary' => 'Review answers',
                'support' => 'Worked example',
                'challenge' => 'Word problems',
                'assessment' => 'Exit ticket',
                'homework' => 'Exercise 1',
            ]],
            'usage' => ['input_tokens' => 500, 'output_tokens' => 800, 'cost_cents' => 3, 'model' => 'test-model'],
        ]);

        (new GenerateLessonPlan($week->id))->handle(
            $generator,
            app(GenerationGuard::class),
            app(\App\Services\Generation\GenerationLogger::class),
            app(\App\Services\AuditLogService::class),
        );

        $lesson = $week->lessons()->firstOrFail();
        $this->assertTrue($lesson->is_ai_generated);
        $this->assertSame(['Solve simple equations'], $lesson->objectives);
        $this->assertDatabaseHas('generation_logs', [
            'user_id' => $term->user_id,
            'kind' => 'lesson_plan',
            'cost_cents' => 3,
            'status' => 'success',
        ]);

        Livewire::actingAs($term->user)
            ->test(LessonPlanEditor::class)
            ->set('lessons.0.main', 'Edited main activity')
            ->call('save')
            ->assertSet('saved', true);
        $this->assertSame('Edited main activity', $lesson->fresh()->main);

        $this->actingAs($term->user)
            ->get(route('lesson-plans.print', $week->id))
            ->assertOk()
            ->assertSee('Edited main activity');
        $this->actingAs($term->user)
            ->get(route('lesson-plans.download', $week->id))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=lesson-plan-week-1.doc');

        $this->actingAs($other)
            ->get(route('lesson-plans.print', $week->id))
            ->assertForbidden();
        $this->actingAs($other)
            ->get(route('lesson-plans.download', $week->id))
            ->assertForbidden();
    }

    public function test_generation_guard_enforces_kill_switch_spend_cap_and_daily_limit(): void
    {
        $user = User::factory()->create(['daily_limit_override' => 1]);
        $guard = app(GenerationGuard::class);
        $guard->assertAllowed($user);

        app(SettingsService::class)->set('ai_kill_switch', true);
        try {
            $guard->assertAllowed($user);
            $this->fail('Expected the AI kill switch to block generation.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('disabled', $exception->getMessage());
        }
        app(SettingsService::class)->set('ai_kill_switch', false);

        GenerationLog::create([
            'user_id' => $user->id,
            'kind' => 'lesson_plan',
            'model' => 'test',
            'status' => 'success',
            'cost_cents' => 10000,
        ]);

        try {
            $guard->assertAllowed($user);
            $this->fail('Expected the monthly spend cap to block generation.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('spend cap', $exception->getMessage());
        }

        app(SettingsService::class)->set('monthly_spend_cap', 0);
        try {
            $guard->assertAllowed($user);
            $this->fail('Expected the daily limit to block generation.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('daily generation limit', $exception->getMessage());
        }
    }

    public function test_planning_screen_cannot_use_another_users_term_or_a_non_global_term(): void
    {
        $user = User::factory()->create();
        Profile::create(['user_id' => $user->id, 'school' => 'Test Primary']);
        Curriculum::create([
            'level_group' => 'Basic',
            'class' => 'Basic 4',
            'subject' => 'Mathematics',
            'version' => '1',
            'status' => 'available',
        ]);
        $privateTerm = Term::create(['user_id' => User::factory()->create()->id, 'name' => 'Private']);

        Livewire::actingAs($user)
            ->test(PlanningSetup::class)
            ->set('globalTermId', $privateTerm->id)
            ->set('level', 'Basic')
            ->set('className', 'Basic 4')
            ->set('subject', 'Mathematics')
            ->call('save')
            ->assertHasErrors('globalTermId');

        $this->assertDatabaseCount('terms', 1);
    }

    private function createOwnedTerm(): Term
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

        return Term::create([
            'user_id' => $user->id,
            'profile_id' => $profile->id,
            'curriculum_id' => $curriculum->id,
            'class' => 'Basic 4',
            'class_size' => 30,
            'start_date' => '2026-01-05',
            'end_date' => '2026-01-30',
            'lesson_days' => ['Monday', 'Tuesday', 'Wednesday'],
            'lesson_minutes' => ['Monday' => 40, 'Tuesday' => 40, 'Wednesday' => 40],
            'scheme_source' => 'generated',
            'scheme_status' => 'pending',
        ]);
    }
}
