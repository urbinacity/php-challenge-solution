<?php

declare(strict_types=1);

namespace Challenge\Tests\Integration;

final class ActiveVisitorsExtendedTest extends IntegrationTestCase
{
    public function testActiveVisitorsDoNotLeakAcrossAccounts(): void
    {
        $response = $this->request('GET', '/api/accounts/2/visitors/active', [
            'from' => '2026-05-01',
            'to' => '2026-05-15',
        ]);

        self::assertSame(200, $response->getStatusCode());

        $visitorIds = array_column($this->json($response)['data'], 'visitor_id');

        self::assertSame(['v_2001'], $visitorIds);
        self::assertNotContains('v_1001', $visitorIds);
        self::assertNotContains('v_3001', $visitorIds);
    }

    public function testActiveVisitorsEngagementScoreReflectsIdentification(): void
    {
        $response = $this->request('GET', '/api/accounts/1/visitors/active', [
            'from' => '2026-05-01',
            'to' => '2026-05-15',
        ]);

        $byId = [];
        foreach ($this->json($response)['data'] as $visitor) {
            $byId[$visitor['visitor_id']] = $visitor;
        }

        self::assertSame(14, (int) $byId['v_1001']['engagement_score']);
        self::assertSame(13, (int) $byId['v_1002']['engagement_score']);
        self::assertSame(2, (int) $byId['v_1003']['engagement_score']);
    }

    public function testActiveVisitorsReturnOneRowPerVisitor(): void
    {
        $response = $this->request('GET', '/api/accounts/1/visitors/active', [
            'from' => '2026-05-01',
            'to' => '2026-05-15',
        ]);

        $visitorIds = array_column($this->json($response)['data'], 'visitor_id');

        self::assertCount(count($visitorIds), array_unique($visitorIds));
    }
}
