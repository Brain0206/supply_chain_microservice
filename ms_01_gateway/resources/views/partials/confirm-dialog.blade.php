{{-- Opened by any element with data-confirm; its wire:click only runs after "Ya, lanjutkan". --}}
<dialog id="confirm-dialog" class="modal modal-bottom sm:modal-middle" aria-labelledby="confirm-title">
    <div class="modal-box">
        <h2 id="confirm-title" class="text-lg font-bold">Konfirmasi</h2>
        <p class="py-3" data-confirm-message></p>
        <form method="dialog" class="modal-action">
            <button class="btn" value="">Batal</button>
            <button class="btn btn-error" value="ok">Ya, lanjutkan</button>
        </form>
    </div>
</dialog>
<script>
    (() => {
        const dialog = document.getElementById('confirm-dialog');
        let target = null;

        // Capture phase, so this runs before Livewire's own click handler.
        document.addEventListener('click', (event) => {
            const element = event.target.closest('[data-confirm]');
            if (! element || element.dataset.confirmed) return;
            event.preventDefault();
            event.stopPropagation();
            target = element;
            dialog.querySelector('[data-confirm-message]').textContent = element.dataset.confirm;
            dialog.returnValue = '';
            dialog.showModal();
        }, true);

        dialog.addEventListener('close', () => {
            if (dialog.returnValue === 'ok' && target?.isConnected) {
                target.dataset.confirmed = '1';
                target.click();
                delete target.dataset.confirmed;
            }
            target = null;
        });
    })();
</script>
