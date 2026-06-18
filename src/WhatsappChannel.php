<?php

namespace NotificationChannels\Whatsapp;

use NotificationChannels\Whatsapp\Exceptions\CouldNotCreateMessage;
use NotificationChannels\Whatsapp\Exceptions\CouldNotSendNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Arr;

class WhatsappChannel
{
    /** @var Whatsapp */
    private $whatsapp;

    /**
     * FacebookChannel constructor.
     */
    public function __construct(Whatsapp $whatsapp)
    {
        $this->whatsapp = $whatsapp;
    }

    /**
     * Send the given notification.
     *
     * @param mixed $notifiable
     * @param Notification $notification
     *
     * @return array
     * @throws CouldNotCreateMessage
     * @throws CouldNotSendNotification
     */
    public function send($notifiable, Notification $notification): array
    {
        $messages = $notification->toWhatsapp($notifiable);

        if (!is_array($messages)) {
            $messages = [$messages];
        }

        $responses = [];

        foreach ($messages as $message) {
            if ($accessToken = $message->getAccessToken()) {
                $this->whatsapp->setAccessToken($accessToken);
            }

            if ($numberId = $message->getNumberId()) {
                $this->whatsapp->setNumberId($numberId);
            }

            if ($apiVersion = $message->getApiVersion()) {
                $this->whatsapp->setApiVersion($apiVersion);
            }

            if (is_string($message)) {
                $message = WhatsappMessage::create($message);
            }

            if ($message->toNotGiven()) {
                if (!$to = $notifiable->routeNotificationFor('whatsapp')) {
                    throw CouldNotCreateMessage::recipientNotProvided();
                }

                $message->to($to);
            }

            $decoded = json_decode($this->whatsapp->send($message->toPayload())->getBody()->getContents(), true);

            if (Arr::get($decoded, 'error')) {
                throw CouldNotSendNotification::whatsappRespondedWithAnExceptionError($decoded);
            }

            $responses[] = $decoded;
        }

        return $responses;
    }
}
