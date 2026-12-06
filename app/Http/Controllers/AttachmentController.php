<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * FR-TRX-05 & BR-09: Unduh/lihat & hapus lampiran bukti privat yang terotorisasi.
 */
class AttachmentController extends Controller
{
    public function show(Request $request, Attachment $attachment, AttachmentService $service): StreamedResponse
    {
        Gate::authorize('view', $attachment);

        return $service->streamResponse($attachment, $request->boolean('download'));
    }

    public function destroy(Request $request, Attachment $attachment, AttachmentService $service): RedirectResponse
    {
        Gate::authorize('delete', $attachment);

        $service->delete($attachment, $request->user(), $request->ip());

        return back()->with('success', 'Lampiran bukti berhasil dihapus.');
    }
}
