<main class="mx-auto max-w-5xl px-5 py-8">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm text-slate-500">Welcome</p>
            <h1 class="text-2xl font-semibold">{{ auth()->user()->name }}</h1>
        </div>
        <button type="button" wire:click="logout" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium">Sign out</button>
    </div>
    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="font-semibold">Milestone 1 setup</h2>
        <p class="mt-2 text-sm text-slate-600">Authentication, migrations and the curriculum data model are ready.</p>
    </section>
</main>
