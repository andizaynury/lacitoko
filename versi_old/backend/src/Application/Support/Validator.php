<?php
declare(strict_types=1);
namespace App\Application\Support;

final class Validator
{
    private array $errors = [];

    public function required(array $data, array $fields): self
    {
        foreach ($fields as $f) {
            if (!isset($data[$f]) || (is_string($data[$f]) && trim($data[$f]) === '')) {
                $this->errors[$f] = "$f wajib diisi";
            }
        }
        return $this;
    }

    public function number(array $data, array $fields): self
    {
        foreach ($fields as $f) {
            if (isset($data[$f]) && $data[$f] !== '' && !is_numeric($data[$f])) {
                $this->errors[$f] = "$f harus berupa angka";
            }
        }
        return $this;
    }

    public function int(array $data, array $fields): self
    {
        foreach ($fields as $f) {
            if (isset($data[$f]) && $data[$f] !== '' && filter_var($data[$f], FILTER_VALIDATE_INT) === false) {
                $this->errors[$f] = "$f harus berupa bilangan bulat";
            }
        }
        return $this;
    }

    public function email(array $data, array $fields): self
    {
        foreach ($fields as $f) {
            if (!empty($data[$f]) && !filter_var($data[$f], FILTER_VALIDATE_EMAIL)) {
                $this->errors[$f] = "$f tidak valid";
            }
        }
        return $this;
    }

    public function in(array $data, string $field, array $allowed): self
    {
        if (isset($data[$field]) && !in_array($data[$field], $allowed, true)) {
            $this->errors[$field] = "$field tidak valid";
        }
        return $this;
    }

    public function fails(): bool { return !empty($this->errors); }
    public function errors(): array { return $this->errors; }
}