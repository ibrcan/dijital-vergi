<?php

declare(strict_types=1);

namespace Ibrcan\DijitalVergi\Enums;

enum TwoFactorChannel: string
{
    case Sms = 'SMS';
    case PushNotification = 'PUSH_NOTIFICATION';
}
