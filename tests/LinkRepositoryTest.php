<?php

declare(strict_types=1);

namespace Zipline\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Zipline\Database;
use Zipline\LinkRepository;

final class LinkRepositoryTest extends TestCase
{
    private LinkRepository $repo;

    protected function setUp(): void
    {
        // A fresh in-memory database for every test — fast and isolated.
        $this->repo = new LinkRepository(new Database(':memory:'));
    }

    #[Test]
    public function it_creates_a_link_with_an_auto_generated_code(): void
    {
        $link = $this->repo->create('https://example.com/path');

        self::assertNotEmpty($link['code']);
        self::assertSame('https://example.com/path', $link['target']);
    }

    #[Test]
    public function it_honours_a_custom_code(): void
    {
        $link = $this->repo->create('https://example.com', 'docs');

        self::assertSame('docs', $link['code']);
        self::assertSame('https://example.com', $this->repo->resolve('docs'));
    }

    #[Test]
    public function resolving_increments_the_click_counter(): void
    {
        $this->repo->create('https://example.com', 'promo');

        $this->repo->resolve('promo');
        $this->repo->resolve('promo');

        $row = $this->repo->all()[0];
        self::assertSame('promo', $row['code']);
        self::assertSame(2, $row['clicks']);
    }

    #[Test]
    public function resolving_an_unknown_code_returns_null(): void
    {
        self::assertNull($this->repo->resolve('missing'));
    }

    #[Test]
    public function it_rejects_a_non_http_url(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->repo->create('ftp://example.com/file');
    }

    #[Test]
    public function it_rejects_a_duplicate_custom_code(): void
    {
        $this->repo->create('https://a.example.com', 'dup');

        $this->expectException(\RuntimeException::class);
        $this->repo->create('https://b.example.com', 'dup');
    }

    #[Test]
    public function it_rejects_an_invalid_custom_code(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->repo->create('https://example.com', 'bad code!');
    }
}
