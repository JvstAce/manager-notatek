<?php

namespace App\Support;

/**
 * Słownik zdarzeń logu audytowego (Część 2, rozdz. 9.5).
 * Zdarzenia note.shared / note.unshared / reminder.failed dojdą razem z RF-13 i RF-14 (wersja 2.0).
 */
final class AuditEvent
{
    public const REGISTER = 'auth.register';
    public const LOGIN_SUCCESS = 'auth.login_success';
    public const LOGIN_FAILED = 'auth.login_failed';
    public const LOCKOUT = 'auth.lockout';
    public const LOGOUT = 'auth.logout';
    public const ACCESS_DENIED = 'access.denied';
    public const NOTE_STATUS_CHANGED = 'note.status_changed';
    public const NOTE_DELETED = 'note.deleted';
    public const ATTACHMENT_DELETED = 'attachment.deleted';
    public const USER_BLOCKED = 'admin.user_blocked';
    public const USER_UNBLOCKED = 'admin.user_unblocked';
}
