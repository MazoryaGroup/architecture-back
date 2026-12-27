<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class Handler extends ExceptionHandler
{
    protected function shouldReturnJson($request, Throwable $e)
    {
        return $request->is('api', 'api/*')
            || parent::shouldReturnJson($request, $e);
    }

    public function render($request, Throwable $exception)
    {
        // مدیریت استاندارد خطاها توسط Laravel
        $response = parent::render($request, $exception);

        // پنل Filament و مسیرهای Web دست‌نخورده بمانند
        if (!$request->is('api', 'api/*')) {
            return $response;
        }

        $status = $response->getStatusCode();

        if ($status < 400) {
            return $response;
        }

        $body = $response instanceof JsonResponse
            ? json_decode($response->getContent(), true)
            : [];

        $originalMessage = $body['message'] ?? null;

        $message = match (true) {

            $status >= 500 =>
            'Internal server error.',

            $status === 401 =>
            'Unauthenticated.',

            $status === 404 =>
            'Requested resource not found.',

            $status === 405 =>
            'Method not allowed.',

            $status === 429 =>
            'Too many requests.',

            is_string($originalMessage) &&
            $originalMessage !== '' =>
            $originalMessage,

            default =>
                Response::$statusTexts[$status] ?? 'Request failed.',
        };

        $payload = [
            'is_status' => false,
            'statusCode' => $status,
            'message' => $message,
        ];

        // Validation errors
        if ($status === 422) {
            $payload['errors'] = $body['errors'] ?? [];
        }

        // حفظ Headerهای اصلی مانند Retry-After
        if ($response instanceof JsonResponse) {

            $response->headers->remove('Content-Length');

            return $response->setData($payload);
        }

        $headers = [];

        foreach ([
                     'Retry-After',
                     'Allow',
                     'WWW-Authenticate',
                     'X-RateLimit-Limit',
                     'X-RateLimit-Remaining',
                     'X-RateLimit-Reset',
                 ] as $header) {

            if ($response->headers->has($header)) {
                $headers[$header] = $response->headers->all($header);
            }
        }

        return response()->json(
            $payload,
            $status,
            $headers
        );
    }
}
