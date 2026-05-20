<?php

declare(strict_types=1);

namespace Challenge\Tests\Integration;

final class HealthTest extends IntegrationTestCase
{
    public function testHealthReturnsOkAndDatabaseConnected(): void
    {
        $response = $this->request('GET', '/health');

        self::assertSame(200, $response->getStatusCode());

        $payload = $this->json($response);

        self::assertSame('ok', $payload['status']);
        self::assertSame('connected', $payload['database']);
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
    }
}
