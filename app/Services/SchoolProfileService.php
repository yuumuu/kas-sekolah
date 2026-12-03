<?php

namespace App\Services;

use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * FR-MST-03: Pengelolaan profil sekolah & sanitasi logo via GD (hapus EXIF).
 */
class SchoolProfileService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{name: string, address?: string|null, treasurer_name?: string|null, principal_name?: string|null, logo?: UploadedFile|null}  $data
     */
    public function update(SchoolProfile $profile, array $data, User $actor, ?string $ip = null): SchoolProfile
    {
        return DB::transaction(function () use ($profile, $data, $actor, $ip): SchoolProfile {
            $oldValues = $profile->only(['name', 'address', 'logo_path', 'treasurer_name', 'principal_name']);

            $payload = [
                'name' => $data['name'],
                'address' => $data['address'] ?? null,
                'treasurer_name' => $data['treasurer_name'] ?? null,
                'principal_name' => $data['principal_name'] ?? null,
            ];

            if (isset($data['logo']) && $data['logo'] instanceof UploadedFile) {
                $newPath = $this->storeSanitizedLogo($data['logo']);
                if ($profile->logo_path !== null) {
                    Storage::disk('public')->delete($profile->logo_path);
                }
                $payload['logo_path'] = $newPath;
            }

            $profile->update($payload);

            $this->auditService->record(
                actor: $actor,
                entity: $profile,
                action: 'school_profile.updated',
                oldValues: $oldValues,
                newValues: $profile->only(['name', 'address', 'logo_path', 'treasurer_name', 'principal_name']),
                ip: $ip,
            );

            return $profile;
        });
    }

    private function storeSanitizedLogo(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $realPath !== false ? $finfo->file($realPath) : '';

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => false,
        };

        if ($source === false) {
            throw ValidationException::withMessages([
                'logo' => 'File logo tidak valid. Gunakan gambar JPG, PNG, atau WebP.',
            ]);
        }

        // Re-encode PNG untuk menghapus seluruh metadata EXIF (NFR-04).
        imagealphablending($source, false);
        imagesavealpha($source, true);
        ob_start();
        imagepng($source, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($source);

        $path = 'logos/'.Str::uuid().'.png';
        Storage::disk('public')->put($path, $binary);

        return $path;
    }
}
