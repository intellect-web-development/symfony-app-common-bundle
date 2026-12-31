<?php

declare(strict_types=1);

namespace IWD\SymfonyAppCommon\Messenger;

use IWD\SymfonyAppCommon\Messages\Platform\IntegrationSystemEventMessage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

/**
 * Прикрепляет сервисный токен издателя к платформенным командам.
 * Токен едет в заголовке-стампе через Messenger (включая retry/delay), а не в payload SDK.
 */
final readonly class PlatformSenderMiddleware implements MiddlewareInterface
{
    public function __construct(
        #[Autowire("%env(default::PLATFORM_SERVICE_TOKEN)%")]
        private ?string $serviceToken = null,
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $message = $envelope->getMessage();
        if (self::platformMessageCode($message) === null) {
            return $stack->next()->handle($envelope, $stack);
        }
        if (is_string($this->serviceToken) && "" !== $this->serviceToken && null === $envelope->last(PlatformSenderStamp::class)) {
            $envelope = $envelope->with(new PlatformSenderStamp($this->serviceToken));
        }

        return $stack->next()->handle($envelope, $stack);
    }

    public static function platformMessageCode(object $message): ?string
    {
        if ($message instanceof IntegrationSystemEventMessage) {
            return null;
        }
        $vars = get_object_vars($message);
        $code = $vars["integrationSystemCode"] ?? null;

        return is_string($code) ? $code : null;
    }
}
