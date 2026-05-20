<?php

declare(strict_types=1);

namespace Challenge\Http;

final class SegmentPreviewValidator
{
    private const DATE_PATTERN = '/^\d{4}-\d{2}-\d{2}$/';

    /**
     * @param array<string, mixed> $body
     * @return array{valid: bool, errors: array<string, string>, rules: array<string, mixed>, limit: int}
     */
    public function validate(array $body): array
    {
        $errors = [];
        $rules = is_array($body['rules'] ?? null) ? $body['rules'] : null;

        if ($rules === null) {
            $errors['rules'] = 'Rules are required.';
        }

        $visitedPath = null;
        if ($rules !== null) {
            $visitedPath = $rules['visited_path'] ?? null;
            if (!is_string($visitedPath) || $visitedPath === '') {
                $errors['rules.visited_path'] = 'visited_path must be a non-empty string.';
            }

            $minPageViews = $rules['min_page_views'] ?? null;
            if (!is_int($minPageViews) || $minPageViews < 1) {
                $errors['rules.min_page_views'] = 'min_page_views must be an integer greater than or equal to 1.';
            }

            $identifiedOnly = $rules['identified_only'] ?? null;
            if (!is_bool($identifiedOnly)) {
                $errors['rules.identified_only'] = 'identified_only must be a boolean.';
            }

            $from = $rules['from'] ?? null;
            $to = $rules['to'] ?? null;

            if (!is_string($from) || !preg_match(self::DATE_PATTERN, $from)) {
                $errors['rules.from'] = 'from must be a valid date in YYYY-MM-DD format.';
            }

            if (!is_string($to) || !preg_match(self::DATE_PATTERN, $to)) {
                $errors['rules.to'] = 'to must be a valid date in YYYY-MM-DD format.';
            }

            if (
                is_string($from) && preg_match(self::DATE_PATTERN, $from)
                && is_string($to) && preg_match(self::DATE_PATTERN, $to)
                && $from > $to
            ) {
                $errors['rules.from'] = 'from must be earlier than or equal to to.';
            }
        }

        $limit = array_key_exists('limit', $body) ? $body['limit'] : 25;
        if ($limit === null) {
            $limit = 25;
        }

        if (!is_int($limit) || $limit < 1 || $limit > 100) {
            $errors['limit'] = 'limit must be an integer between 1 and 100.';
        }

        if ($errors !== []) {
            return [
                'valid' => false,
                'errors' => $errors,
                'rules' => [],
                'limit' => 25,
            ];
        }

        return [
            'valid' => true,
            'errors' => [],
            'rules' => [
                'visited_path' => $visitedPath,
                'min_page_views' => $minPageViews,
                'identified_only' => $identifiedOnly,
                'from' => $from,
                'to' => $to,
            ],
            'limit' => $limit,
        ];
    }
}
