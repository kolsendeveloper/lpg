<main class="mx-auto flex min-h-screen max-w-md items-center px-5">
    <div class="w-full rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-semibold">Create account</h1>
        <form wire:submit="register" class="mt-6 space-y-4">
            <div>
                <label for="name" class="block text-sm font-medium">Name</label>
                <input id="name" type="text" wire:model="name" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" autocomplete="name">
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input id="email" type="email" wire:model="email" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" autocomplete="email">
                @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="block text-sm font-medium">Password</label>
                <input id="password" type="password" wire:model="password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" autocomplete="new-password">
                @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium">Confirm password</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" autocomplete="new-password">
            </div>
            <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-2.5 font-medium text-white">Create account</button>
        </form>
        <p class="mt-5 text-center text-sm">Already have an account? <a href="{{ route('login') }}" wire:navigate class="font-medium text-blue-700">Sign in</a></p>
    </div>
</main>
