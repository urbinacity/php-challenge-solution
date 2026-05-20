<?php

declare(strict_types=1);

namespace Challenge\Tests\Integration;

final class SegmentPreviewExtendedTest extends IntegrationTestCase
{
    public function testSegmentPreviewDoesNotLeakAcrossAccounts(): void
    {
        $response = $this->request('POST', '/api/accounts/2/segments/preview', json: [
            'rules' => [
                'visited_path' => '/pricing',
                'min_page_views' => 1,
                'identified_only' => false,
                'from' => '2026-05-01',
                'to' => '2026-05-15',
            ],
        ]);

        self::assertSame(200, $response->getStatusCode());

        $payload = $this->json($response);

        self::assertSame(1, $payload['count']);
        self::assertSame(['v_2001'], array_column($payload['visitors'], 'visitor_id'));
    }

    public function testSegmentPreviewExcludesVisitorsOutsideDateRange(): void
    {
        $response = $this->request('POST', '/api/accounts/1/segments/preview', json: [
            'rules' => [
                'visited_path' => '/pricing',
                'min_page_views' => 1,
                'identified_only' => false,
                'from' => '2026-05-01',
                'to' => '2026-05-15',
            ],
        ]);

        $visitorIds = array_column($this->json($response)['visitors'], 'visitor_id');

        self::assertNotContains('v_1004', $visitorIds);
    }

    public function testSegmentPreviewDefaultsLimitToTwentyFive(): void
    {
        $response = $this->request('POST', '/api/accounts/1/segments/preview', json: [
            'rules' => [
                'visited_path' => '/pricing',
                'min_page_views' => 1,
                'identified_only' => false,
                'from' => '2026-05-01',
                'to' => '2026-05-15',
            ],
        ]);

        self::assertSame(200, $response->getStatusCode());
        self::assertCount(3, $this->json($response)['visitors']);
    }

    public function testSegmentPreviewRejectsMissingRules(): void
    {
        $response = $this->request('POST', '/api/accounts/1/segments/preview', json: [
            'limit' => 10,
        ]);

        self::assertSame(422, $response->getStatusCode());
        self::assertArrayHasKey('rules', $this->json($response)['fields']);
    }
}
