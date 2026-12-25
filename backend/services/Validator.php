<?php

declare(strict_types=1);

/**
 * Reusable server-side validation used by the services.
 * Every method throws InvalidArgumentException, which the routes return as 400.
 *
 * The frontend checks the same rules (required, maxlength, min, max),
 * but the backend must check them again, because a request can be sent without the form.
 */
final class Validator
{
    /**
     * Required text: trimmed, not empty and not longer than $maxLength.
     */
    public static function text(mixed $value, string $field, int $maxLength): string
    {
        $value = trim((string)($value ?? ''));

        if ($value === '') {
            throw new InvalidArgumentException("$field is required.");
        }

        return self::checkLength($value, $field, $maxLength);
    }

    /**
     * Optional text: returns null when empty.
     */
    public static function optionalText(mixed $value, string $field, int $maxLength): ?string
    {
        $value = trim((string)($value ?? ''));

        return $value === '' ? null : self::checkLength($value, $field, $maxLength);
    }

    public static function email(mixed $value): string
    {
        $email = self::text($value, 'Email', 190);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address.');
        }

        return $email;
    }

    /**
     * Passwords are hashed with bcrypt, which uses only the first 72 bytes.
     */
    public static function password(mixed $value): string
    {
        $password = (string)($value ?? '');

        if (strlen($password) < 8 || strlen($password) > 72) {
            throw new InvalidArgumentException('Password must be between 8 and 72 characters long.');
        }

        return $password;
    }

    /**
     * Whole number between $min and $max, e.g. a rating from 1 to 5.
     */
    public static function integerInRange(mixed $value, string $field, int $min, int $max): int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);

        if ($number === false || $number < $min || $number > $max) {
            throw new InvalidArgumentException("$field must be a whole number between $min and $max.");
        }

        return $number;
    }

    /**
     * Valid date and time, returned in the MySQL format.
     * With $futureOnly, the date must not be in the past.
     */
    public static function dateTime(mixed $value, string $field, bool $futureOnly = false): string
    {
        $timestamp = strtotime((string)($value ?? ''));

        if ($timestamp === false) {
            throw new InvalidArgumentException("Invalid $field.");
        }

        if ($futureOnly && $timestamp < time()) {
            throw new InvalidArgumentException(ucfirst($field) . ' must be in the future.');
        }

        return date('Y-m-d H:i:s', $timestamp);
    }

    private static function checkLength(string $value, string $field, int $maxLength): string
    {
        if (mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException("$field must not be longer than $maxLength characters.");
        }

        return $value;
    }
}
