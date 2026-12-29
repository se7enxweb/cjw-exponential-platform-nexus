<?php

declare(strict_types=1);

namespace Netgen\Layouts\Persistence\Exponential;

use Netgen\Layouts\API\Values\Collection\Item;
use Netgen\Layouts\Collection\Item\VisibilityVoterInterface;

/**
 * Hides the items which are not visible now according to their settings in Exponential.
 */
final class ItemVisibilityVoter implements VisibilityVoterInterface
{
    private BlockSettings $blockSettings;

    private PageLifetime $pageLifetime;

    public function __construct(BlockSettings $blockSettings, PageLifetime $pageLifetime)
    {
        $this->blockSettings = $blockSettings;
        $this->pageLifetime = $pageLifetime;
    }

    public function vote(Item $item): int
    {
        $settings = $this->blockSettings->recall($item->getId()->toString(), $item->getStatus());
        if ($settings === null) {
            return self::ABSTAIN;
        }

        [$isVisible, $nextChange] = BlockSettings::getVisibility($settings['config']);
        $this->pageLifetime->limitUntil($nextChange);

        return $isVisible ? self::ABSTAIN : self::NO;
    }
}
