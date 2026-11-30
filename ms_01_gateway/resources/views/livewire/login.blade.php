<x-card class="mt-6">
    <h1 class="card-title text-2xl">Supply Chain</h1>
    <p class="text-base-content/60">Masuk dengan akun Anda.</p>
    <form class="flex flex-col gap-3" wire:submit="submit">
        <x-field label="Username"><input class="input w-full" type="text" wire:model="username" autofocus autocomplete="username"></x-field>
        <x-field label="Password"><input class="input w-full" type="password" wire:model="password" autocomplete="current-password"></x-field>
        @error('username') <div class="alert alert-error alert-soft" role="alert">{{ $message }}</div> @enderror
        @error('password') <div class="alert alert-error alert-soft" role="alert">{{ $message }}</div> @enderror
        <button type="submit" class="btn btn-primary btn-block" wire:loading.attr="disabled">Masuk</button>
    </form>
</x-card>
