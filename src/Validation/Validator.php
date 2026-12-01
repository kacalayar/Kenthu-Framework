<?php

declare(strict_types=1);

namespace Kenthu\Validation;

/**
 * Rule-based input validator (required, email, min, max, numeric).
 */
final class Validator
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $rules
     * @return array<string, mixed>
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $fieldRules = array_filter(explode('|', $ruleString));

            foreach ($fieldRules as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

                $message = match ($name) {
                    'required' => ($value === null || $value === '') ? "{$field} is required." : null,
                    'email' => ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false)
                        ? "{$field} must be a valid email address." : null,
                    'numeric' => ($value !== null && $value !== '' && !is_numeric($value))
                        ? "{$field} must be numeric." : null,
                    'min' => ($value !== null && $value !== '' && mb_strlen((string) $value) < (int) $param)
                        ? "{$field} must be at least {$param} characters." : null,
                    'max' => ($value !== null && $value !== '' && mb_strlen((string) $value) > (int) $param)
                        ? "{$field} may not be greater than {$param} characters." : null,
                    default => null,
                };

                if ($message !== null) {
                    $errors[$field][] = $message;
                }
            }

            if (!isset($errors[$field]) && array_key_exists($field, $data)) {
                $validated[$field] = $value;
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $validated;
    }
}
