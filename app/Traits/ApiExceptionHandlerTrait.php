<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Exception;
use Throwable;

trait ApiExceptionHandlerTrait
{
    /**
     * Umumiy xatolik qaytarish metodi
     */
    protected function errorResponse(Throwable $e, int $defaultCode = 400): JsonResponse
    {
        $message = $e->getMessage();
        $statusCode = $defaultCode;
        $errors = null;

        // 1. Validatsiya xatolari (422 Unprocessable Entity)
        if ($e instanceof ValidationException) {
            $statusCode = 422;
            $message = __('messages.validation_failed'); // yoki $e->getMessage()
            $errors = $e->errors(); // Barcha maydonlar bo'yicha xatolar (email, password va h.k.)
        }

        // 2. Autentifikatsiya xatolari (401 Unauthorized)
        elseif ($e instanceof AuthenticationException) {
            $statusCode = 401;
            $message = __('messages.unauthenticated');
        }

        // 3. Laravel HTTP xatolari (404 Not Found, 403 Forbidden va h.k.)
        elseif ($e instanceof HttpException) {
            $statusCode = $e->getStatusCode();
            $message = $e->getMessage() ?: __('messages.http_error');
        }

        // 4. Boshqa barcha Exceptionlar
        else {
            $code = (int) $e->getCode();
            if ($code >= 100 && $code < 600) {
                $statusCode = $code;
            }
        }

        return response()->json([
            'status' => false,
            'message' => $message,
            'errors' => $errors, // Faqat ValidationException bo'lganda to'ladi, qolganida null
        ], $statusCode);
    }

    /**
     * Muvaffaqiyatli javob qaytarish
     */
    protected function successResponse($data = null, string $message = null, int $code = 200): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => $message ?: __('messages.success'),
            'data' => $data
        ], $code);
    }
}