<?php

declare(strict_types=1);

namespace AntiPatterns\HomemadeFramework\solution;

final readonly class Response
{
    public function __construct(public int $status, public string $body)
    {
    }

    public static function json(int $status, array $data): self
    {
        return new self($status, json_encode($data, JSON_THROW_ON_ERROR));
    }
}
