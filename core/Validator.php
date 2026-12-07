<?php
declare(strict_types=1);

namespace App\Core;

class Validator
{
    private array $errors = [];

    public function validate(array $data, array $rules): bool
    {
        $this->errors = [];
        foreach ($rules as $field => $ruleStr) {
            $ruleList = explode('|', $ruleStr);
            $val = $data[$field] ?? null;
            $strVal = is_string($val) ? trim($val) : (is_numeric($val) ? (string) $val : '');

            foreach ($ruleList as $rule) {
                if ($rule === 'required' && ($val === null || $strVal === '')) {
                    $this->errors[$field][] = "Field {$field} wajib diisi.";
                }
                if ($strVal === '') {
                    continue;
                }
                if ($rule === 'email' && !filter_var($strVal, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = "Format email {$field} tidak valid.";
                } elseif ($rule === 'numeric' && !is_numeric($strVal)) {
                    $this->errors[$field][] = "Field {$field} harus berupa angka.";
                } elseif ($rule === 'date' && strtotime($strVal) === false) {
                    $this->errors[$field][] = "Format tanggal {$field} tidak valid.";
                } elseif (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (mb_strlen($strVal) > $max) {
                        $this->errors[$field][] = "Field {$field} maksimal {$max} karakter.";
                    }
                } elseif (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (mb_strlen($strVal) < $min) {
                        $this->errors[$field][] = "Field {$field} minimal {$min} karakter.";
                    }
                } elseif (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));
                    if (!in_array($strVal, $allowed, true)) {
                        $this->errors[$field][] = "Pilihan {$field} tidak valid.";
                    }
                }
            }
        }
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): string
    {
        foreach ($this->errors as $list) {
            if (!empty($list)) {
                return $list[0];
            }
        }
        return 'Data tidak valid.';
    }
}
