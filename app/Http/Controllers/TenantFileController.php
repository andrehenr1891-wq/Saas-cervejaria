<?php

namespace App\Http\Controllers;

use App\Support\TenantStorage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TenantFileController extends Controller
{
    public function download(string $folder, string $filename): BinaryFileResponse
    {
        $relative = basename($folder) . '/' . basename($filename);
        if (!TenantStorage::exists($relative)) {
            abort(404);
        }

        return response()->file(TenantStorage::absolutePath($relative));
    }
}
