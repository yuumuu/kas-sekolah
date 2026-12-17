<?php

namespace App\Http\Requests\Ocr;

use App\Models\AppSetting;
use App\Models\OcrScan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreOcrScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', OcrScan::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxPhotos = max(1, (int) (AppSetting::query()->first()?->max_scan_photos ?? 5));

        return [
            'photos' => ['required', 'array', 'min:1', "max:{$maxPhotos}"],
            'photos.*' => ['required', 'file'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxPhotos = max(1, (int) (AppSetting::query()->first()?->max_scan_photos ?? 5));

        return [
            'photos.required' => 'Unggah minimal 1 foto kuitansi untuk dipindai (FR-OCR-01).',
            'photos.min' => 'Unggah minimal 1 foto kuitansi untuk dipindai (FR-OCR-01).',
            'photos.max' => "Jumlah foto maksimal {$maxPhotos} lembar per scan (FR-OCR-01).",
        ];
    }
}
