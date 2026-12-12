<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Walidator danych wejściowych z formularzy (z polskimi komunikatami błędów).
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function required(string $field, mixed $value, string $label): self
    {
        if (!is_scalar($value) || trim((string)$value) === '') {
            $this->errors[$field] ??= "Pole „{$label}” jest wymagane.";
        }
        return $this;
    }

    public function email(string $field, mixed $value, string $label = 'E-mail'): self
    {
        $str = trim((string)$value);
        if ($str !== '' && !filter_var($str, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] ??= "Pole „{$label}” musi zawierać poprawny adres e-mail.";
        }
        return $this;
    }

    public function minLen(string $field, mixed $value, int $min, string $label): self
    {
        $str = trim((string)$value);
        if ($str !== '' && mb_strlen($str, 'UTF-8') < $min) {
            $this->errors[$field] ??= "Pole „{$label}” musi mieć co najmniej {$min} znaków.";
        }
        return $this;
    }

    public function maxLen(string $field, mixed $value, int $max, string $label): self
    {
        $str = trim((string)$value);
        if (mb_strlen($str, 'UTF-8') > $max) {
            $this->errors[$field] ??= "Pole „{$label}” może mieć maksymalnie {$max} znaków.";
        }
        return $this;
    }

    public function numberRange(string $field, mixed $value, float $min, float $max, string $label): self
    {
        if (!is_numeric($value) || (float)$value < $min || (float)$value > $max) {
            $this->errors[$field] ??= "Pole „{$label}” musi być liczbą z zakresu od {$min} do {$max}.";
        }
        return $this;
    }

    /** @param array<int, string|int> $allowed */
    public function inList(string $field, mixed $value, array $allowed, string $label): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] ??= "Nieprawidłowa wartość pola „{$label}”.";
        }
        return $this;
    }

    public function addError(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $err) {
            return $err;
        }
        return null;
    }
}
