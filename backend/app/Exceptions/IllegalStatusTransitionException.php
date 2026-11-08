<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IllegalStatusTransitionException extends Exception
{
    public function __construct(
        string $message = 'Transisi status tidak valid',
        int $code = 409,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'errors' => [
                'status' => [$this->getMessage()],
            ],
            'code' => 'ILLEGAL_STATUS_TRANSITION',
        ], 409);
    }
}
