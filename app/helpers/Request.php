<?php
class Request
{
    public array $query;
    private ?array $body = null;

    public function __construct(public array $params = [])
    {
        $this->query = $_GET;
    }

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function body(): array
    {
        if ($this->body !== null) {
            return $this->body;
        }
        if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            $raw = file_get_contents('php://input');
            $data = $raw === '' ? [] : json_decode($raw, true);
            if (!is_array($data)) {
                throw new HttpException('Body JSON tidak valid.', 400);
            }
            return $this->body = $data;
        }
        return $this->body = $_POST;
    }

    public function get(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = filter_var($this->get($key), FILTER_VALIDATE_INT);
        return $value === false ? $default : $value;
    }

    public function id(): int
    {
        return (int) ($this->params['id'] ?? 0);
    }

    /** @return array{0:int,1:int} [halaman, per_halaman] */
    public function paging(int $default = 10, int $max = 100): array
    {
        return [max(1, $this->int('page', 1)), min($max, max(1, $this->int('per_page', $default)))];
    }
}
