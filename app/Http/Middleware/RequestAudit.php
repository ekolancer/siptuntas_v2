<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RequestAudit
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = (string) Str::uuid();
        $request->attributes->set('request_id', $id);
        Log::withContext(['request_id' => $id]);
        try {
            $response = $next($request);
            $this->writeDeniedAccess($request, $response->getStatusCode());
            $response->headers->set('X-Request-ID', $id);

            return $response;
        } catch (Throwable $e) {
            $status = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;
            $this->writeDeniedAccess($request, $status);
            throw $e;
        }
    }

    private function writeDeniedAccess(Request $request, int $status): void
    {
        if ($status !== 403 || ! $request->route()?->getName()) {
            return;
        }

        try {
            $request->attributes->set('audit_context', ['response_status' => $status]);
            app(AuditService::class)->record('access.denied', 'route', null,
                ['route' => $request->route()->getName(), 'path' => '/'.$request->path(), 'status' => $status], null, 'denied');
        } catch (Throwable $e) {
            Log::channel('stderr')->error('Audit request unavailable', ['exception_type' => $e::class, 'status' => $status, 'request_id' => $request->attributes->get('request_id')]);
        }
    }
}
