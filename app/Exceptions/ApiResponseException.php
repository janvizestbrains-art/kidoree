<?php

namespace App\Exceptions;

use App\Helpers\ResponseHelper;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Short-circuits an API request with a formatted response.
 *
 * This replaces the old `die(0)` inside ResponseHelper::send(). Throwing unwinds
 * the stack the way `die` did — so callers that invoke directValidation() as a
 * bare statement still stop on failure — but terminable middleware runs, DB
 * transactions roll back, and the response is assertable in tests.
 *
 * Laravel calls render() on an exception before any registered render callback,
 * so this renders itself and keeps the exact wire format the mobile clients
 * already depend on.
 */
class ApiResponseException extends Exception
{
    public function __construct(
        protected int $statusCode,
        string $message = '',
        protected mixed $data = null,
        // Top-level keys beside status/message/data — `errors` on a
        // validation failure.
        protected ?array $extra = null,
    ) {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse
    {
        return ResponseHelper::send($this->statusCode, $this->getMessage(), $this->data, $this->extra);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getData(): mixed
    {
        return $this->data;
    }
}
