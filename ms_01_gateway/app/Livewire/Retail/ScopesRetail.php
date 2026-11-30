<?php

declare(strict_types=1);

namespace App\Livewire\Retail;

/**
 * Cashiers and retail managers are locked to the retail in their token; other
 * roles pick one. The retail service has no authorization, so this is enforced here.
 */
trait ScopesRetail
{
    public string $retailId = '';

    protected function lockedRetail(): ?string
    {
        return $this->auth()->is('CASHIER', 'RETAIL_MANAGER') ? (string) $this->auth()->claim('retail_id') : null;
    }

    protected function retail(): string
    {
        return $this->lockedRetail() ?? $this->retailId;
    }

    protected function retails(): array
    {
        $retails = collect($this->fetch(fn () => $this->api()->get('retails')['data']));
        if (($locked = $this->lockedRetail()) !== null) {
            $retails = $retails->where('id', $locked);
        }

        return $retails->values()->all();
    }

    /** Loads a sale or restock request and rejects one belonging to another retail. */
    protected function owned(string $resource, string $id): array
    {
        $record = $this->api()->get($resource.'/'.rawurlencode($id))['data'];
        abort_unless($this->lockedRetail() === null || $record['retail_id'] === $this->lockedRetail(), 404);

        return $record;
    }
}
