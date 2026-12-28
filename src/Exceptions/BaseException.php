<?php

namespace TookanTech\Chapaar\Exceptions;

use RuntimeException;

abstract class BaseException extends RuntimeException
{
    public function __construct(
        string $message,
        int $code = 0,
        protected mixed $response = null,
    ) {
        parent::__construct($message, $code);
    }

    public function getResponse(): mixed
    {
        return $this->response;
    }

    public function errorMessage(): string
    {
        return "\r\n".$this->getName()."[{$this->code}] : {$this->message}\r\n";
    }

    abstract public function getName();
}
