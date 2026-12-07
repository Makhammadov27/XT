<?php

namespace App\Core;

final class Validator
{
    private array $errors = [];

    public function __construct(private array $data)
    {
    }

    private function has(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    private function filled(string $field): bool
    {
        return ($this->data[$field] ?? '') !== '';
    }

    public function error(string $field, string $message): self
    {
        if (!$this->has($field)) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function required(string $field, string $message): self
    {
        if (!$this->filled($field)) {
            $this->error($field, $message);
        }
        return $this;
    }

    public function length(string $field, int $min, int $max, string $message): self
    {
        if ($this->filled($field) && !$this->has($field)) {
            $len = mb_strlen($this->data[$field]);
            if ($len < $min || $len > $max) {
                $this->error($field, $message);
            }
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $message): self
    {
        if ($this->filled($field) && !in_array($this->data[$field], $allowed, true)) {
            $this->error($field, $message);
        }
        return $this;
    }

    public function email(string $field, string $message): self
    {
        if ($this->filled($field) && filter_var($this->data[$field], FILTER_VALIDATE_EMAIL) === false) {
            $this->error($field, $message);
        }
        return $this;
    }

    public function pattern(string $field, string $regex, string $message): self
    {
        if ($this->filled($field) && !preg_match($regex, $this->data[$field])) {
            $this->error($field, $message);
        }
        return $this;
    }

    public function integer(string $field, int $min, int $max, string $message): self
    {
        if (!$this->filled($field)) {
            return $this;
        }
        $value = filter_var($this->data[$field], FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($value === false) {
            $this->error($field, $message);
        }
        return $this;
    }

    public function check(bool $condition, string $field, string $message): self
    {
        if (!$condition) {
            $this->error($field, $message);
        }
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
