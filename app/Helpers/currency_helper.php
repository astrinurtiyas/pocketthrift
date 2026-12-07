<?php

if (! function_exists('rupiah')) {
    /**
     * Format integer Rupiah amount without decimals: 185000 -> "Rp 185.000".
     */
    function rupiah(int $amount): string
    {
        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';

        return $prefix . number_format(abs($amount), 0, ',', '.');
    }
}

if (! function_exists('item_image_url')) {
    /**
     * Resolve item photo path to a public URL, falling back to the neutral placeholder.
     */
    function item_image_url(?string $path): string
    {
        if ($path === null || trim($path) === '') {
            return base_url('assets/images/placeholder-item.svg');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return base_url(ltrim($path, '/'));
    }
}
