<?php

declare(strict_types=1);

namespace Netgen\Layouts\Tests\Persistence\Exponential\Stubs;

use Netgen\Layouts\Layout\Resolver\TargetType;
use Symfony\Component\HttpFoundation\Request;

final class LocationTarget extends TargetType
{
    public static function getType(): string
    {
        return 'ibexa_location';
    }

    public function getConstraints(): array
    {
        return [];
    }

    /**
     * @return mixed
     */
    public function provideValue(Request $request)
    {
        return null;
    }
}
