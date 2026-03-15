<?php

namespace App\Services;

use App\Models\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PatrolMediaService
{
    public function storeUploadedFile(UploadedFile $file, string $directory, ?int $uploadedBy = null): File
    {
        $path = $file->store($directory, 'public');

        return File::create([
            'disk' => 'public',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
            'uploaded_by' => $uploadedBy,
        ]);
    }

    public function storeDataUriImage(string $dataUri, string $directory, ?int $uploadedBy = null, string $filename = 'signature.png'): File
    {
        if (!preg_match('/^data:(?<mime>image\/[a-zA-Z0-9.+-]+);base64,(?<data>.+)$/', $dataUri, $matches)) {
            abort(422, 'La firma no tiene un formato valido.');
        }

        $binary = base64_decode($matches['data'], true);
        if ($binary === false) {
            abort(422, 'La firma no se pudo procesar.');
        }

        $extension = $matches['mime'] === 'image/svg+xml'
            ? 'svg'
            : Str::after($matches['mime'], '/');
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $storedFileName = Str::slug($name) . '-' . Str::random(8) . '.' . $extension;
        $path = trim($directory, '/') . '/' . $storedFileName;

        Storage::disk('public')->put($path, $binary);

        return File::create([
            'disk' => 'public',
            'path' => $path,
            'original_name' => $filename,
            'mime_type' => $matches['mime'],
            'size' => strlen($binary),
            'checksum' => hash('sha256', $binary),
            'uploaded_by' => $uploadedBy,
        ]);
    }
}



