<?php

namespace App;

class Validator
{
    private $errors = [];
    private $data = [];

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function validate($rules)
    {
        foreach ($rules as $field => $fieldRules) {
            $value = $this->data[$field] ?? null;
            $rulesList = explode('|', $fieldRules);

            foreach ($rulesList as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }

        return count($this->errors) === 0;
    }

    private function applyRule($field, $value, $rule)
    {
        $parts = explode(':', $rule);
        $ruleName = $parts[0];
        $parameter = $parts[1] ?? null;

        switch ($ruleName) {
            case 'required':
                if (empty($value)) {
                    $this->errors[$field][] = "$field is required";
                }
                break;
            case 'email':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = "$field must be a valid email";
                }
                break;
            case 'min':
                if (!empty($value) && strlen($value) < $parameter) {
                    $this->errors[$field][] = "$field must be at least $parameter characters";
                }
                break;
            case 'max':
                if (!empty($value) && strlen($value) > $parameter) {
                    $this->errors[$field][] = "$field must not exceed $parameter characters";
                }
                break;
            case 'confirmed':
                if ($value !== ($this->data[$field . '_confirmation'] ?? null)) {
                    $this->errors[$field][] = "$field confirmation does not match";
                }
                break;
            case 'unique':
                // Check against database
                if (!empty($value)) {
                    try {
                        $stmt = Database::prepare("SELECT COUNT(*) as count FROM `user` WHERE `$field` = ?");
                        $stmt->execute([$value]);
                        $result = $stmt->fetch();
                        if ($result && $result['count'] > 0) {
                            $this->errors[$field][] = "$field already exists";
                        }
                    } catch (\Exception $e) {
                        error_log("Validator unique rule error for $field: " . $e->getMessage());
                        $this->errors[$field][] = "$field validation error";
                    }
                }
                break;
        }
    }

    public function errors()
    {
        return $this->errors;
    }

    public function fails()
    {
        return count($this->errors) > 0;
    }
}
