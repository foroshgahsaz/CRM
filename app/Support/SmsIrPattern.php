<?php

namespace App\Support;

use App\Models\MessageTemplate;

class SmsIrPattern
{
    /**
     * @param  array<string, scalar|null>  $variables
     * @return list<array{name: string, value: string}>
     */
    public static function parameters(MessageTemplate $template, array $variables): array
    {
        $map = self::parameterMap($template);
        $parameters = [];

        foreach ($map as $variable => $providerName) {
            if (! array_key_exists($variable, $variables)) {
                throw new \InvalidArgumentException('متغیر '.$variable.' برای الگوی پیامک موجود نیست.');
            }

            $parameters[] = [
                'name' => $providerName,
                'value' => (string) $variables[$variable],
            ];
        }

        if ($parameters === []) {
            throw new \InvalidArgumentException('نگاشت پارامتر الگوی پیامک خالی است.');
        }

        return $parameters;
    }

    public static function templateId(MessageTemplate $template): ?int
    {
        $id = $template->sms_ir_template_id;

        if ($id !== null && $id > 0) {
            return $id;
        }

        if ($template->event_key === 'otp') {
            $fromEnv = (int) config('sms.smsir.otp_template_id');

            return $fromEnv > 0 ? $fromEnv : null;
        }

        return null;
    }

    /**
     * @return array<string, string> variable => sms.ir parameter name
     */
    public static function parameterMap(MessageTemplate $template): array
    {
        $stored = $template->sms_ir_parameter_map;

        if (is_array($stored) && $stored !== []) {
            $clean = self::sanitizeStoredMap($stored, $template->allowed_variables ?? []);

            if ($clean !== []) {
                return $clean;
            }
        }

        return self::defaultMap($template->event_key, $template->allowed_variables ?? []);
    }

    /**
     * @param  array<string|int, mixed>  $stored
     * @param  list<string>  $allowedVariables
     * @return array<string, string>
     */
    public static function sanitizeStoredMap(array $stored, array $allowedVariables = []): array
    {
        $clean = [];

        foreach ($stored as $variable => $name) {
            if (! is_string($variable) || ! is_string($name) || trim($name) === '') {
                continue;
            }

            $variable = self::normalizeName($variable);
            $name = self::normalizeName($name);

            if ($variable === '' || $name === '') {
                continue;
            }

            if ($allowedVariables !== [] && ! in_array($variable, $allowedVariables, true) && in_array($name, $allowedVariables, true)) {
                [$variable, $name] = [$name, $variable];
            }

            $clean[$variable] = $name;
        }

        return $clean;
    }

    public static function normalizeName(string $value): string
    {
        $value = trim($value);

        if (preg_match('/^\{([a-z0-9_]+)\}$/i', $value, $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('/^#([a-z0-9_]+)#$/i', $value, $matches) === 1) {
            return $matches[1];
        }

        return $value;
    }

    /**
     * @param  list<string>  $allowedVariables
     * @return array<string, string>
     */
    public static function defaultMap(string $eventKey, array $allowedVariables): array
    {
        $defaults = match ($eventKey) {
            'otp' => ['otp_code' => 'CODE'],
            'request_submitted' => ['tracking_code' => 'CODE'],
            'customer_info_requested' => ['company_name' => 'COMPANY', 'tracking_code' => 'CODE'],
            'request_closed' => ['company_name' => 'COMPANY', 'tracking_code' => 'CODE', 'public_status' => 'STATUS'],
            default => [],
        };

        if ($defaults === []) {
            $map = [];

            foreach ($allowedVariables as $variable) {
                $map[$variable] = strtoupper($variable);
            }

            return $map;
        }

        $map = [];

        foreach ($allowedVariables as $variable) {
            if (array_key_exists($variable, $defaults)) {
                $map[$variable] = $defaults[$variable];
            }
        }

        return $map !== [] ? $map : $defaults;
    }
}
