<?php

declare(strict_types=1);

namespace IWD\SymfonyAppCommon\Messenger;

use Symfony\Component\Messenger\Stamp\StampInterface;

/** Подтверждённая личность отправителя платформенной команды (сервисный JWT). */
final readonly class PlatformSenderStamp implements StampInterface
{
    public function __construct(public string $token)
    {
    }
}
