<?php

namespace App\Http\Middleware;

use App\Dto\IdempotencyKey\IdempotencyContext;
use App\Exceptions\IdempotencyKeyReusedException;
use App\Exceptions\MissingIdempotencyKeyException;
use App\Services\IdempotencyExecutor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyKeyMiddleware
{
    public function __construct(
        private readonly IdempotencyExecutor $executor,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     *
     * @throws MissingIdempotencyKeyException
     * @throws IdempotencyKeyReusedException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->user('api')->id;
        $idempotencyKey = $request->header('X-Idempotency-Key');
        $operation = $request->getRequestUri();
        $body = $request->post();
        $files = $request->allFiles();
        $action = fn (): Response => $next($request);

        if ($idempotencyKey === null || trim($idempotencyKey) === '' || mb_strlen($idempotencyKey) > 255) {
            throw new MissingIdempotencyKeyException;
        }

        $context = new IdempotencyContext($userId, $idempotencyKey, $operation, $body, $files, $action);

        return $this->executor->handle($context);
    }
}
