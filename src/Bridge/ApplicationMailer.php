<?php

namespace Typefoundry\LetterpressLaravelDev\Bridge;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Mail\Factory;
use Illuminate\Mail\Mailer;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\RawMessage;

/**
 * A test send with the default mailer of Laravel (MAIL_MAILER).
 *
 * @internal
 */
final readonly class ApplicationMailer implements MailerInterface
{
    /** The transports that keep the e-mail to themselves */
    private const NOWHERE = ['log', 'array'];

    public function __construct(
        private Factory $mail,
    ) {
    }

    public function send(RawMessage $message, ?Envelope $envelope = null): void
    {
        $mailer = $this->mail->mailer();
        if (!$mailer instanceof Mailer) {
            throw new \LogicException(\sprintf('The mailer "%s" has no transport of Symfony Mailer', get_debug_type($mailer)));
        }
        $mailer->getSymfonyTransport()->send($message, $envelope);
    }

    /**
     * The default mailer when it sends nowhere, for the preview to say it: "log", the one of a new application.
     *
     * @return array<string, string>
     */
    public static function nowhere(Repository $config): array
    {
        $name = (string) $config->get('mail.default');
        $transport = $config->get('mail.mailers.'.$name.'.transport');

        return \in_array($transport, self::NOWHERE, true) ? [$name => 'null://'.$transport] : [];
    }
}
