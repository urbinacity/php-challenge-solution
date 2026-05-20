<?php

declare(strict_types=1);

namespace Challenge\Tests\Integration;

use Challenge\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class ActiveVisitorsRouteTest extends IntegrationTestCase
{
    public function testActiveVisitorsTreatsNonStringQueryParamsAsEmpty(): void
    {
        $app = AppFactory::create();
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/api/accounts/1/visitors/active')
            ->withQueryParams([
                'from' => 20260501,
                'to' => ['2026-05-15'],
            ]);

        $response = $app->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame([], $this->json($response)['data']);
    }

    public function testActiveVisitorsReturnsEmptyWhenNoActivityInRange(): void
    {
        $response = $this->request('GET', '/api/accounts/999/visitors/active', [
            'from' => '2026-05-01',
            'to' => '2026-05-15',
        ]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame([], $this->json($response)['data']);
    }
}
