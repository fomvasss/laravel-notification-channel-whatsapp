<?php

namespace NotificationChannels\Whatsapp\Exceptions;

use GuzzleHttp\Exception\ClientException;
use Illuminate\Support\Arr;

class CouldNotSendNotification extends \Exception
{
    public static function whatsappRespondedWithAnExceptionError(array $response): self
    {
        $error = Arr::get($response, 'error');
        $reason = is_array($error) ? ($error['message'] ?? json_encode($error)) : (string) $error;

        return new static("The communication with endpoint failed. Reason: {$reason}");
    }

    /**
     * Thrown when there's no page token provided.
     *
     * @return static
     */
    public static function whatsappTokenNotProvided(string $message): self
    {
        return new static($message);
    }

    public static function whatsappRespondedWithAnError(ClientException $exception): self
    {
        if ($exception->hasResponse()) {
            $result = json_decode($exception->getResponse()->getBody(), false);

            return new static("Whatsapp responded with an error `{$result->error->code} - {$result->error->type} {$result->error->message}`");
        }

        return new static('Whatsapp responded with an error');
    }

    /**
     * Thrown when we're unable to communicate with Whatsapp.
     *
     * @return static
     */
    public static function couldNotCommunicateWithWhatsapp(\Exception $exception): self
    {
        return new static('The communication with Whatsapp failed. Reason: '.$exception->getMessage());
    }
}
