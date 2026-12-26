<?php
class HttpException extends RuntimeException
{
    public function __construct(string $message, public int $status = 400, public array $errors = [])
    {
        parent::__construct($message);
    }
}
