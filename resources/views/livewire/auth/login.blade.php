<main class="flex min-h-screen items-center justify-center px-5 py-10">
    <div class="w-full max-w-md space-y-6">
        <div class="flex flex-col items-center text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-500 text-lg font-bold text-white shadow-sm">LP</span>
            <h1 class="fp-title mt-4">Sign in</h1>
            <p class="fp-muted mt-1">{{ config('app.name', 'Lesson Plan Generator') }}</p>
        </div>

        <div class="fp-card fp-card-body">
            <form wire:submit="login" class="space-y-4">
                <div>
                    <label for="email" class="fp-label">Email</label>
                    <input id="email" type="email" wire:model="email" class="fp-input" autocomplete="email">
                    @error('email')<p class="fp-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="fp-label">Password</label>
                    <input id="password" type="password" wire:model="password" class="fp-input" autocomplete="current-password">
                    @error('password')<p class="fp-error">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" wire:model="remember" class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                    Remember me
                </label>
                <button type="submit" class="fp-btn-primary w-full">Sign in</button>
            </form>
            <p class="mt-5 text-center text-sm text-slate-500">No account yet? <a href="{{ route('register') }}" wire:navigate class="font-semibold text-amber-700 hover:text-amber-800">Create one</a></p>
        </div>
    </div>
</main>
