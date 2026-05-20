<?php

declare(strict_types=1);

namespace Challenge;

use Challenge\Database\ConnectionFactory;
use Challenge\Http\JsonResponder;
use Challenge\Http\SegmentPreviewValidator;
use Challenge\Repositories\VisitorAnalyticsRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Factory\AppFactory as SlimAppFactory;

final class AppFactory
{
    public static function create(): App
    {
        $app = SlimAppFactory::create();
        $app->addBodyParsingMiddleware();

        $pdo = ConnectionFactory::createFromEnvironment();
        $repository = new VisitorAnalyticsRepository($pdo);
        $segmentPreviewValidator = new SegmentPreviewValidator();

        $app->get('/health', function (Request $request, Response $response) use ($pdo): Response {
            $pdo->query('SELECT 1')->fetchColumn();

            return JsonResponder::json($response, [
                'status' => 'ok',
                'database' => 'connected',
            ]);
        });

        $app->get('/api/accounts/{accountId}/visitors/active', function (Request $request, Response $response, array $args) use ($repository): Response {
            $accountId = (int) $args['accountId'];
            $query = $request->getQueryParams();

            $from = is_string($query['from'] ?? null) ? $query['from'] : '';
            $to = is_string($query['to'] ?? null) ? $query['to'] : '';

            $visitors = $repository->activeVisitors($accountId, $from, $to);

            return JsonResponder::json($response, [
                'data' => $visitors,
            ]);
        });

        $app->post('/api/accounts/{accountId}/segments/preview', function (Request $request, Response $response, array $args) use ($repository, $segmentPreviewValidator): Response {
            $accountId = (int) $args['accountId'];
            $body = $request->getParsedBody();
            $payload = is_array($body) ? $body : [];

            $validation = $segmentPreviewValidator->validate($payload);

            if (!$validation['valid']) {
                return JsonResponder::json($response, [
                    'error' => 'validation_failed',
                    'fields' => $validation['errors'],
                ], 422);
            }

            $preview = $repository->segmentPreview($accountId, $validation['rules'], $validation['limit']);

            return JsonResponder::json($response, [
                'count' => $preview['count'],
                'visitors' => $preview['visitors'],
            ]);
        });

        $app->addErrorMiddleware(true, true, true);

        return $app;
    }
}

