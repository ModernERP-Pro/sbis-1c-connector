<?php

namespace App\Sbis\Exception;

class SbisApiException extends \RuntimeException
{
    private ?int $httpCode;
    private ?array $responseBody;

    public function __construct(string $message, ?int $httpCode = null, ?array $responseBody = null, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->httpCode = $httpCode;
        $this->responseBody = $responseBody;
    }

    public function getHttpCode(): ?int
    {
        return $this->httpCode;
    }

    public function getResponseBody(): ?array
    {
        return $this->responseBody;
    }
}
