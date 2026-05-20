<?php

declare(strict_types=1);

namespace Domain\Dispatching\Enums;

enum DriverStatus: string
{
    case Available = 'available';
    case Busy = 'busy';
    case Offline = 'offline';
}
