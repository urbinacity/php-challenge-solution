<?php

declare(strict_types=1);

namespace Challenge\Tests\Unit;

use Challenge\Http\JsonResponder;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;

final class JsonResponderTest extends TestCase
{
    public function testJsonEncodesPayloadWithDefaultStatus(): void
    {
        $response = (new ResponseFactory())->createResponse();
        $result = JsonResponder::json($response, ['status' => 'ok']);

        self::assertSame(200, $result->getStatusCode());
        self::assertSame('application/json', $result->getHeaderLine('Content-Type'));
        self::assertSame('{"status":"ok"}', (string) $result->getBody());
    }

    public function testJsonEncodesPayloadWithCustomStatus(): void
    {
        $response = (new ResponseFactory())->createResponse();
        $result = JsonResponder::json($response, ['error' => 'validation_failed'], 422);

        self::assertSame(422, $result->getStatusCode());
        self::assertSame('{"error":"validation_failed"}', (string) $result->getBody());
    }
}
