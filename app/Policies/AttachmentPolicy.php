<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;

/**
 * Dostęp do załączników – dziedziczy reguły NotePolicy (RF-11, RF-12, RNF-03).
 */
class AttachmentPolicy
{
    public function download(User $user, Attachment $attachment): bool
    {
        return (new NotePolicy())->view($user, $attachment->note);
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        return (new NotePolicy())->update($user, $attachment->note);
    }
}
