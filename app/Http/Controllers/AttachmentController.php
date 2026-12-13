<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Services\AuditLogger;
use App\Support\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * API-14, API-15 – pobieranie i usuwanie załączników (RF-11, RF-12).
 * Pliki leżą na prywatnym dysku "local" (storage/app/private) – ADR-03, RNF-04.
 */
class AttachmentController extends Controller
{
    public const DISK = 'local';

    public function download(Attachment $attachment): StreamedResponse
    {
        Gate::authorize('download', $attachment);

        abort_unless(Storage::disk(self::DISK)->exists($attachment->path), 404);

        return Storage::disk(self::DISK)->download($attachment->path, $attachment->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, Attachment $attachment, AuditLogger $audit)
    {
        Gate::authorize('delete', $attachment);

        $noteId = $attachment->note_id;

        Storage::disk(self::DISK)->delete($attachment->path);
        $attachment->delete();

        $audit->log(AuditEvent::ATTACHMENT_DELETED, $request->user(), $attachment, [
            'original_name' => $attachment->original_name,
        ]);

        return redirect()
            ->route('notes.edit', $noteId)
            ->with('success', 'Załącznik został usunięty.');
    }
}
