<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lesson Plan — Week {{ $week->number }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 32px; line-height: 1.5; font-size: 13px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 15px; margin: 0 0 10px; padding-bottom: 6px; border-bottom: 2px solid #f59e0b; }
        h3 { font-size: 14px; margin: 0; }
        .meta { color: #4b5563; margin-bottom: 18px; }
        .meta p { margin: 2px 0; }
        .toolbar { margin-bottom: 20px; }
        .toolbar button { background: #f59e0b; border: 0; border-radius: 6px; padding: 8px 14px; font-weight: 600; cursor: pointer; }
        .lesson { border: 1px solid #d1d5db; border-radius: 8px; padding: 14px 16px; margin-bottom: 14px; page-break-inside: avoid; }
        .lesson-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .items { background: #f9fafb; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; }
        .items ul { margin: 4px 0 0; padding-left: 18px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; vertical-align: top; padding: 5px 8px 5px 0; }
        th { width: 130px; color: #374151; font-weight: 600; }
        ul { margin: 0; padding-left: 18px; }
        @media print { .toolbar { display: none; } body { margin: 16px; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>

    <h1>Lesson Plan — Week {{ $week->number }}</h1>
    <div class="meta">
        <p><strong>{{ $week->term?->profile?->school }}</strong> · {{ $week->term?->profile?->teacher }}</p>
        <p>{{ $week->term?->parentTerm?->name ?? $week->term?->name ?? 'Term' }} · {{ $week->term?->class }} {{ $week->term?->curriculum?->subject }}
            @if ($week->week_ending) · Week ending {{ $week->week_ending->format('d M Y') }} @endif
        </p>
        @if ($week->topic)
            <p><strong>Topic:</strong> {{ $week->topic }}</p>
        @endif
        @if ($week->summary)
            <p><strong>Week summary:</strong> {{ $week->summary }}</p>
        @endif
    </div>

    @if ($week->curriculumItems->isNotEmpty())
        <div class="items">
            <strong>Approved curriculum indicators</strong>
            <ul>
                @foreach ($week->curriculumItems as $item)
                    <li><strong>{{ $item->code }}</strong> — {{ $item->description }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @foreach ($week->lessons()->orderBy('id')->get() as $lesson)
        <section class="lesson">
            <div class="lesson-header">
                <h2>{{ $lesson->day }}</h2>
                <span>{{ $lesson->minutes }} minutes</span>
            </div>
            <table>
                @if ($lesson->objectives)
                    <tr>
                        <th>Objectives</th>
                        <td><ul>@foreach ($lesson->objectives as $objective)<li>{{ $objective }}</li>@endforeach</ul></td>
                    </tr>
                @endif
                @foreach (['starter' => 'Starter', 'main' => 'Main activity', 'plenary' => 'Plenary', 'support' => 'Support', 'challenge' => 'Challenge', 'assessment' => 'Assessment', 'homework' => 'Homework'] as $field => $label)
                    @if ($lesson->{$field})
                        <tr><th>{{ $label }}</th><td>{!! nl2br(e($lesson->{$field})) !!}</td></tr>
                    @endif
                @endforeach
            </table>
        </section>
    @endforeach
</body>
</html>
