<?php

namespace App\Http\Controllers;

use App\Models\Week;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LessonPlanExportController extends Controller
{
    private function ownedWeek(int $weekId): Week
    {
        $week = Week::query()
            ->with(['term.user', 'term.profile', 'term.curriculum', 'curriculumItems', 'lessons'])
            ->whereKey($weekId)
            ->first();

        abort_unless($week && $week->term?->user_id === auth()->id(), 403);
        abort_unless($week->lessons()->exists(), 404);

        return $week;
    }

    public function print(int $weekId): View
    {
        $week = $this->ownedWeek($weekId);

        return view('lesson-plans.export', compact('week'));
    }

    public function download(int $weekId): StreamedResponse
    {
        $week = $this->ownedWeek($weekId);
        $html = view('lesson-plans.export', compact('week'))->render();
        $filename = 'lesson-plan-week-'.$week->number.'.doc';

        return response()->streamDownload(function () use ($html): void {
            echo $html;
        }, $filename, ['Content-Type' => 'application/msword; charset=UTF-8']);
    }
}
