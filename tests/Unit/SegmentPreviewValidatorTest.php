<?php

declare(strict_types=1);

namespace Challenge\Tests\Unit;

use Challenge\Http\SegmentPreviewValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SegmentPreviewValidatorTest extends TestCase
{
    private SegmentPreviewValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new SegmentPreviewValidator();
    }

    public function testAcceptsValidPayload(): void
    {
        $result = $this->validator->validate([
            'rules' => [
                'visited_path' => '/pricing',
                'min_page_views' => 2,
                'identified_only' => true,
                'from' => '2026-05-01',
                'to' => '2026-05-15',
            ],
            'limit' => 50,
        ]);

        self::assertTrue($result['valid']);
        self::assertSame([], $result['errors']);
        self::assertSame('/pricing', $result['rules']['visited_path']);
        self::assertSame(2, $result['rules']['min_page_views']);
        self::assertTrue($result['rules']['identified_only']);
        self::assertSame('2026-05-01', $result['rules']['from']);
        self::assertSame('2026-05-15', $result['rules']['to']);
        self::assertSame(50, $result['limit']);
    }

    public function testDefaultsLimitWhenOmitted(): void
    {
        $result = $this->validator->validate([
            'rules' => [
                'visited_path' => '/demo',
                'min_page_views' => 1,
                'identified_only' => false,
                'from' => '2026-01-01',
                'to' => '2026-01-31',
            ],
        ]);

        self::assertTrue($result['valid']);
        self::assertSame(25, $result['limit']);
    }

    public function testDefaultsLimitWhenNull(): void
    {
        $result = $this->validator->validate([
            'rules' => [
                'visited_path' => '/demo',
                'min_page_views' => 1,
                'identified_only' => false,
                'from' => '2026-01-01',
                'to' => '2026-01-31',
            ],
            'limit' => null,
        ]);

        self::assertTrue($result['valid']);
        self::assertSame(25, $result['limit']);
    }

    public function testRejectsMissingRules(): void
    {
        $result = $this->validator->validate(['limit' => 10]);

        self::assertFalse($result['valid']);
        self::assertArrayHasKey('rules', $result['errors']);
        self::assertSame([], $result['rules']);
        self::assertSame(25, $result['limit']);
    }

    public function testRejectsNonArrayRules(): void
    {
        $result = $this->validator->validate(['rules' => 'invalid', 'limit' => 10]);

        self::assertFalse($result['valid']);
        self::assertArrayHasKey('rules', $result['errors']);
    }

    #[DataProvider('invalidVisitedPathProvider')]
    public function testRejectsInvalidVisitedPath(mixed $visitedPath): void
    {
        $result = $this->validator->validate($this->validBody(['visited_path' => $visitedPath]));

        self::assertFalse($result['valid']);
        self::assertArrayHasKey('rules.visited_path', $result['errors']);
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function invalidVisitedPathProvider(): array
    {
        return [
            'empty string' => [''],
            'integer' => [1],
            'null' => [null],
        ];
    }

    #[DataProvider('invalidMinPageViewsProvider')]
    public function testRejectsInvalidMinPageViews(mixed $minPageViews): void
    {
        $result = $this->validator->validate($this->validBody(['min_page_views' => $minPageViews]));

        self::assertFalse($result['valid']);
        self::assertArrayHasKey('rules.min_page_views', $result['errors']);
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function invalidMinPageViewsProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'string' => ['2'],
            'float' => [1.5],
        ];
    }

    public function testRejectsNonBooleanIdentifiedOnly(): void
    {
        $result = $this->validator->validate($this->validBody(['identified_only' => 'yes']));

        self::assertFalse($result['valid']);
        self::assertArrayHasKey('rules.identified_only', $result['errors']);
    }

    public function testRejectsInvalidFromDate(): void
    {
        $result = $this->validator->validate($this->validBody(['from' => '01-05-2026']));

        self::assertFalse($result['valid']);
        self::assertArrayHasKey('rules.from', $result['errors']);
    }

    public function testRejectsMissingFromDate(): void
    {
        $body = $this->validBody();
        unset($body['rules']['from']);

        $result = $this->validator->validate($body);

        self::assertFalse($result['valid']);
        self::assertArrayHasKey('rules.from', $result['errors']);
    }

    public function testRejectsInvalidToDate(): void
    {
        $result = $this->validator->validate($this->validBody(['to' => '2026/05/15']));

        self::assertFalse($result['valid']);
        self::assertArrayHasKey('rules.to', $result['errors']);
    }

    public function testRejectsMissingToDate(): void
    {
        $body = $this->validBody();
        unset($body['rules']['to']);

        $result = $this->validator->validate($body);

        self::assertFalse($result['valid']);
        self::assertArrayHasKey('rules.to', $result['errors']);
    }

    public function testRejectsMissingVisitedPathKey(): void
    {
        $body = $this->validBody();
        unset($body['rules']['visited_path']);

        $result = $this->validator->validate($body);

        self::assertFalse($result['valid']);
        self::assertArrayHasKey('rules.visited_path', $result['errors']);
    }

    public function testRejectsFromAfterTo(): void
    {
        $result = $this->validator->validate($this->validBody([
            'from' => '2026-05-15',
            'to' => '2026-05-01',
        ]));

        self::assertFalse($result['valid']);
        self::assertSame('from must be earlier than or equal to to.', $result['errors']['rules.from']);
    }

    #[DataProvider('invalidLimitProvider')]
    public function testRejectsInvalidLimit(mixed $limit): void
    {
        $result = $this->validator->validate([
            'rules' => [
                'visited_path' => '/pricing',
                'min_page_views' => 1,
                'identified_only' => false,
                'from' => '2026-05-01',
                'to' => '2026-05-15',
            ],
            'limit' => $limit,
        ]);

        self::assertFalse($result['valid']);
        self::assertArrayHasKey('limit', $result['errors']);
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function invalidLimitProvider(): array
    {
        return [
            'zero' => [0],
            'over max' => [101],
            'string' => ['25'],
        ];
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function validBody(array $overrides = []): array
    {
        return [
            'rules' => array_merge([
                'visited_path' => '/pricing',
                'min_page_views' => 1,
                'identified_only' => false,
                'from' => '2026-05-01',
                'to' => '2026-05-15',
            ], $overrides),
            'limit' => 25,
        ];
    }
}
