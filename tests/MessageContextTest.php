<?php

namespace NotificationChannels\Whatsapp\Test;

use NotificationChannels\Whatsapp\WhatsappImageMessage;
use NotificationChannels\Whatsapp\WhatsappMessage;
use PHPUnit\Framework\TestCase;

class MessageContextTest extends TestCase
{
    public function test_to_payload_without_context_matches_to_array(): void
    {
        $message = WhatsappMessage::create('Hello')->to('380991234567');

        $this->assertSame($message->toArray(), $message->toPayload());
    }

    public function test_context_injects_message_id_into_payload(): void
    {
        $payload = WhatsappMessage::create('Reply')
            ->to('380991234567')
            ->context('wamid.abc123')
            ->toPayload();

        $this->assertArrayHasKey('context', $payload);
        $this->assertSame('wamid.abc123', $payload['context']['message_id']);
    }

    public function test_to_array_does_not_include_context(): void
    {
        $message = WhatsappMessage::create('Reply')->to('380991234567')->context('wamid.abc123');

        $this->assertArrayNotHasKey('context', $message->toArray());
    }

    public function test_context_works_on_any_message_type(): void
    {
        $payload = WhatsappImageMessage::create()
            ->link('https://example.com/img.jpg')
            ->to('380991234567')
            ->context('wamid.xyz')
            ->toPayload();

        $this->assertSame('wamid.xyz', $payload['context']['message_id']);
    }

    public function test_get_context_message_id_null_by_default(): void
    {
        $this->assertNull(WhatsappMessage::create('Hello')->getContextMessageId());
    }

    public function test_get_context_message_id_returns_set_value(): void
    {
        $message = WhatsappMessage::create('Hello')->context('wamid.test');
        $this->assertSame('wamid.test', $message->getContextMessageId());
    }
}
