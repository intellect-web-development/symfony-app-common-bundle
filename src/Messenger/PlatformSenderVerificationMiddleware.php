<?php

declare(strict_types=1);

namespace IWD\SymfonyAppCommon\Messenger;

use IWD\SymfonyAppCommon\Security\PlatformToken\PlatformTokenException;
use IWD\SymfonyAppCommon\Security\PlatformToken\PlatformTokenVerifier;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;

/**
 * Проверяет отправителя входящей платформенной команды до вызова обработчика.
 *
 * До перехода режим legacy пропускает сообщения без identity (совместимость со старыми издателями).
 * В режиме enforce отсутствие или несовпадение подписи/sub/поколения/назначения — отказ без эффекта.
 * Текст ошибки не содержит токен и содержимое сообщения.
 */
final readonly class PlatformSenderVerificationMiddleware implements MiddlewareInterface
{
    public function __construct(
        private PlatformTokenVerifier $verifier,
        #[Autowire("%env(default::PLATFORM_COMMAND_AUTH_ENFORCE)%")]
        private ?string $enforce = null,
        #[Autowire("%env(default::APP_SLUG)%")]
        private ?string $audience = null,
        private ?PlatformSenderGuardInterface $guard = null,
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        if (null === $envelope->last(ReceivedStamp::class)) {
            return $stack->next()->handle($envelope, $stack);
        }
        $message = $envelope->getMessage();
        $code = PlatformSenderMiddleware::platformMessageCode($message);
        if (null === $code) {
            return $stack->next()->handle($envelope, $stack);
        }
        $enforced = in_array(strtolower(trim($this->enforce ?? "")), ["1", "true", "yes", "on"], true);
        $token = $envelope->last(PlatformSenderStamp::class)?->token ?? "";
        if ("" === trim($token)) {
            if ($enforced) {
                throw new UnrecoverableMessageHandlingException(sprintf(
                    "Platform sender identity is missing for customer %s.",
                    "" === $code ? "<empty>" : $code,
                ));
            }

            return $stack->next()->handle($envelope, $stack);
        }
        if ("" === trim($this->audience ?? "")) {
            throw new UnrecoverableMessageHandlingException("Platform sender audience is not configured.");
        }
        try {
            $claims = $this->verifier->verify(jwt: $token, audience: $this->audience ?? "", requiredScope: null);
        } catch (PlatformTokenException) {
            throw new UnrecoverableMessageHandlingException("Platform sender identity is invalid.");
        }
        if ($claims->subject !== $code) {
            throw new UnrecoverableMessageHandlingException("Platform sender does not match message customer.");
        }
        if (null !== $this->guard) {
            try {
                $this->guard->assertAllowedSender($code, $claims);
            } catch (\DomainException) {
                throw new UnrecoverableMessageHandlingException("Platform sender is not allowed.");
            }
        }

        return $stack->next()->handle($envelope, $stack);
    }
}
