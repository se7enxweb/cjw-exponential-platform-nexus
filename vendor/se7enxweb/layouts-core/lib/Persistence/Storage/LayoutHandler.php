<?php

declare(strict_types=1);

namespace Netgen\Layouts\Persistence\Storage;

use Netgen\Layouts\Persistence\Handler\LayoutHandlerInterface;
use Netgen\Layouts\Persistence\Handler\LayoutPublishHandlerInterface;
use Netgen\Layouts\Persistence\Values\Layout\Layout;
use Netgen\Layouts\Persistence\Values\Layout\LayoutCopyStruct;
use Netgen\Layouts\Persistence\Values\Layout\LayoutCreateStruct;
use Netgen\Layouts\Persistence\Values\Layout\LayoutUpdateStruct;
use Netgen\Layouts\Persistence\Values\Layout\Zone;
use Netgen\Layouts\Persistence\Values\Layout\ZoneCreateStruct;
use Netgen\Layouts\Persistence\Values\Layout\ZoneUpdateStruct;

/**
 * Passes every call to the handler of the tables which hold the layouts of the site.
 */
final class LayoutHandler implements LayoutHandlerInterface, LayoutPublishHandlerInterface
{
    private LayoutHandlerInterface $platformHandler;

    private LayoutHandlerInterface $exponentialHandler;

    private StorageSelector $storageSelector;

    public function __construct(
        LayoutHandlerInterface $platformHandler,
        LayoutHandlerInterface $exponentialHandler,
        StorageSelector $storageSelector
    ) {
        $this->platformHandler = $platformHandler;
        $this->exponentialHandler = $exponentialHandler;
        $this->storageSelector = $storageSelector;
    }

    public function loadLayout($layoutId, int $status): Layout
    {
        return $this->handler()->loadLayout($layoutId, $status);
    }

    public function loadZone($layoutId, int $status, string $identifier): Zone
    {
        return $this->handler()->loadZone($layoutId, $status, $identifier);
    }

    public function loadLayouts(bool $includeDrafts = false, int $offset = 0, ?int $limit = null): array
    {
        return $this->handler()->loadLayouts($includeDrafts, $offset, $limit);
    }

    public function getLayoutsCount(bool $includeDrafts = false): int
    {
        return $this->handler()->getLayoutsCount($includeDrafts);
    }

    public function loadSharedLayouts(bool $includeDrafts = false, int $offset = 0, ?int $limit = null): array
    {
        return $this->handler()->loadSharedLayouts($includeDrafts, $offset, $limit);
    }

    public function getSharedLayoutsCount(bool $includeDrafts = false): int
    {
        return $this->handler()->getSharedLayoutsCount($includeDrafts);
    }

    public function loadAllLayouts(bool $includeDrafts = false, int $offset = 0, ?int $limit = null): array
    {
        return $this->handler()->loadAllLayouts($includeDrafts, $offset, $limit);
    }

    public function getAllLayoutsCount(bool $includeDrafts = false): int
    {
        return $this->handler()->getAllLayoutsCount($includeDrafts);
    }

    public function loadRelatedLayouts(Layout $sharedLayout): array
    {
        return $this->handler()->loadRelatedLayouts($sharedLayout);
    }

    public function getRelatedLayoutsCount(Layout $sharedLayout): int
    {
        return $this->handler()->getRelatedLayoutsCount($sharedLayout);
    }

    public function layoutExists($layoutId, ?int $status = null): bool
    {
        return $this->handler()->layoutExists($layoutId, $status);
    }

    public function loadLayoutZones(Layout $layout): array
    {
        return $this->handler()->loadLayoutZones($layout);
    }

    public function layoutNameExists(string $name, $excludedLayoutId = null): bool
    {
        return $this->handler()->layoutNameExists($name, $excludedLayoutId);
    }

    public function createLayout(LayoutCreateStruct $layoutCreateStruct): Layout
    {
        return $this->handler()->createLayout($layoutCreateStruct);
    }

    public function createLayoutTranslation(Layout $layout, string $locale, string $sourceLocale): Layout
    {
        return $this->handler()->createLayoutTranslation($layout, $locale, $sourceLocale);
    }

    public function setMainTranslation(Layout $layout, string $mainLocale): Layout
    {
        return $this->handler()->setMainTranslation($layout, $mainLocale);
    }

    public function createZone(Layout $layout, ZoneCreateStruct $zoneCreateStruct): Zone
    {
        return $this->handler()->createZone($layout, $zoneCreateStruct);
    }

    public function updateLayout(Layout $layout, LayoutUpdateStruct $layoutUpdateStruct): Layout
    {
        return $this->handler()->updateLayout($layout, $layoutUpdateStruct);
    }

    public function updateZone(Zone $zone, ZoneUpdateStruct $zoneUpdateStruct): Zone
    {
        return $this->handler()->updateZone($zone, $zoneUpdateStruct);
    }

    public function copyLayout(Layout $layout, LayoutCopyStruct $layoutCopyStruct): Layout
    {
        return $this->handler()->copyLayout($layout, $layoutCopyStruct);
    }

    public function changeLayoutType(Layout $layout, string $targetLayoutType, array $zoneMappings): Layout
    {
        return $this->handler()->changeLayoutType($layout, $targetLayoutType, $zoneMappings);
    }

    public function createLayoutStatus(Layout $layout, int $newStatus): Layout
    {
        return $this->handler()->createLayoutStatus($layout, $newStatus);
    }

    public function deleteLayout(int $layoutId, ?int $status = null): void
    {
        $this->handler()->deleteLayout($layoutId, $status);
    }

    public function deleteLayoutTranslation(Layout $layout, string $locale): Layout
    {
        return $this->handler()->deleteLayoutTranslation($layout, $locale);
    }

    public function publishLayout(Layout $layout): ?Layout
    {
        $handler = $this->handler();

        return $handler instanceof LayoutPublishHandlerInterface ? $handler->publishLayout($layout) : null;
    }

    private function handler(): LayoutHandlerInterface
    {
        return $this->storageSelector->useExponential() ? $this->exponentialHandler : $this->platformHandler;
    }
}
