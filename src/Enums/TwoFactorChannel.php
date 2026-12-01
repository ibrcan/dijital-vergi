<?php

declare(strict_types=1);

namespace Icannettr\DijitalVergi\Enums;

enum TwoFactorChannel: string
{
    case Sms = 'SMS';
    case PushNotification = 'PUSH_NOTIFICATION';
}
