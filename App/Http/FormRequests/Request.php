<?php

namespace App\Http\FormRequests;

use ValidateException;
use Lib\Validator;

class Request extends Validator
{
    protected $rules = [];
    protected $messages = [];
    protected $errors = [];
    protected $validatedData = [];

    public function __construct()
    {
        $this->mergeInput();
    }

    public function input(string $key, $default = null)
    {
        return $_REQUEST[$key] ?? $default;
    }

    public function all(): array
    {
        return $_REQUEST;
    }

    public function rules(): array
    {
        return $this->rules;
    }

    public function messages(): array
    {
        return $this->messages;
    }

    public function validate(): array
    {
        $data = $this->all();
        foreach ($this->rules() as $field => $rules) {
            $value = $data[$field] ?? null;
            foreach (explode('|', $rules) as $rule) {
                if (!$this->passesRule($field, $rule, $value)) {
                    $this->errors[$field][] = $this->messages[$field][$rule] ?? "El campo $field es inválido.";
                }
            }
        }
        if (!empty($this->errors)) {
            throw new ValidateException($this->errors);
        }
        return $this->validatedData = $data;
    }

    protected function passesRule(string $field, string $rule, $value): bool
    {
        return match ($rule) {
            'required' => !empty($value),
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL),
            'string' => is_string($value),
            'max:255' => strlen($value) <= 255,
            default => true
        };
    }

    protected function mergeInput()
    {
        $_REQUEST = array_merge($_GET, $_POST);
    }

    public function validated(): array
    {
        return $this->validatedData;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }
}

?>