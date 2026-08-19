<?php

namespace Core\Validation;

use Core\Database\Connection;

class Validator
{
    protected array $errors = [];

    public function __construct(
        protected array $data,
        protected array $rules,
        protected array $messages = [],
        protected array $attrbutes = [],
    ) {
    }

    public static function make(
        array $data,
        array $rules,
        array $messages = [],
        array $attrbutes = [],
    ): static {
        return new static($data, $rules, $messages, $attrbutes);
    }

    public function fails(): bool
    {
        $this->validate();
        return !empty($this->errors);
    }

    public function passes(): bool
    {
        return !$this->fails();
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validate(): array
    {
        $this->errors = [];

        foreach ($this->rules as $field => $ruleString) {
            $rules = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $value = $this->data[$field] ?? null;

            foreach ($rules as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }

        return $this->errors;
    }

    protected function applyRule(string $field, mixed $value, string $rule): void
    {
        $params = [];
        if (str_contains($rule, ':')) {
            [$rule, $paramStr] = explode(':', $rule, 2);
            $params = explode(',', $paramStr);
        }

        $method = 'validate' . str_replace('_', '', ucwords($rule, '_'));

        if (method_exists($this, $method)) {
            $this->$method($field, $value, $params);
        }
    }

    // ==================== RULES ====================

    protected function validateRequired(string $field, mixed $value, array $params): void
    {
        if (is_null($value) || $value === '' || (is_array($value) && empty($value))) {
            $this->addError($field, 'required', "Trường :attribute là bắt buộc.", $params);
        }
    }

    protected function validateEmail(string $field, mixed $value, array $params): void
    {
        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, 'email', "Trường :attribute phải là email hợp lệ.", $params);
        }
    }

    protected function validateMin(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $min = (int) ($params[0] ?? 0);

        if ($this->hasRule($field, 'numeric')) {
            if (!is_numeric($value) || $value < $min) {
                $this->addError($field, 'min', "Trường :attribute phải lớn hơn hoặc bằng :min.", $params);
            }
            return;
        }

        if (is_string($value) && mb_strlen($value) < $min) {
            $this->addError($field, 'min', "Trường :attribute phải có ít nhất :min ký tự.", $params);
        }
    }

    protected function validateMax(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $max = (int) ($params[0] ?? 0);

        if ($this->hasRule($field, 'numeric')) {
            if (!is_numeric($value) || $value > $max) {
                $this->addError($field, 'max', "Trường :attribute phải nhỏ hơn hoặc bằng :max.", $params);
            }
            return;
        }

        if (is_string($value) && mb_strlen($value) > $max) {
            $this->addError($field, 'max', "Trường :attribute không được vượt quá :max ký tự.", $params);
        }
    }

    protected function validateNumeric(string $field, mixed $value, array $params): void
    {
        if ($value !== null && $value !== '' && !is_numeric($value)) {
            $this->addError($field, 'numeric', "Trường :attribute phải là số.", $params);
        }
    }

    protected function validateConfirmed(string $field, mixed $value, array $params): void
    {
        $confirmation = $this->data[$field . '_confirmation'] ?? null;

        if ($value !== $confirmation) {
            $this->addError($field, 'confirmed', "Xác nhận :attribute không khớp.", $params);
        }
    }

    protected function validateUnique(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $table = $params[0] ?? null;
        $column = $params[1] ?? $field;

        if (!$table) {
            return;
        }

        $pdo = Connection::getPdo();
        if (!$pdo) {
            return;
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?");
        $stmt->execute([$value]);
        $count = (int) $stmt->fetchColumn();

        if ($count > 0) {
            $this->addError($field, 'unique', "Giá trị :attribute đã tồn tại.", $params);
        }
    }

    protected function validateIn(string $field, mixed $value, array $params): void
    {
        if ($value !== null && $value !== '' && !in_array($value, $params, true)) {
            $this->addError($field, 'in', "Giá trị :attribute không hợp lệ.", $params);
        }
    }

    // ==================== HELPERS ====================

    protected function addError(
        string $field,
        string $rule,
        string $defaultMessage,
        array $params = [],
    ): void {
        // Ưu tiên custom message
        $customKey = "{$field}.{$rule}";
        $message = $this->messages[$customKey] ?? $this->messages[$field] ?? $defaultMessage;

        // Thay thế placeholder
        $message = $this->replacePlaceholders($message, $field, $rule, $params);

        $this->errors[$field][] = $message;
    }

    protected function replacePlaceholders(string $message, string $field, string $rule, array $params): string
    {
        // : attribute
        $attribute = $this->attrbutes[$field] ?? str_replace('_', ' ', $field);
        $message = str_replace(':attribute', $attribute, $message);

        // :value
        $value = $this->data[$field] ?? '';
        $message = str_replace(':value', is_array($value) ? json_encode($value) : (string) $value, $message);

        // Các param của rule (:min, :max, :param,...)
        // Ví dụ rule min:5 -> :min = 5
        if (!empty($params)) {
            // Đặt tên phổ biến
            $named = match ($rule) {
                'min' => ['min' => $params[0] ?? ''],
                'max' => ['max' => $params[0] ?? ''],
                'in' => ['values' => implode(', ', $params)],
                default => [],
            };

            foreach ($named as $key => $value) {
                $message = str_replace(':' . $key, (string) $value, $message);
            }

            // Hỗ trợ :param, :param0, :param1...
            $message = str_replace(':param', (string) ($params[0] ?? ''), $message);
            foreach ($params as $i => $param) {
                $message = str_replace(':param' . $i, (string) $param, $message);
            }
        }

        return $message;
    }

    /**
     * Kiểm tra field có chứa một rule cụ thể hay không
     */
    protected function hasRule(string $field, string|array $ruleName): bool
    {
        $ruleString = $this->rules[$field] ?? '';
        $rules = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
        $ruleName = is_array($ruleName) ? $ruleName : [(string) $ruleName];

        foreach ($rules as $rule) {
            $name = str_contains($rule, ':') ? explode(':', $rule, 2)[0] : $rule;
            if (in_array($name, $ruleName)) {
                return true;
            }
        }

        return false;
    }


    public function validated(): array
    {
        if ($this->fails()) {
            throw new ValidationException($this->errors, $this->data);
        }

        $validated = [];
        foreach (array_keys($this->rules) as $field) {
            $value = $this->data[$field] ?? null;

            if ($this->hasRule($field, 'numeric') && is_numeric($value)) {
                $value = str_contains((string) $value, '.') ? (float) $value : (int) $value;
            }

            $validated[$field] = $value;
        }
        return $validated;
    }

}
