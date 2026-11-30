<div class="card login">
    <h1>Supply Chain</h1>
    <p class="muted">Masuk dengan akun Anda.</p>
    <form wire:submit="submit">
        <label>Username <input type="text" wire:model="username" autofocus autocomplete="username"></label>
        <label>Password <input type="password" wire:model="password" autocomplete="current-password"></label>
        @error('username') <p class="msg bad">{{ $message }}</p> @enderror
        @error('password') <p class="msg bad">{{ $message }}</p> @enderror
        <button type="submit" wire:loading.attr="disabled">Masuk</button>
    </form>
</div>
