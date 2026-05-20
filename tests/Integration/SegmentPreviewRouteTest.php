<?php

declare(strict_types=1);

namespace Challenge\Tests\Integration;

use Challenge\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class SegmentPreviewRouteTest extends IntegrationTestCase
{
    public function testSegmentPreviewTreatsNonArrayBodyAsEmpty(): void
    {
        $app = AppFactory::create();
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/accounts/1/segments/preview');

        $response = $app->handle($request);

        self::assertSame(422, $response->getStatusCode());

        $payload = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('validation_failed', $payload['error']);
        self::assertArrayHasKey('rules', $payload['fields']);
    }

    public function testSegmentPreviewUsesDefaultLimitWhenOmitted(): void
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

    public function testSegmentPreviewReturnsNoMatchesForUnknownAccount(): void
    {
        $response = $this->request('POST', '/api/accounts/999/segments/preview', json: [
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

        self::assertSame(0, $payload['count']);
        self::assertSame([], $payload['visitors']);
    }

    public function testSegmentPreviewOnThirdTenant(): void
    {
        $response = $this->request('POST', '/api/accounts/3/segments/preview', json: [
            'rules' => [
                'visited_path' => '/pricing',
                'min_page_views' => 1,
                'identified_only' => true,
                'from' => '2026-01-01',
                'to' => '2026-01-31',
            ],
            'limit' => 10,
        ]);

        self::assertSame(200, $response->getStatusCode());

        $payload = $this->json($response);

        self::assertSame(1, $payload['count']);
        self::assertSame(['v_3002'], array_column($payload['visitors'], 'visitor_id'));
    }
}
