<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Support\Ui\Api;
use App\Support\Ui\ApiError;
use App\Support\Ui\Viewer;
use Closure;
use Flux\Flux;
use Livewire\Component;

/** Base for every page behind the login. */
abstract class Page extends Component
{
    /** Roles allowed to open the page. */
    public const ROLES = [];

    /** Key in config/ui.php of the service this page talks to. */
    public const SERVICE = '';

    /** Outcome of this request, shown as toasts. */
    protected ?string $notice = null;

    protected ?string $failure = null;

    /** Whether the add/edit modal is open. */
    public bool $showForm = false;

    /** Runs on the first render and on every Livewire action, so access cannot be skipped. */
    public function boot(): void
    {
        if (! $this->auth()->check()) {
            abort_if(request()->hasHeader('X-Livewire'), 401);
            abort(redirect()->route('login'));
        }

        abort_unless($this->auth()->is(...static::ROLES), 403, 'Peran Anda tidak memiliki akses ke halaman ini.');
        $this->notice = $this->failure = null;
    }

    /** Runs after render(), so failures from fetch() are included. */
    public function rendering(): void
    {
        if ($this->notice) {
            Flux::toast(text: $this->notice, variant: 'success');
        }
        if ($this->failure) {
            Flux::toast(text: $this->failure, duration: 10000, variant: 'danger');
        }
    }

    public function openForm(): void
    {
        $this->closeForm();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->reset('showForm', ...$this->formFields());
        $this->resetValidation();
    }

    /**
     * Properties the modal form edits, cleared when it opens and closes.
     *
     * @return list<string>
     */
    protected function formFields(): array
    {
        return [];
    }

    protected function auth(): Viewer
    {
        return app(Viewer::class);
    }

    protected function api(): Api
    {
        return new Api($this->auth(), static::SERVICE);
    }

    /** Guard for a write action; several services have no authorization of their own. */
    protected function allow(string ...$roles): void
    {
        abort_unless($this->auth()->is(...$roles), 403, 'Peran Anda tidak boleh melakukan tindakan ini.');
    }

    /** Runs a write and reports the outcome on the page. */
    protected function attempt(Closure $action, string $success): bool
    {
        try {
            $action();
        } catch (ApiError $error) {
            $this->failure = $error->getMessage();

            return false;
        }
        $this->notice = $success;

        return true;
    }

    /** Reads data for rendering; a failing service shows a message instead of an error page. */
    protected function fetch(Closure $read, mixed $fallback = []): mixed
    {
        try {
            return $read() ?? $fallback;
        } catch (ApiError $error) {
            $this->failure = $error->getMessage();

            return $fallback;
        }
    }
}
