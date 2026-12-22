<main class="mx-auto max-w-5xl px-5 py-8">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm text-slate-500">Welcome</p>
            <h1 class="text-2xl font-semibold">{{ auth()->user()->name }}</h1>
        </div>
        <button type="button" wire:click="logout" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium">Sign out</button>
    </div>
    <section class="mt-8 grid gap-4 sm:grid-cols-3">
        <a href="{{ route('profiles') }}" wire:navigate class="rounded-2xl border border-slate-200 bg-white p-5 hover:border-blue-300">
            <h2 class="font-semibold">Teacher profile</h2>
            <p class="mt-2 text-sm text-slate-600">School, community context, resources and special needs.</p>
        </a>
        <a href="{{ route('terms.create') }}" wire:navigate class="rounded-2xl border border-slate-200 bg-white p-5 hover:border-blue-300">
            <h2 class="font-semibold">New term</h2>
            <p class="mt-2 text-sm text-slate-600">Choose a curriculum and set lesson days and minutes.</p>
        </a>
        <a href="{{ route('schemes') }}" wire:navigate class="rounded-2xl border border-slate-200 bg-white p-5 hover:border-blue-300">
            <h2 class="font-semibold">Weekly scheme</h2>
            <p class="mt-2 text-sm text-slate-600">Assign curriculum indicators or outcomes to weeks.</p>
        </a>
    </section>
</main>
