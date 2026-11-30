<?php

declare(strict_types=1);

namespace App\Livewire\Retail;

use App\Livewire\Page;

class Dashboard extends Page
{
    public const SERVICE = 'retail';

    use ScopesRetail;

    public const ROLES = ['RETAIL_MANAGER', 'OWNER'];

    public string $from = '';

    public string $to = '';

    public function render()
    {
        $range = ['from' => $this->from, 'to' => $this->to === '' ? '' : $this->to.' 23:59:59'];
        $scoped = $range + ['retail_id' => $this->retail()];

        $compare = collect($this->fetch(fn () => $this->api()->get('dashboard/retails/compare', $range)['data']));
        if ($this->lockedRetail() !== null) {
            $compare = $compare->where('retail_id', $this->lockedRetail());
        }

        return view('livewire.retail.dashboard', [
            'retails' => $this->retails(),
            'locked' => $this->lockedRetail() !== null,
            'overview' => $this->fetch(fn () => $this->api()->get('dashboard/overview', $scoped)['data'], null),
            'items' => $this->fetch(fn () => $this->api()->get('dashboard/items/analysis', $scoped)['data']),
            'compare' => $compare,
        ]);
    }
}
