<?php

declare(strict_types=1);

namespace Netgen\Layouts\Persistence\Exponential;

use Netgen\Layouts\Exception\NotFoundException;
use Netgen\Layouts\Persistence\Storage\StorageSelector;
use Netgen\Layouts\Persistence\Values\Value;
use Ramsey\Uuid\UuidInterface;

use function array_map;

/**
 * The old versions of layouts stored by Exponential.
 *
 * The platform knows a single archived version of a layout. It is the newest of the old versions, unless another one is
 * chosen with useVersion(). The layout service then loads and restores that one.
 */
final class LayoutHistory
{
    private StorageSelector $storageSelector;

    private LayoutLoader $layoutLoader;

    private Gateway $gateway;

    public function __construct(StorageSelector $storageSelector, LayoutLoader $layoutLoader, Gateway $gateway)
    {
        $this->storageSelector = $storageSelector;
        $this->layoutLoader = $layoutLoader;
        $this->gateway = $gateway;
    }

    /**
     * Returns if old versions of layouts are kept at all.
     */
    public function isAvailable(): bool
    {
        return $this->storageSelector->useExponential() && $this->gateway->hasLayoutVersions();
    }

    /**
     * Returns the old versions of the published layout, the newest one first.
     *
     * @return array<int, array{version: int, name: string, published: int, archived: int}>
     */
    public function getVersions(UuidInterface $layoutId): array
    {
        return array_map(
            static fn (array $row): array => [
                'version' => (int) $row['version'],
                'name' => (string) $row['name'],
                // When this version was published, and when it was replaced
                'published' => (int) $row['published'],
                'archived' => (int) $row['archived'],
            ],
            $this->loadRows($layoutId),
        );
    }

    /**
     * Makes the version the archived one of the layout, until the layout is changed or the request ends.
     *
     * @throws \Netgen\Layouts\Exception\NotFoundException If the layout does not have the version
     */
    public function useVersion(UuidInterface $layoutId, int $version): void
    {
        foreach ($this->loadRows($layoutId) as $row) {
            if ((int) $row['version'] === $version) {
                $this->gateway->useLayoutVersion((string) $row['layout_identifier'], (int) $row['id']);

                return;
            }
        }

        throw new NotFoundException('version of the layout', $version);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadRows(UuidInterface $layoutId): array
    {
        $layoutRow = $this->isAvailable() ? $this->layoutLoader->loadLayoutData($layoutId, Value::STATUS_PUBLISHED) : null;

        return $layoutRow !== null ?
            $this->gateway->loadLayoutVersions((string) $layoutRow['identifier'], (int) $layoutRow['created']) :
            [];
    }
}
