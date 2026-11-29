<?php
declare(strict_types=1);

namespace App\Support;

/** Validator sederhana: kumpulkan error per field, lalu lempar ValidationException. */
final class Validator
{
    private array $errors = [];

    public function __construct(private readonly array $data)
    {
    }

    public function value(string $field): string
    {
        $v = $this->data[$field] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    private function fail(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    public function required(string $field, string $message): self
    {
        return $this->value($field) === '' ? $this->fail($field, $message) : $this;
    }

    public function length(string $field, int $min, int $max, string $message): self
    {
        $len = mb_strlen($this->value($field));
        if ($this->value($field) !== '' && ($len < $min || $len > $max)) {
            $this->fail($field, $message);
        }
        return $this;
    }

    public function email(string $field, string $message): self
    {
        $v = $this->value($field);
        if ($v !== '' && (mb_strlen($v) > 254 || filter_var($v, FILTER_VALIDATE_EMAIL) === false)) {
            $this->fail($field, $message);
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $message): self
    {
        return in_array($this->value($field), $allowed, true) ? $this : $this->fail($field, $message);
    }

    public function date(string $field, string $message): self
    {
        $v = $this->value($field);
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        if ($v !== '' && ($d === false || $d->format('Y-m-d') !== $v)) {
            $this->fail($field, $message);
        }
        return $this;
    }

    public function regex(string $field, string $pattern, string $message): self
    {
        $v = $this->value($field);
        return ($v !== '' && !preg_match($pattern, $v)) ? $this->fail($field, $message) : $this;
    }

    public function check(bool $condition, string $field, string $message): self
    {
        return $condition ? $this : $this->fail($field, $message);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validate(): void
    {
        if ($this->errors !== []) {
            throw new ValidationException($this->errors);
        }
    }
}
