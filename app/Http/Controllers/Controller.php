<?php

namespace App\Http\Controllers;

use Illuminate\Http\UploadedFile;
use RuntimeException;

abstract class Controller
{
    protected function storePublicUpload(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, 'public');

        if ($path === false) {
            throw new RuntimeException("Le fichier n’a pas pu être enregistré dans {$directory}.");
        }

        return $path;
    }
}
