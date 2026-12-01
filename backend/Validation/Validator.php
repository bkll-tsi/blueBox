<?php

declare(strict_types=1);

namespace App\Validation;

/**
 * Validador genérico por campo, com regras simples no formato "required|min:2|max:80".
 */
final class Validator
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     * @param array<string, string> $messages
     * @return array<string, string>
     */
    public static function validate(array $data, array $rules, array $messages = []): array
    {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $list = is_array($fieldRules) ? $fieldRules : explode('|', $fieldRules);

            foreach ($list as $rule) {
                $rule = trim((string) $rule);
                if ($rule === '') {
                    continue;
                }

                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $custom = $messages[$field . '.' . $name] ?? null;
                $failed = false;

                switch ($name) {
                    case 'required':
                        $failed = $value === null || (is_string($value) && trim($value) === '') || (is_array($value) && $value === []);
                        $custom ??= 'Este campo é obrigatório.';
                        break;

                    case 'min':
                        $minimum = (int) $param;
                        $failed = is_string($value) && mb_strlen($value) < $minimum;
                        $custom ??= 'Informe pelo menos ' . $minimum . ' caracteres.';
                        break;

                    case 'max':
                        $maximum = (int) $param;
                        $failed = is_string($value) && mb_strlen($value) > $maximum;
                        $custom ??= 'Informe no máximo ' . $maximum . ' caracteres.';
                        break;

                    case 'email':
                        $failed = !is_string($value) || filter_var($value, FILTER_VALIDATE_EMAIL) === false;
                        $custom ??= 'Informe um e-mail válido.';
                        break;

                    case 'regex':
                        $failed = !is_string($value) || preg_match((string) $param, $value) !== 1;
                        $custom ??= 'Formato inválido.';
                        break;

                    case 'in':
                        $allowed = explode(',', (string) $param);
                        $failed = !in_array((string) $value, $allowed, true);
                        $custom ??= 'Selecione uma opção válida.';
                        break;

                    case 'same':
                        $failed = (string) $value !== (string) ($data[(string) $param] ?? '');
                        $custom ??= 'Os valores não conferem.';
                        break;

                    case 'date':
                        $failed = !is_string($value) || strtotime($value) === false;
                        $custom ??= 'Informe uma data válida.';
                        break;

                    case 'int':
                        $failed = filter_var($value, FILTER_VALIDATE_INT) === false;
                        $custom ??= 'Informe um número inteiro válido.';
                        break;

                    case 'money':
                        $failed = !is_string($value) && !is_numeric($value);
                        $custom ??= 'Informe um valor válido.';
                        break;

                    case 'upload':
                        $failed = !is_array($value) || (int) ($value['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK;
                        $custom ??= 'Envie um arquivo válido.';
                        break;
                }

                if ($failed) {
                    $errors[$field] = (string) $custom;
                    break;
                }
            }
        }

        return $errors;
    }
}
