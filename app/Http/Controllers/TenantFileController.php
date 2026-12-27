<?php

namespace App\Http\Controllers;

use App\Support\TenantStorage;

class TenantFileController extends Controller
{
    public function download(string $folder, string $filename)
    {
        $relative = basename($folder) . '/' . basename($filename);
        if (!TenantStorage::exists($relative)) {
            abort(404);
        }

        return TenantStorage::response($relative);
    }
}
