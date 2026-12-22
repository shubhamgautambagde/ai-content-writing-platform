<?php
declare(strict_types=1);

namespace App\Services;

class Validator
{
    private array $errors = [];
    private array $values = [];

    public static function make(array $input, array $rules): self
    {
        $v = new self();
        foreach ($rules as $field => $ruleSet) {
            $value = $input[$field] ?? null;
            foreach (explode('|', (string)$ruleSet) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $v->apply($field, $value, $name, $arg);
            }
            if (!isset($v->errors[$field]) && $value !== null && !is_array($value)) {
                $v->values[$field] = trim((string)$value);
            } elseif (is_array($value)) {
                $v->values[$field] = $value;
            }
        }
        return $v;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        $first = reset($this->errors);
        return is_array($first) ? ($first[0] ?? null) : null;
    }

    public function valid(): array
    {
        return $this->values;
    }

    private function apply(string $field, mixed $value, string $rule, ?string $arg): void
    {
        $label = ucwords(str_replace('_', ' ', $field));
        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && $value === [])) {
                    $this->errors[$field][] = "{$label} is required.";
                }
                break;
            case 'email':
                if ($value !== '' && $value !== null && !filter_var((string)$value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = "{$label} must be a valid email address.";
                }
                break;
            case 'min':
                if (is_string($value) && mb_strlen($value) < (int)$arg) {
                    $this->errors[$field][] = "{$label} must be at least {$arg} characters.";
                }
                break;
            case 'max':
                if (is_string($value) && mb_strlen($value) > (int)$arg) {
                    $this->errors[$field][] = "{$label} may not exceed {$arg} characters.";
                }
                break;
            case 'int':
                if ($value !== '' && $value !== null && !ctype_digit((string)$value)) {
                    $this->errors[$field][] = "{$label} must be a whole number.";
                }
                break;
            case 'in':
                $allowed = explode(',', (string)$arg);
                if ($value !== '' && $value !== null && !in_array((string)$value, $allowed, true)) {
                    $this->errors[$field][] = "{$label} has an invalid value.";
                }
                break;
            case 'bool':
                $this->values[$field] = in_array($value, [1, '1', true, 'on'], true) ? 1 : 0;
                break;
        }
    }
}
