<?php

namespace Tests\Feature;

use App\Jobs\ExtractCurriculumChunk;
use App\Jobs\PrepareCurriculumImport;
use App\Jobs\ValidateCurriculumImport;
use App\Livewire\Admin\CurriculumImports\Index;
use App\Livewire\Admin\CurriculumImports\Review;
use App\Models\Curriculum;
use App\Models\CurriculumImport;
use App\Models\CurriculumImportPage;
use App\Models\CurriculumImportRow;
use App\Models\User;
use App\Services\Curriculum\CurriculumExtractor;
use App\Services\Curriculum\CurriculumValidator;
use App\Services\Curriculum\GeminiCurriculumExtractor;
use App\Services\Documents\DocumentProcessRunner;
use App\Services\Documents\DocumentReader;
use App\Services\Documents\DocumentReaderContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery\MockInterface;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;
use ZipArchive;

class CurriculumIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_curriculum_import_pages_are_superadmin_only(): void
    {
        $this->get(route('superadmin.curriculum-imports.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->get(route('superadmin.curriculum-imports.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_admin' => true]))
            ->get(route('superadmin.curriculum-imports.index'))
            ->assertForbidden();

        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_admin' => true]);
        $this->actingAs($superadmin)->get(route('superadmin.curriculum-imports.index'))->assertOk();
    }

    public function test_admin_upload_creates_draft_import_and_queues_preparation(): void
    {
        Storage::fake('local');
        Queue::fake([PrepareCurriculumImport::class]);
        $admin = User::factory()->create(['role' => 'superadmin', 'is_admin' => true]);

        $reader = \Mockery::mock(DocumentReaderContract::class);
        $reader->shouldReceive('detectFormat')->once()->andReturn('pdf');
        $this->app->instance(DocumentReaderContract::class, $reader);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('file', UploadedFile::fake()->createWithContent('fake-curriculum.pdf', "%PDF-1.4\nfake only"))
            ->set('levelGroup', 'TEST')
            ->set('className', 'TEST 1')
            ->set('subject', 'Test subject')
            ->set('version', 'TEST-V1')
            ->set('pageStart', 2)
            ->set('pageEnd', 3)
            ->call('upload')
            ->assertHasNoErrors()
            ->assertSee('stays a draft until you review and publish');

        $import = CurriculumImport::firstOrFail();
        $this->assertSame('draft', $import->curriculum->status);
        $this->assertSame('queued', $import->status);
        $this->assertSame(2, $import->page_start);
        $this->assertSame(3, $import->page_end);
        $this->assertTrue(Storage::disk('local')->exists($import->file_path));
        Queue::assertPushed(PrepareCurriculumImport::class, fn (PrepareCurriculumImport $job) => $job->importId === $import->id);
    }

    public function test_admin_upload_rejects_a_pdf_filename_with_non_pdf_contents(): void
    {
        Queue::fake([PrepareCurriculumImport::class]);
        $admin = User::factory()->create(['role' => 'superadmin', 'is_admin' => true]);
        $reader = \Mockery::mock(DocumentReaderContract::class);
        $reader->shouldReceive('detectFormat')->once()->andReturn('csv');
        $this->app->instance(DocumentReaderContract::class, $reader);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('file', UploadedFile::fake()->createWithContent('fake-curriculum.pdf', "%PDF-1.4\nfake only"))
            ->set('levelGroup', 'TEST')
            ->set('className', 'TEST 1')
            ->set('subject', 'Test subject')
            ->set('version', 'TEST-V1')
            ->call('upload')
            ->assertHasErrors('file')
            ->assertSee('The uploaded file content is not a PDF.');

        $this->assertDatabaseCount('curricula', 0);
        $this->assertDatabaseCount('curriculum_imports', 0);
        Queue::assertNothingPushed();
    }

    public function test_prepare_job_splits_selected_range_into_overlapping_queued_chunks(): void
    {
        Storage::fake('local');
        Queue::fake([ExtractCurriculumChunk::class]);
        $curriculum = $this->createCurriculum();
        Storage::disk('local')->put('test/source.pdf', "%PDF-1.4\nsynthetic");
        $import = CurriculumImport::create([
            'curriculum_id' => $curriculum->id,
            'file_path' => 'test/source.pdf',
            'status' => 'queued',
            'page_start' => 3,
            'page_end' => 19,
        ]);
        $reader = \Mockery::mock(DocumentReaderContract::class);
        $reader->shouldReceive('pdfPageCount')->once()->andReturn(25);

        (new PrepareCurriculumImport($import->id))->handle($reader);

        $import->refresh();
        $this->assertSame('processing', $import->status);
        $this->assertSame(17, $import->page_count);
        $this->assertSame(2, $import->total_chunks);
        $this->assertSame(17, $import->pages()->count());
        Queue::assertPushed(ExtractCurriculumChunk::class, 2);
        Queue::assertPushed(
            ExtractCurriculumChunk::class,
            fn (ExtractCurriculumChunk $job) => $job->startPage === 3
                && $job->endPage === 17
                && $job->contextStartPage === 3
                && $job->contextEndPage === 18
        );
        Queue::assertPushed(
            ExtractCurriculumChunk::class,
            fn (ExtractCurriculumChunk $job) => $job->startPage === 18
                && $job->endPage === 19
                && $job->contextStartPage === 17
                && $job->contextEndPage === 19
        );
    }

    public function test_prepare_job_reports_an_out_of_range_page_selection_without_retrying(): void
    {
        Storage::fake('local');
        Queue::fake([ExtractCurriculumChunk::class]);
        Storage::disk('local')->put('test/source.pdf', "%PDF-1.4\nsynthetic");
        $curriculum = $this->createCurriculum();
        $import = CurriculumImport::create([
            'curriculum_id' => $curriculum->id,
            'file_path' => 'test/source.pdf',
            'status' => 'queued',
            'page_start' => 3,
            'page_end' => 4,
        ]);
        $reader = \Mockery::mock(DocumentReaderContract::class);
        $reader->shouldReceive('pdfPageCount')->once()->andReturn(3);

        (new PrepareCurriculumImport($import->id))->handle($reader);

        $this->assertSame('failed', $import->fresh()->status);
        $this->assertSame(
            'Selected pages 3-4 are outside this PDF, which has 3 pages.',
            $import->fresh()->error_message
        );
        $this->assertSame(0, $import->pages()->count());
        Queue::assertNothingPushed();
    }

    public function test_extraction_job_stores_source_pages_rows_and_queues_validation(): void
    {
        Storage::fake('local');
        Queue::fake([ValidateCurriculumImport::class]);
        Storage::disk('local')->put('test/source.pdf', "%PDF-1.4\nsynthetic");
        $curriculum = $this->createCurriculum();
        $import = CurriculumImport::create([
            'curriculum_id' => $curriculum->id,
            'file_path' => 'test/source.pdf',
            'status' => 'processing',
            'page_start' => 1,
            'page_end' => 2,
            'page_count' => 2,
            'total_chunks' => 1,
        ]);
        foreach ([1, 2] as $pageNumber) {
            CurriculumImportPage::create(['import_id' => $import->id, 'page_number' => $pageNumber]);
        }

        $reader = \Mockery::mock(DocumentReaderContract::class);
        $reader->shouldReceive('readPdfPage')
            ->twice()
            ->andReturnUsing(fn ($path, $pageNumber) => [
                'page_number' => $pageNumber,
                'text' => "Fake text for page {$pageNumber}",
                'image_base64' => base64_encode("fake-image-{$pageNumber}"),
                'image_mime_type' => 'image/png',
                'scanned' => false,
            ]);

        $extractor = \Mockery::mock(CurriculumExtractor::class);
        $extractor->shouldReceive('extract')->once()->andReturn([
            [
                'strand' => 'TEST Strand',
                'sub_strand' => 'TEST Sub-strand',
                'type' => 'indicator',
                'parent_code' => null,
                'code' => 'TEST.1',
                'description' => 'A fake exact description',
                'source_page' => 1,
            ],
        ]);

        $job = new ExtractCurriculumChunk($import->id, 1, 2, 1, 2);
        $job->handle($reader, $extractor);
        $job->handle($reader, $extractor);

        $this->assertSame(1, CurriculumImportRow::where('import_id', $import->id)->count());
        $this->assertDatabaseHas('curriculum_import_rows', [
            'import_id' => $import->id,
            'code' => 'TEST.1',
            'description' => 'A fake exact description',
            'source_page' => 1,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('curriculum_import_pages', [
            'import_id' => $import->id,
            'page_number' => 1,
            'extracted_text' => 'Fake text for page 1',
            'status' => 'processed',
        ]);
        $this->assertTrue(Storage::disk('local')->exists("curriculum-imports/{$import->id}/pages/1.png"));
        $this->assertSame('validating', $import->fresh()->status);
        $this->assertSame(2, $import->fresh()->processed_pages);
        $this->assertSame(1, $import->fresh()->completed_chunks);
        Queue::assertPushed(ValidateCurriculumImport::class, 2);

        $validationJob = new ValidateCurriculumImport($import->id);
        $validator = app(CurriculumValidator::class);
        $validationJob->handle($validator);
        $validationNotes = $import->fresh()->notes;
        $validationJob->handle($validator);

        $this->assertSame('review', $import->fresh()->status);
        $this->assertSame($validationNotes, $import->fresh()->notes);
    }

    public function test_automatic_checks_record_duplicates_missing_parents_gaps_and_empty_pages(): void
    {
        $curriculum = $this->createCurriculum();
        $import = CurriculumImport::create([
            'curriculum_id' => $curriculum->id,
            'file_path' => 'fake.pdf',
            'status' => 'validating',
            'page_start' => 1,
            'page_end' => 2,
            'page_count' => 2,
        ]);
        CurriculumImportPage::create(['import_id' => $import->id, 'page_number' => 1]);
        CurriculumImportPage::create(['import_id' => $import->id, 'page_number' => 2]);

        $this->createImportRow($import, ['code' => 'TEST.1', 'source_page' => 1]);
        $gapRow = $this->createImportRow($import, [
            'code' => 'TEST.3',
            'parent_code' => 'MISSING.1',
            'source_page' => 1,
        ]);
        $duplicateRow = $this->createImportRow($import, ['code' => 'TEST.1', 'source_page' => 1]);

        app(CurriculumValidator::class)->validate($import);

        $this->assertStringContainsString('numbering gap: missing sequence 2', $gapRow->fresh()->problems);
        $this->assertStringContainsString('parent_code does not match', $gapRow->fresh()->problems);
        $this->assertStringContainsString('duplicate code', $duplicateRow->fresh()->problems);
        $this->assertStringContainsString('No curriculum rows extracted', $import->pages()->where('page_number', 2)->firstOrFail()->problems);
        $this->assertSame('review', $import->fresh()->status);
    }

    public function test_admin_must_review_every_row_before_publishing_only_approved_fake_data(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'is_admin' => true]);
        $curriculum = $this->createCurriculum();
        $import = CurriculumImport::create([
            'curriculum_id' => $curriculum->id,
            'file_path' => 'fake.pdf',
            'status' => 'review',
            'page_start' => 1,
            'page_end' => 2,
            'page_count' => 2,
        ]);
        CurriculumImportPage::create(['import_id' => $import->id, 'page_number' => 1, 'status' => 'processed']);
        CurriculumImportPage::create(['import_id' => $import->id, 'page_number' => 2, 'status' => 'processed']);
        $row = $this->createImportRow($import, [
            'code' => 'TEST.1',
            'source_page' => 1,
            'problems' => null,
        ]);
        $rejectedRow = $this->createImportRow($import, [
            'code' => 'TEST.2',
            'source_page' => 1,
            'description' => 'A second fake curriculum description',
            'problems' => null,
        ]);

        Livewire::actingAs($admin)
            ->test(Review::class, ['importId' => $import->id])
            ->assertSet('selectedPageNumber', 1)
            ->call('nextPageImage')
            ->assertSet('selectedPageNumber', 2)
            ->call('previousPageImage')
            ->assertSet('selectedPageNumber', 1)
            ->call('publish')
            ->assertHasErrors('publish');
        $this->assertSame('draft', $curriculum->fresh()->status);

        Livewire::actingAs($admin)
            ->test(Review::class, ['importId' => $import->id])
            ->call('loadRow', $row->id)
            ->set('description', 'Edited fake curriculum description')
            ->call('saveRow')
            ->call('approveRow')
            ->assertHasNoErrors()
            ->call('loadRow', $rejectedRow->id)
            ->call('rejectRow')
            ->call('publish')
            ->assertHasNoErrors();

        $this->assertSame('available', $curriculum->fresh()->status);
        $this->assertDatabaseHas('curriculum_items', [
            'curriculum_id' => $curriculum->id,
            'code' => 'TEST.1',
            'description' => 'Edited fake curriculum description',
        ]);
        $this->assertDatabaseMissing('curriculum_items', ['code' => 'TEST.2']);
        $this->assertSame('rejected', $rejectedRow->fresh()->status);
        $this->assertSame('published', $import->fresh()->status);
    }

    public function test_review_lists_a_bounded_page_of_rows(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'is_admin' => true]);
        $curriculum = $this->createCurriculum();
        $import = CurriculumImport::create([
            'curriculum_id' => $curriculum->id,
            'file_path' => 'fake.pdf',
            'status' => 'review',
            'page_start' => 1,
            'page_end' => 1,
            'page_count' => 1,
        ]);
        CurriculumImportPage::create(['import_id' => $import->id, 'page_number' => 1]);
        for ($rowNumber = 1; $rowNumber <= 21; $rowNumber++) {
            $this->createImportRow($import, ['code' => "TEST.{$rowNumber}"]);
        }

        Livewire::actingAs($admin)
            ->test(Review::class, ['importId' => $import->id])
            ->assertSee('TEST.20')
            ->assertDontSee('TEST.21');
    }

    public function test_non_admin_cannot_retrieve_private_source_page_image(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('curriculum-imports/1/pages/1.png', 'fake image');
        $curriculum = $this->createCurriculum();
        $import = CurriculumImport::create([
            'curriculum_id' => $curriculum->id,
            'file_path' => 'fake.pdf',
            'status' => 'review',
            'page_start' => 1,
            'page_end' => 1,
            'page_count' => 1,
        ]);
        CurriculumImportPage::create([
            'import_id' => $import->id,
            'page_number' => 1,
            'image_path' => "curriculum-imports/{$import->id}/pages/1.png",
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('superadmin.curriculum-imports.pages.show', [$import->id, 1]))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_admin' => true]))
            ->get(route('superadmin.curriculum-imports.pages.show', [$import->id, 1]))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'superadmin', 'is_admin' => true]))
            ->get(route('superadmin.curriculum-imports.pages.show', [$import->id, 1]))
            ->assertOk()
            ->assertHeader('content-type', 'image/png')
            ->assertHeader('cache-control', 'no-store, private');
    }

    public function test_document_reader_reads_small_fake_csv_and_multisheet_xlsx_by_content(): void
    {
        $reader = app(DocumentReader::class);
        $csvPath = tempnam(sys_get_temp_dir(), 'fake-curriculum-');
        file_put_contents($csvPath, "strand,code,description\nTEST Strand,TEST.1,A fake row\n");
        $this->assertSame('csv', $reader->detectFormat($csvPath));
        $this->assertStringContainsString("TEST.1\tA fake row", $reader->read($csvPath)[0]['text']);
        unlink($csvPath);

        $xlsxPath = tempnam(sys_get_temp_dir(), 'fake-curriculum-').'.xlsx';
        $workbook = new Spreadsheet;
        $firstSheet = $workbook->getActiveSheet();
        $firstSheet->setTitle('TEST Outcomes');
        $firstSheet->setCellValue('A1', 'TEST.1');
        $firstSheet->mergeCells('A2:B2');
        $firstSheet->setCellValue('A2', 'Merged fake text');
        $secondSheet = new Worksheet($workbook, 'TEST Indicators');
        $secondSheet->setCellValue('A1', 'TEST.2');
        $workbook->addSheet($secondSheet);
        (new Xlsx($workbook))->save($xlsxPath);
        $workbook->disconnectWorksheets();

        $this->assertSame('xlsx', $reader->detectFormat($xlsxPath));
        $excelText = $reader->read($xlsxPath)[0]['text'];
        $this->assertStringContainsString('## Sheet: TEST Outcomes', $excelText);
        $this->assertStringContainsString('Merged fake text', $excelText);
        $this->assertStringContainsString('## Sheet: TEST Indicators', $excelText);
        unlink($xlsxPath);
    }

    public function test_document_reader_sends_small_fake_pdf_pages_through_process_runner(): void
    {
        $pdfPath = tempnam(sys_get_temp_dir(), 'fake-curriculum-pdf-');
        file_put_contents($pdfPath, "%PDF-1.4\nsynthetic fake test document");

        $runner = $this->mock(DocumentProcessRunner::class, function (MockInterface $mock): void {
            $mock->shouldReceive('run')
                ->times(3)
                ->andReturnUsing(function (array $command): string {
                    if (str_ends_with($command[0], 'pdfinfo')) {
                        return "Pages:          1\n";
                    }
                    if (str_ends_with($command[0], 'pdftotext')) {
                        return '';
                    }
                    if (str_ends_with($command[0], 'pdftoppm')) {
                        file_put_contents($command[array_key_last($command)].'.png', 'fake-rendered-page');

                        return '';
                    }

                    throw new \RuntimeException('Unexpected fake document tool.');
                });
        });
        $reader = new DocumentReader($runner);

        $page = $reader->readPdfPage($pdfPath, 1);
        $this->assertTrue($page['scanned']);
        $this->assertSame(1, $page['page_number']);
        $this->assertNotSame('', $page['image_base64']);
        unlink($pdfPath);
    }

    public function test_document_reader_converts_a_small_fake_docx_with_an_isolated_process(): void
    {
        $docxPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.bin2hex(random_bytes(8)).'.docx';
        $archive = new ZipArchive;
        $this->assertSame(true, $archive->open($docxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $archive->addFromString('word/document.xml', '<w:document><w:body>TEST fake Word content</w:body></w:document>');
        $archive->close();

        $runner = $this->mock(DocumentProcessRunner::class, function (MockInterface $mock): void {
            $mock->shouldReceive('run')
                ->times(6)
                ->andReturnUsing(function (array $command): string {
                    if (str_ends_with($command[0], 'soffice')) {
                        $outputDirectory = $command[array_search('--outdir', $command, true) + 1];
                        $sourcePath = $command[array_key_last($command)];
                        file_put_contents(
                            $outputDirectory.DIRECTORY_SEPARATOR.pathinfo($sourcePath, PATHINFO_FILENAME).'.pdf',
                            "%PDF-1.4\nsynthetic"
                        );

                        return '';
                    }
                    if (str_ends_with($command[0], 'pdfinfo')) {
                        return "Pages:          1\n";
                    }
                    if (str_ends_with($command[0], 'pdftotext')) {
                        return 'Fake converted Word text';
                    }
                    if (str_ends_with($command[0], 'pdftoppm')) {
                        file_put_contents($command[array_key_last($command)].'.png', 'fake-rendered-page');

                        return '';
                    }

                    throw new \RuntimeException('Unexpected fake document tool.');
                });
        });

        $pages = (new DocumentReader($runner))->read($docxPath);

        $this->assertCount(1, $pages);
        $this->assertSame('Fake converted Word text', $pages[0]['text']);
        unlink($docxPath);
    }

    public function test_document_reader_rejects_macro_enabled_office_archives(): void
    {
        $xlsxPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.bin2hex(random_bytes(8)).'.xlsx';
        $archive = new ZipArchive;
        $this->assertSame(true, $archive->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $archive->addFromString('xl/workbook.xml', '<workbook />');
        $archive->addFromString('xl/vbaProject.bin', 'fake macro bytes');
        $archive->close();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Macro-enabled Office documents are not accepted.');

        app(DocumentReader::class)->detectFormat($xlsxPath);
    }

    public function test_document_reader_accepts_a_small_fake_png_image(): void
    {
        $imagePath = tempnam(sys_get_temp_dir(), 'fake-curriculum-image-');
        file_put_contents(
            $imagePath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jYfkAAAAASUVORK5CYII=', true)
        );

        $pages = app(DocumentReader::class)->read($imagePath);

        $this->assertCount(1, $pages);
        $this->assertSame('image/png', $pages[0]['image_mime_type']);
        $this->assertTrue($pages[0]['scanned']);
        $this->assertNotSame('', $pages[0]['image_base64']);
        unlink($imagePath);
    }

    public function test_gemini_extractor_parses_only_a_fake_json_response(): void
    {
        config([
            'services.gemini.api_key' => 'test-key-not-real',
            'services.gemini.model' => 'test-model',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/test-model:generateContent*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => '{"rows":[{"strand":"TEST Strand","sub_strand":null,"type":"indicator","parent_code":null,"code":"TEST.1","description":"Fake copied text","source_page":1}]}',
                    ]]],
                ]],
            ]),
        ]);
        $curriculum = $this->createCurriculum();

        $rows = app(GeminiCurriculumExtractor::class)->extract($curriculum, [[
            'page_number' => 1,
            'text' => 'fake extracted text',
            'image_base64' => base64_encode('fake image'),
            'image_mime_type' => 'image/png',
            'scanned' => false,
            'extract' => true,
        ]]);

        $this->assertSame('Fake copied text', $rows[0]['description']);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'test-model:generateContent')
            && str_contains($request->url(), 'test-key-not-real')
            && $request['generationConfig']['responseMimeType'] === 'application/json');
    }

    private function createCurriculum(): Curriculum
    {
        return Curriculum::create([
            'level_group' => 'TEST',
            'class' => 'TEST 1',
            'subject' => 'Test subject',
            'version' => 'TEST-V1',
            'status' => 'draft',
        ]);
    }

    private function createImportRow(CurriculumImport $import, array $overrides = []): CurriculumImportRow
    {
        return $import->rows()->create(array_merge([
            'strand' => 'TEST Strand',
            'sub_strand' => 'TEST Sub-strand',
            'type' => 'indicator',
            'parent_code' => null,
            'code' => 'TEST.1',
            'description' => 'A fake curriculum description',
            'source_page' => 1,
            'status' => 'pending',
        ], $overrides));
    }
}
