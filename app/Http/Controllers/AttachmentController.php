<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function download(Attachment $attachment): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($attachment->path), 404);

        return Storage::disk('public')->download($attachment->path, $attachment->original_name);
    }

    public function destroy(Attachment $attachment)
    {
        $noteId = $attachment->note_id;

        Storage::disk('public')->delete($attachment->path);

        $attachment->delete();

        return redirect()
            ->route('notes.edit', $noteId)
            ->with('success', 'Załącznik został usunięty.');
    }
}
