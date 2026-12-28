<main class="flex min-h-screen items-center justify-center px-5 py-10">
    <div class="w-full max-w-md space-y-6">
        <div class="flex flex-col items-center text-center">
            <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-500 text-lg font-bold text-white shadow-sm">LP</span>
            <h1 class="fp-title mt-4">Create account</h1>
            <p class="fp-muted mt-1">{{ config('app.name', 'Lesson Plan Generator') }}</p>
        </div>

        <div class="fp-card fp-card-body">
            <form wire:submit="register" class="space-y-4">
                <div>
                    <label for="name" class="fp-label">Name</label>
                    <input id="name" type="text" wire:model="name" class="fp-input" autocomplete="name">
                    @error('name')<p class="fp-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="fp-label">Email</label>
                    <input id="email" type="email" wire:model="email" class="fp-input" autocomplete="email">
                    @error('email')<p class="fp-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="fp-label">Password</label>
                    <input id="password" type="password" wire:model="password" class="fp-input" autocomplete="new-password">
                    @error('password')<p class="fp-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="fp-label">Confirm password</label>
                    <input id="password_confirmation" type="password" wire:model="password_confirmation" class="fp-input" autocomplete="new-password">
                </div>
                <button type="submit" class="fp-btn-primary w-full">Create account</button>
            </form>
            <p class="mt-5 text-center text-sm text-slate-500">Already have an account? <a href="{{ route('login') }}" wire:navigate class="font-semibold text-amber-700 hover:text-amber-800">Sign in</a></p>
        </div>
    </div>
</main>
