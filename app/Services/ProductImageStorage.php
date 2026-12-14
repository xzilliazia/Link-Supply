<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;

class ProductImageStorage
{
    public function store(UploadedFile $image): string
    {
        $path = $image->storePublicly('products', 'public');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Gambar produk gagal disimpan.');
        }

        return $path;
    }
}
