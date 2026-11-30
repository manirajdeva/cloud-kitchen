<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Server-side validation.
 *
 *   $v = Validator::make($data, ['email' => 'required|email|max:190', 'pincode' => 'required|pincode']);
 *   if ($v->fails()) { ... $v->errors() ... }
 *
 * Rules: required, email, phone (Indian 10-digit mobile), pincode (6 digits), min:n, max:n (string length),
 *        numeric, integer, between:a,b (numeric), in:a,b,c, same:field, password (8+ chars, letter + digit),
 *        date (Y-m-d), slug, accepted.
 */
final class Validator
{
    private array $errors = [];

    private function __construct(private array $data)
    {
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        $v = new self($data);
        foreach ($rules as $field => $ruleString) {
            $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $rulesList = explode('|', $ruleString);
            $isEmpty = $value === null || $value === '' || $value === [];

            foreach ($rulesList as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                if ($name !== 'required' && $name !== 'accepted' && $isEmpty) {
                    continue; // optional & empty → skip remaining rules
                }
                $error = $v->check($name, $arg, $value, $label);
                if ($error !== null) {
                    $v->errors[$field] = $error;
                    break;
                }
            }
        }
        return $v;
    }

    private function check(string $rule, ?string $arg, mixed $value, string $label): ?string
    {
        $s = is_scalar($value) ? (string) $value : '';
        return match ($rule) {
            'required' => ($value === null || $s === '' && !is_array($value)) ? "{$label} is required." : null,
            'accepted' => in_array($value, ['1', 'on', 'yes', true, 1], true) ? null : "You must accept the {$label}.",
            'email'    => filter_var($s, FILTER_VALIDATE_EMAIL) ? null : "Enter a valid email address.",
            'phone'    => preg_match('/^[6-9]\d{9}$/', preg_replace('/^(\+91|91|0)/', '', preg_replace('/[\s\-]/', '', $s))) ? null : "Enter a valid 10-digit mobile number.",
            'pincode'  => preg_match('/^[1-9]\d{5}$/', $s) ? null : "Enter a valid 6-digit PIN code.",
            'min'      => mb_strlen($s) >= (int) $arg ? null : "{$label} must be at least {$arg} characters.",
            'max'      => mb_strlen($s) <= (int) $arg ? null : "{$label} must be at most {$arg} characters.",
            'numeric'  => is_numeric($s) ? null : "{$label} must be a number.",
            'integer'  => filter_var($s, FILTER_VALIDATE_INT) !== false ? null : "{$label} must be a whole number.",
            'between'  => (function () use ($s, $arg, $label) {
                [$a, $b] = explode(',', (string) $arg);
                return is_numeric($s) && $s >= $a && $s <= $b ? null : "{$label} must be between {$a} and {$b}.";
            })(),
            'in'       => in_array($s, explode(',', (string) $arg), true) ? null : "{$label} is invalid.",
            'same'     => $s === (string) ($this->data[$arg] ?? '') ? null : "{$label} does not match.",
            'password' => (mb_strlen($s) >= 8 && preg_match('/[A-Za-z]/', $s) && preg_match('/\d/', $s)) ? null : "Password must be at least 8 characters and include a letter and a number.",
            'date'     => (\DateTime::createFromFormat('Y-m-d', $s) && \DateTime::createFromFormat('Y-m-d', $s)->format('Y-m-d') === $s) ? null : "{$label} must be a valid date.",
            'slug'     => preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $s) ? null : "{$label} may contain lowercase letters, numbers and hyphens only.",
            default    => throw new \LogicException("Unknown validation rule {$rule}"),
        };
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public static function normalizePhone(string $phone): string
    {
        return (string) preg_replace('/^(\+91|91|0)/', '', preg_replace('/[\s\-]/', '', trim($phone)));
    }
}
