<?php

declare(strict_types=1);

if (! function_exists('rp')) {
    function rp(mixed $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('short_id')) {
    function short_id(?string $id): string
    {
        return $id === null || $id === '' ? '-' : (strlen($id) > 13 ? substr($id, 0, 4).'…'.substr($id, -6) : $id);
    }
}
