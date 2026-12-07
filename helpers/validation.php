<?php
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_phone($phone) {
    return preg_match('/^[0-9+\-\s()]{7,20}$/', $phone);
}

function validate_date($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function validate_password_strength($password) {
    $errors = [];
    if (strlen($password) < PASSWORD_MIN_LENGTH) $errors[] = "Minimum " . PASSWORD_MIN_LENGTH . " characters";
    if (!preg_match('/[A-Z]/', $password)) $errors[] = "One uppercase letter";
    if (!preg_match('/[a-z]/', $password)) $errors[] = "One lowercase letter";
    if (!preg_match('/[0-9]/', $password)) $errors[] = "One number";
    return $errors;
}

function validation_errors($data, $rules) {
    $errors = [];
    foreach ($rules as $field => $fieldRules) {
        $value = $data[$field] ?? '';
        foreach ($fieldRules as $rule) {
            [$ruleName, $param] = array_pad(explode(':', $rule, 2), 2, null);
            switch ($ruleName) {
                case 'required':
                    if (empty($value) && $value !== '0') $errors[$field][] = "$field is required";
                    break;
                case 'email':
                    if ($value && !validate_email($value)) $errors[$field][] = "Invalid email";
                    break;
                case 'min':
                    if (strlen($value) < $param) $errors[$field][] = "Minimum $param characters";
                    break;
                case 'max':
                    if (strlen($value) > $param) $errors[$field][] = "Maximum $param characters";
                    break;
                case 'numeric':
                    if ($value && !is_numeric($value)) $errors[$field][] = "Must be numeric";
                    break;
                case 'date':
                    if ($value && !validate_date($value)) $errors[$field][] = "Invalid date";
                    break;
                case 'in':
                    $allowed = explode(',', $param);
                    if ($value && !in_array($value, $allowed)) $errors[$field][] = "Invalid value";
                    break;
            }
        }
    }
    return $errors;
}