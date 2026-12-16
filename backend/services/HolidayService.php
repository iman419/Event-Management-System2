<?php

declare(strict_types=1);

require_once __DIR__ . '/../middleware/LoggingMiddleware.php';

/**
 * Public holidays from the external API Nager.Date (https://date.nager.at).
 * The API is free and does not need an API key.
 */
class HolidayService
{
    private const DEFAULT_API_URL = 'https://date.nager.at/api/v3/PublicHolidays';
    private const TIMEOUT_SECONDS = 5;

    public function getHolidays(int $year, string $countryCode = 'BA'): array
    {
        if ($year < 2000 || $year > 2100) {
            throw new InvalidArgumentException('Invalid year.');
        }

        // The address can be changed in .env, for example to demonstrate a failure.
        $baseUrl = $_ENV['HOLIDAY_API_URL'] ?? self::DEFAULT_API_URL;
        $url = "$baseUrl/$year/$countryCode";

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => self::TIMEOUT_SECONDS,
                'header' => "Accept: application/json\r\n"
            ]
        ]);

        $start = microtime(true);

        // Returns false on timeout, connection error or HTTP status 4xx/5xx.
        // @ hides the PHP warning because the failure is handled below.
        $response = @file_get_contents($url, false, $context);
        $holidays = $response === false ? null : json_decode($response, true);

        $duration = (int)round((microtime(true) - $start) * 1000);

        if (!is_array($holidays)) {
            $reason = $response === false
                ? (error_get_last()['message'] ?? 'no response')
                : 'invalid JSON';

            LoggingMiddleware::error("External API failure: GET $url {$duration}ms ($reason)");

            throw new RuntimeException('Public holidays are currently unavailable. Please try again later.');
        }

        LoggingMiddleware::log("External API call: GET $url OK {$duration}ms");

        return $holidays;
    }
}
