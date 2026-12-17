<?php

declare(strict_types=1);

if (!function_exists('e')) {
    function e(string|int|float|bool|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('parseVndAmount')) {
    /**
     * Chuyen gia tri tien nhap vao thanh so nguyen VND.
     * Chap nhan ca so thu an, dau . ngan cach hang nghin va .00/cu,00 cu.
     */
    function parseVndAmount(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }
        if (is_float($value) && !is_finite($value)) {
            return null;
        }

        $raw = trim(str_replace(["\u{00A0}", ' ', '₫'], '', (string) $value));
        if ($raw === '') {
            return null;
        }

        if (preg_match('/\A\d+\z/', $raw) === 1) {
            $digits = $raw;
        } elseif (preg_match('/\A\d{1,3}(?:\.\d{3})+\z/', $raw) === 1) {
            $digits = str_replace('.', '', $raw);
        } elseif (preg_match('/\A\d+,\d{1,2}\z/', $raw) === 1) {
            [$whole, $fraction] = explode(',', $raw, 2);
            if (trim($fraction, '0') !== '') {
                return null;
            }
            $digits = $whole;
        } elseif (preg_match('/\A\d+\.\d{1,2}\z/', $raw) === 1) {
            [$whole, $fraction] = explode('.', $raw, 2);
            if (trim($fraction, '0') !== '') {
                return null;
            }
            $digits = $whole;
        } else {
            return null;
        }

        $digits = ltrim($digits, '0');
        if ($digits === '') {
            return 0;
        }
        if (strlen($digits) > 12) {
            return null;
        }

        return (int) $digits;
    }
}

if (!function_exists('formatCurrencyVND')) {
    function formatCurrencyVND(mixed $amount): string
    {
        $integer = parseVndAmount($amount);
        if ($integer === null) {
            throw new InvalidArgumentException('Số tiền VND không hợp lệ.');
        }

        $digits = (string) $integer;
        $parts = [];
        while (strlen($digits) > 3) {
            $parts[] = substr($digits, -3);
            $digits = substr($digits, 0, -3);
        }
        $parts[] = $digits;

        return implode('.', array_reverse($parts)) . ' ₫';
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $baseUrl = defined('APP_URL') ? APP_URL : '';

        return $baseUrl . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset_url')) {
    function asset_url(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $path = trim($path);
        if (preg_match('#^(?:https?:)?//#i', $path) === 1) {
            return $path;
        }

        return url($path);
    }
}

if (!function_exists('service_image_url')) {
    function service_image_url(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $path = trim($path);
        if (preg_match('#^(?:https?:)?//#i', $path) === 1) {
            return $path;
        }

        $relative = ltrim($path, '/');
        if (str_contains($relative, '..') || !str_starts_with($relative, 'assets/images/')) {
            return null;
        }

        $publicRoot = dirname(__DIR__, 2) . '/public/';
        if (!is_file($publicRoot . $relative)) {
            return null;
        }

        return url($relative);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('An active session is required for CSRF tokens.');
        }

        if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('csrf_token_is_valid')) {
    function csrf_token_is_valid(mixed $submittedToken): bool
    {
        return is_string($submittedToken)
            && isset($_SESSION['_csrf_token'])
            && is_string($_SESSION['_csrf_token'])
            && hash_equals($_SESSION['_csrf_token'], $submittedToken);
    }
}

if (!function_exists('flash')) {
    function flash(string $key, ?string $message = null): ?string
    {
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;

            return null;
        }

        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);

        if ($key === 'success' && is_string($value) && $value !== '') {
            $_SESSION['_clear_form_draft'] = true;
        }

        return is_string($value) ? $value : null;
    }
}

/**
 * Lưu errors và old input vào session để dùng sau redirect (PRG pattern).
 *
 * @param array<string, string> $errors
 * @param array<string, mixed>  $old
 */
if (!function_exists('flash_input')) {
    function flash_input(array $errors, array $old = []): void
    {
        $_SESSION['_flash_errors'] = $errors;
        $_SESSION['_flash_old']    = $old;
    }
}

/**
 * Lấy errors đã lưu từ session rồi xóa đi.
 *
 * @return array<string, string>
 */
if (!function_exists('errors')) {
    function errors(): array
    {
        $value = $_SESSION['_flash_errors'] ?? [];
        unset($_SESSION['_flash_errors']);

        return is_array($value) ? $value : [];
    }
}

/**
 * Lấy old input đã lưu từ session rồi xóa đi, hoặc trả về giá trị mặc định.
 *
 * @param array<string, mixed> $defaults
 * @return array<string, mixed>
 */
if (!function_exists('old')) {
    function old(array $defaults = []): array
    {
        $value = $_SESSION['_flash_old'] ?? null;
        unset($_SESSION['_flash_old']);

        return is_array($value) ? $value : $defaults;
    }
}
