<?php

declare(strict_types=1);

namespace Zipline;

use PDO;

/**
 * Data-access layer for shortened links.
 */
final class LinkRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Create a short link. When $code is null a unique one is generated.
     *
     * @return array{code: string, target: string}
     */
    public function create(string $target, ?string $code = null): array
    {
        if (!self::isHttpUrl($target)) {
            throw new \InvalidArgumentException('Target must be a valid http(s) URL.');
        }

        if ($code !== null && !ShortCode::isValid($code)) {
            throw new \InvalidArgumentException('Custom code contains invalid characters.');
        }

        $pdo  = $this->db->pdo();
        $stmt = $pdo->prepare('INSERT INTO links (code, target) VALUES (:code, :target)');

        // Retry a few times on collision when auto-generating.
        $attempts = $code === null ? 5 : 1;
        for ($i = 0; $i < $attempts; $i++) {
            $candidate = $code ?? ShortCode::generate();
            try {
                $stmt->execute(['code' => $candidate, 'target' => $target]);

                return ['code' => $candidate, 'target' => $target];
            } catch (\PDOException $e) {
                if (!str_contains($e->getMessage(), 'UNIQUE')) {
                    throw $e;
                }
                if ($code !== null) {
                    throw new \RuntimeException("Code '{$code}' is already taken.", previous: $e);
                }
            }
        }

        throw new \RuntimeException('Could not generate a unique code, please retry.');
    }

    /**
     * Resolve a code to its target and atomically bump the click counter.
     */
    public function resolve(string $code): ?string
    {
        $pdo  = $this->db->pdo();
        $stmt = $pdo->prepare('SELECT target FROM links WHERE code = :code');
        $stmt->execute(['code' => $code]);
        $target = $stmt->fetchColumn();

        if ($target === false) {
            return null;
        }

        $pdo->prepare('UPDATE links SET clicks = clicks + 1 WHERE code = :code')
            ->execute(['code' => $code]);

        return (string) $target;
    }

    /**
     * @return list<array{code: string, target: string, clicks: int, created_at: string}>
     */
    public function all(int $limit = 100): array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT code, target, clicks, created_at FROM links ORDER BY id DESC LIMIT :limit'
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<array{code: string, target: string, clicks: int, created_at: string}> $rows */
        $rows = $stmt->fetchAll();

        return $rows;
    }

    private static function isHttpUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        return in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);
    }
}
