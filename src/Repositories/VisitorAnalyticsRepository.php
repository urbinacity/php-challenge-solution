<?php

declare(strict_types=1);

namespace Challenge\Repositories;

use PDO;

final class VisitorAnalyticsRepository
{
    private const SQL_ACTIVITY_CTE = <<<'SQL'
        activity AS (
            SELECT
                visitor_id,
                COUNT(*) AS page_view_count,
                MAX(occurred_at) AS last_seen_at
            FROM page_views
            WHERE occurred_at BETWEEN :from_date AND :to_date
            GROUP BY visitor_id
        )
        SQL;

    private const SQL_LATEST_IDENTITY_CTE = <<<'SQL'
        latest_identity AS (
            SELECT visitor_id, email, company
            FROM (
                SELECT
                    visitor_id,
                    email,
                    company,
                    ROW_NUMBER() OVER (
                        PARTITION BY visitor_id
                        ORDER BY occurred_at DESC, id DESC
                    ) AS rn
                FROM identity_events
            ) ranked
            WHERE rn = 1
        )
        SQL;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activeVisitors(int $accountId, string $from, string $to): array
    {
        $statement = $this->pdo->prepare(
            $this->sqlWithClause() . <<<'SQL'

            SELECT
                v.external_id AS visitor_id,
                identity.email AS email,
                identity.company AS company,
                activity.page_view_count AS page_view_count,
                activity.last_seen_at AS last_seen_at,
                activity.page_view_count + IF(identity.email IS NULL, 0, 10) AS engagement_score
            FROM visitors v
            INNER JOIN activity ON activity.visitor_id = v.id
            LEFT JOIN latest_identity AS identity ON identity.visitor_id = v.id
            WHERE v.account_id = :account_id
            ORDER BY activity.last_seen_at DESC, engagement_score DESC
            SQL
        );

        $statement->execute($this->dateParams($accountId, $from, $to));

        return $statement->fetchAll();
    }

    /**
     * @param array{
     *     visited_path: string,
     *     min_page_views: int,
     *     identified_only: bool,
     *     from: string,
     *     to: string
     * } $rules
     * @return array{count: int, visitors: list<array<string, mixed>>}
     */
    public function segmentPreview(int $accountId, array $rules, int $limit): array
    {
        $params = $this->segmentParams($accountId, $rules);
        $filters = $this->sqlSegmentFilters();

        $countStatement = $this->pdo->prepare(
            $this->sqlWithClause() . <<<SQL

            SELECT COUNT(*) AS total
            FROM visitors v
            INNER JOIN activity ON activity.visitor_id = v.id
            LEFT JOIN latest_identity AS identity ON identity.visitor_id = v.id
            WHERE {$filters}
            SQL
        );
        $countStatement->execute($params);
        $count = (int) $countStatement->fetchColumn();

        $visitorsStatement = $this->pdo->prepare(
            $this->sqlWithClause() . <<<SQL

            SELECT
                v.external_id AS visitor_id,
                identity.email AS email,
                identity.company AS company,
                activity.page_view_count AS page_view_count,
                activity.last_seen_at AS last_seen_at
            FROM visitors v
            INNER JOIN activity ON activity.visitor_id = v.id
            LEFT JOIN latest_identity AS identity ON identity.visitor_id = v.id
            WHERE {$filters}
            ORDER BY activity.last_seen_at DESC, activity.page_view_count DESC, v.external_id ASC
            LIMIT :limit
            SQL
        );

        foreach ($params as $key => $value) {
            $visitorsStatement->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $visitorsStatement->bindValue('limit', $limit, PDO::PARAM_INT);
        $visitorsStatement->execute();

        return [
            'count' => $count,
            'visitors' => $visitorsStatement->fetchAll(),
        ];
    }

    private function sqlWithClause(): string
    {
        return 'WITH '
            . self::SQL_ACTIVITY_CTE
            . ','
            . self::SQL_LATEST_IDENTITY_CTE;
    }

    private function sqlSegmentFilters(): string
    {
        return <<<'SQL'
            v.account_id = :account_id
            AND activity.page_view_count >= :min_page_views
            AND (:identified_only = 0 OR identity.email IS NOT NULL)
            AND EXISTS (
                SELECT 1
                FROM page_views pv_path
                WHERE pv_path.visitor_id = v.id
                  AND pv_path.path = :visited_path
                  AND pv_path.occurred_at BETWEEN :path_from_date AND :path_to_date
            )
            SQL;
    }

    /**
     * @return array<string, int|string>
     */
    private function dateParams(int $accountId, string $from, string $to): array
    {
        return [
            'account_id' => $accountId,
            'from_date' => $from . ' 00:00:00',
            'to_date' => $to . ' 23:59:59',
        ];
    }

    /**
     * @param array{
     *     visited_path: string,
     *     min_page_views: int,
     *     identified_only: bool,
     *     from: string,
     *     to: string
     * } $rules
     * @return array<string, int|string>
     */
    private function segmentParams(int $accountId, array $rules): array
    {
        $dates = $this->dateParams($accountId, $rules['from'], $rules['to']);

        return [
            ...$dates,
            'path_from_date' => $dates['from_date'],
            'path_to_date' => $dates['to_date'],
            'visited_path' => $rules['visited_path'],
            'min_page_views' => $rules['min_page_views'],
            'identified_only' => $rules['identified_only'] ? 1 : 0,
        ];
    }
}
