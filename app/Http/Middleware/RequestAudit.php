<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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
            $this->write($request, $response->getStatusCode());
            $response->headers->set('X-Request-ID', $id);

            return $response;
        } catch (Throwable $e) {
            $status = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : ($e instanceof ValidationException ? 422 : 500);
            $this->write($request, $status);
            throw $e;
        }
    }

    private function write(Request $request, int $status): void
    {
        try {
            $request->attributes->set('audit_context', ['response_status' => $status]);
            app(AuditService::class)->record('http.'.($status >= 400 ? ($status === 403 || $status === 404 ? 'denied' : 'failed') : 'accessed'), 'route', null,
                ['route' => $request->route()?->getName(), 'status' => $status], null,
                $status >= 400 ? ($status === 403 || $status === 404 ? 'denied' : 'failed') : 'succeeded');
        } catch (Throwable $e) {
            Log::channel('stderr')->error('Audit request unavailable', ['exception_type' => $e::class, 'status' => $status, 'request_id' => $request->attributes->get('request_id')]);
        }
    }
}
