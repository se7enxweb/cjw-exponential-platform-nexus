<?php

declare(strict_types=1);

namespace Netgen\Layouts\Persistence\Storage;

use Netgen\Layouts\Persistence\Exponential\Gateway;

/**
 * Decides which tables hold the layouts of the site.
 *
 * The configured storage is used, unless it is configured as "auto".
 *
 * Platform tables which hold a layout always win. The Exponential Layouts tables are used only if there is
 * no layout in platform tables (or no platform tables at all) and Exponential has at least one layout made
 * for the site.
 *
 * The answer is worked out on the first use of layouts in a request, with a single one row query on a site
 * which has its layouts in platform tables.
 */
final class StorageSelector
{
    public const STORAGE_AUTO = 'auto';

    public const STORAGE_EXPONENTIAL = 'exponential';

    public const STORAGE_PLATFORM = 'platform';

    private Gateway $gateway;

    private string $storage;

    private ?bool $useExponential = null;

    public function __construct(Gateway $gateway, string $storage = self::STORAGE_AUTO)
    {
        $this->gateway = $gateway;
        $this->storage = $storage;
    }

    public function useExponential(): bool
    {
        if ($this->storage !== self::STORAGE_AUTO) {
            return $this->storage === self::STORAGE_EXPONENTIAL;
        }

        return $this->useExponential ??= !$this->gateway->hasPlatformLayouts() && $this->gateway->hasSiteLayouts();
    }

    /**
     * Forgets the answer, so a process which serves many requests works it out again for the next one.
     */
    public function reset(): void
    {
        $this->useExponential = null;
        $this->gateway->reset();
    }
}
