<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm font-medium text-amber-600">Overview</p>
            <h1 class="fp-title mt-1">Welcome, {{ auth()->user()->name }}</h1>
            <p class="fp-muted mt-1">Plan lessons that fit your classroom and community.</p>
        </div>
        <span class="fp-badge-amber self-start">{{ ucfirst(auth()->user()->role) }}</span>
    </div>

    @php
        $profileCount = auth()->user()->profiles()->count();
        $termCount = auth()->user()->terms()->count();
        $generationCount = auth()->user()->generationLogs()->count();
    @endphp

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="fp-card fp-card-body">
            <p class="text-sm font-medium text-slate-500">Teacher profiles</p>
            <p class="mt-2 text-3xl font-semibold text-slate-950">{{ $profileCount }}</p>
            <p class="fp-muted mt-1">Your school and local context</p>
        </div>
        <div class="fp-card fp-card-body">
            <p class="text-sm font-medium text-slate-500">Terms</p>
            <p class="mt-2 text-3xl font-semibold text-slate-950">{{ $termCount }}</p>
            <p class="fp-muted mt-1">Created terms and timetables</p>
        </div>
        <div class="fp-card fp-card-body">
            <p class="text-sm font-medium text-slate-500">AI generations</p>
            <p class="mt-2 text-3xl font-semibold text-slate-950">{{ $generationCount }}</p>
            <p class="fp-muted mt-1">Logged requests</p>
        </div>
    </div>

    <div class="fp-card">
        <div class="fp-card-header">
            <h2 class="fp-section-title">Get started</h2>
            <p class="fp-muted mt-0.5">Set up your profile, start planning, review your weekly scheme, then generate lesson plans.</p>
        </div>
        <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-4">
            <a href="{{ route('profiles') }}" wire:navigate class="group rounded-lg border border-slate-200 p-4 transition hover:border-amber-400 hover:bg-amber-50/40">
                <span class="fp-badge-amber">Step 1</span>
                <h3 class="mt-3 font-semibold text-slate-950 group-hover:text-amber-800">Teacher profile</h3>
                <p class="fp-muted mt-1">School, community context, resources and special needs.</p>
            </a>
            <a href="{{ route('planning.setup') }}" wire:navigate class="group rounded-lg border border-slate-200 p-4 transition hover:border-amber-400 hover:bg-amber-50/40">
                <span class="fp-badge-amber">Step 2</span>
                <h3 class="mt-3 font-semibold text-slate-950 group-hover:text-amber-800">Start planning</h3>
                <p class="fp-muted mt-1">Pick a superadmin term, choose a curriculum, and generate or upload your weekly scheme.</p>
            </a>
            <a href="{{ route('schemes') }}" wire:navigate class="group rounded-lg border border-slate-200 p-4 transition hover:border-amber-400 hover:bg-amber-50/40">
                <span class="fp-badge-amber">Step 3</span>
                <h3 class="mt-3 font-semibold text-slate-950 group-hover:text-amber-800">Weekly scheme</h3>
                <p class="fp-muted mt-1">Review saved weeks, adjust indicators or notes, and generate lesson plans.</p>
            </a>
            <a href="{{ route('lesson-plans') }}" wire:navigate class="group rounded-lg border border-slate-200 p-4 transition hover:border-amber-400 hover:bg-amber-50/40">
                <span class="fp-badge-amber">Step 4</span>
                <h3 class="mt-3 font-semibold text-slate-950 group-hover:text-amber-800">Lesson plans</h3>
                <p class="fp-muted mt-1">Edit generated lesson plans and print or export them.</p>
            </a>
        </div>
    </div>
</div>
