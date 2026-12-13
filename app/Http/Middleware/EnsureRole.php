<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use App\Support\AuditEvent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * role:student / role:admin – 403 dla użytkownika bez wymaganej roli (Część 2, rozdz. 4.1).
 */
class EnsureRole
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== $role) {
            $this->audit->log(AuditEvent::ACCESS_DENIED, $user, null, [
                'route' => $request->path(),
                'required_role' => $role,
            ]);
            abort(403);
        }

        return $next($request);
    }
}
