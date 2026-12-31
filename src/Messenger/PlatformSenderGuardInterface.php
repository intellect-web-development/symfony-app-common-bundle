<?php

declare(strict_types=1);

namespace IWD\SymfonyAppCommon\Messenger;

use IWD\SymfonyAppCommon\Security\PlatformToken\PlatformTokenClaims;

/** Проверка отправителя по локальной проекции Customer (активность и поколение токена). */
interface PlatformSenderGuardInterface
{
    /** @throws \DomainException если отправитель не допущен или токен отозван */
    public function assertAllowedSender(string $code, PlatformTokenClaims $claims): void;
}
