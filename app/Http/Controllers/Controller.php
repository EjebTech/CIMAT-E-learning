<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    /**
     * Prépare la colonne FichierCorrection : nouveau fichier, retrait demandé ou valeur inchangée.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function withCorrectionFile(FormRequest $request, array $data): array
    {
        unset($data['FichierCorrection'], $data['SupprimerFichierCorrection']);

        if ($request->hasFile('FichierCorrection')) {
            $data['FichierCorrection'] = $this->storePublicUpload($request->file('FichierCorrection'), 'corrections');
        } elseif ($request->boolean('SupprimerFichierCorrection')) {
            $data['FichierCorrection'] = null;
        }

        return $data;
    }

    protected function deletePublicFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
