<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Features\Renderer;

use Doctrine\ORM\EntityManagerInterface;
use Kladero\VeraTag\Backend\BackendHttpClient;
use Kladero\VeraTag\Domain\Error\BackendFailure;
use Kladero\VeraTag\Domain\Error\PersistenceException;
use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Domain\Value\Snapshot;
use Kladero\VeraTag\Persistence\DatabaseRowDecoder;
use Kladero\VeraTag\Persistence\SnapshotRepository;
use Kladero\VeraTag\Settings\Connection;

/** Local copies of the render scripts, stored in Flow's persistent data directory and served from this origin. */
final readonly class RendererCache
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private BackendHttpClient $backend,
        private SnapshotRepository $snapshots,
        private Connection $connection
    ) {
    }

    public static function directory(): string
    {
        return \FLOW_PATH_DATA . 'Persistent/Kladero.VeraTag/render-scripts';
    }

    /**
     * The scripts the disclosed content needs.
     *
     * @return array<string,string> file name to required version
     */
    public function required(?Snapshot $snapshot): array
    {
        if ($snapshot === null) {
            return [];
        }
        $required = [];
        foreach ($snapshot->pages as $page) {
            foreach ($page->content as $item) {
                $configuration = $item->shouldBeDisclosed === true && $item->configurationRef !== null
                    ? ($snapshot->configurations[$item->configurationRef] ?? null) : null;
                foreach ($configuration->placementRefs ?? [] as $reference) {
                    $script = ($snapshot->placements[$reference] ?? null)?->renderScript;
                    if ($script === null) {
                        continue;
                    }
                    if (($required[$script->fileName] ?? $script->scriptReleaseVersion) !== $script->scriptReleaseVersion) {
                        throw new ProtocolViolation('Conflicting versions required for renderer ' . $script->fileName);
                    }
                    $required[$script->fileName] = $script->scriptReleaseVersion;
                }
            }
        }
        return $required;
    }

    /** @return array{ok: bool, message: string, statuses: list<array<string, bool|string|null>>} */
    public function status(): array
    {
        $statuses = [];
        $ok = true;
        $db = $this->entityManager->getConnection();
        foreach ($this->required($this->snapshots->load()) as $file => $version) {
            $row = $db->fetchAssociative('SELECT * FROM veratag_render_script_fetch_statuses WHERE file_name = ?', [$file]);
            $cached = $db->fetchOne('SELECT script_version FROM veratag_render_scripts WHERE file_name = ?', [$file]);
            $current = $this->hash($file, $version) !== null;
            $ok = $ok && $current;
            $statuses[] = [
                'fileName' => $file, 'requiredVersion' => $version,
                'cachedVersion' => is_string($cached) ? $cached : null,
                'lastFetchOk' => $current,
                'lastFetchErrorMessage' => $current || $row === false ? null : DatabaseRowDecoder::text($row, 'message'),
                'lastFetchAt' => $row === false ? null : DatabaseRowDecoder::utc(DatabaseRowDecoder::text($row, 'last_fetch_at')),
            ];
        }
        $message = $statuses === [] ? 'No render scripts are currently required.'
            : ($ok ? 'All required render scripts are cached.' : 'One or more required render scripts are missing or stale.');
        return ['ok' => $ok, 'message' => $message, 'statuses' => $statuses];
    }

    /** Fetches missing scripts and removes those nothing needs. A failed download is recorded per script. */
    public function reconcile(): void
    {
        $required = $this->required($this->snapshots->load());
        $db = $this->entityManager->getConnection();
        foreach ($db->fetchFirstColumn('SELECT file_name FROM veratag_render_script_fetch_statuses') as $file) {
            if (is_string($file) && !isset($required[$file])) {
                $this->remove($file);
            }
        }
        if ($required === []) {
            return;
        }
        $credential = $this->connection->credential();
        if ($credential === null) {
            throw new ProtocolViolation('A connection is required to synchronize render scripts.');
        }
        foreach ($required as $file => $version) {
            if ($this->hash($file, $version) !== null) {
                continue;
            }
            try {
                $this->store($file, $version, $this->backend->fetchRenderScript($version, $credential));
                $this->recordFetch($file, $version, true, 200, 'Render script cached.');
            } catch (BackendFailure $error) {
                $this->recordFetch($file, $version, false, $error->getCode(), $error->getMessage());
            }
        }
    }

    /** The content hash of the cached script of this version, or null when it is not available. */
    public function hash(string $file, string $version): ?string
    {
        $row = $this->entityManager->getConnection()->fetchAssociative('SELECT script_version, content_hash FROM veratag_render_scripts WHERE file_name = ?', [$file]);
        if ($row === false || DatabaseRowDecoder::text($row, 'script_version') !== $version || !is_file($this->path($file))) {
            return null;
        }
        return DatabaseRowDecoder::text($row, 'content_hash');
    }

    /** The cached script a visitor asked for, or null when no required script has that name. */
    public function read(string $file): ?string
    {
        $version = $this->required($this->snapshots->load())[$file] ?? null;
        if ($version === null || $this->hash($file, $version) === null) {
            return null;
        }
        $bytes = file_get_contents($this->path($file));
        if ($bytes === false) {
            throw new PersistenceException('Unable to read a cached render script.');
        }
        return $bytes;
    }

    public function writable(): bool
    {
        $directory = self::directory();
        while (!file_exists($directory)) {
            $directory = dirname($directory);
        }
        return is_dir($directory) && is_writable($directory);
    }

    public function clear(): void
    {
        $db = $this->entityManager->getConnection();
        foreach ($db->fetchFirstColumn('SELECT file_name FROM veratag_render_script_fetch_statuses') as $file) {
            if (is_string($file)) {
                $this->remove($file);
            }
        }
    }

    private function path(string $file): string
    {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,180}\.js\z/', $file) !== 1 || str_contains($file, '..')) {
            throw new ProtocolViolation('Invalid renderer filename.');
        }
        return self::directory() . '/' . $file;
    }

    private function store(string $file, string $version, string $bytes): void
    {
        $target = $this->path($file);
        if (!is_dir(self::directory()) && !mkdir(self::directory(), 0770, true) && !is_dir(self::directory())) {
            throw new PersistenceException('Unable to create the render script directory.');
        }
        $temporary = $target . '.' . bin2hex(random_bytes(6));
        if (file_put_contents($temporary, $bytes, LOCK_EX) !== strlen($bytes) || !rename($temporary, $target)) {
            throw new PersistenceException('Unable to store a render script.');
        }
        $this->entityManager->getConnection()->executeStatement(
            'REPLACE INTO veratag_render_scripts (file_name, script_version, content_hash, downloaded_at) VALUES (?, ?, ?, ?)',
            [$file, $version, hash('sha256', $bytes), gmdate('Y-m-d H:i:s')]
        );
    }

    private function recordFetch(string $file, string $version, bool $ok, int $code, string $message): void
    {
        $this->entityManager->getConnection()->executeStatement(
            'REPLACE INTO veratag_render_script_fetch_statuses (file_name, required_version, ok, http_response_code, http_status_text, status_source, message, last_fetch_at, http_call_made) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)',
            [$file, $version, $ok ? 1 : 0, $code, '', $code > 0 ? 'remote-backend-response' : 'remote-http-protocol', $message, gmdate('Y-m-d H:i:s')]
        );
    }

    private function remove(string $file): void
    {
        $path = $this->path($file);
        if (is_file($path) && !unlink($path)) {
            throw new PersistenceException('Unable to remove a cached render script.');
        }
        $db = $this->entityManager->getConnection();
        $db->delete('veratag_render_scripts', ['file_name' => $file]);
        $db->delete('veratag_render_script_fetch_statuses', ['file_name' => $file]);
    }
}
