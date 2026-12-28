<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CurriculumImport;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CurriculumImportPageController extends Controller
{
    public function __invoke(CurriculumImport $import, int $pageNumber): BinaryFileResponse
    {
        abort_unless(auth()->user()?->isSuperadmin(), 403);
        $page = $import->pages()->where('page_number', $pageNumber)->firstOrFail();
        abort_if(blank($page->image_path), 404);

        $path = Storage::disk('local')->path($page->image_path);
        abort_unless(is_file($path), 404);

        $response = response()->file($path, [
            'Content-Type' => 'image/png',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
