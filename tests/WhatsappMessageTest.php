<?php

namespace NotificationChannels\Whatsapp\Test;

use NotificationChannels\Whatsapp\Exceptions\CouldNotCreateMessage;
use NotificationChannels\Whatsapp\WhatsappAudioMessage;
use NotificationChannels\Whatsapp\WhatsappDocumentMessage;
use NotificationChannels\Whatsapp\WhatsappImageMessage;
use NotificationChannels\Whatsapp\WhatsappLocationMessage;
use NotificationChannels\Whatsapp\WhatsappLocationRequestMessage;
use NotificationChannels\Whatsapp\WhatsappMessage;
use NotificationChannels\Whatsapp\WhatsappReaction;
use NotificationChannels\Whatsapp\WhatsappVideoMessage;
use PHPUnit\Framework\TestCase;

class WhatsappMessageTest extends TestCase
{
    // --- WhatsappMessage ---

    public function test_text_message_payload(): void
    {
        $payload = WhatsappMessage::create('Hello')->to('380991234567')->toArray();

        $this->assertSame('whatsapp', $payload['messaging_product']);
        $this->assertSame('individual', $payload['recipient_type']);
        $this->assertSame('380991234567', $payload['to']);
        $this->assertSame('text', $payload['type']);
        $this->assertSame('Hello', $payload['text']['body']);
        $this->assertTrue($payload['text']['preview_url']);
    }

    public function test_text_message_preview_url_disabled(): void
    {
        $payload = WhatsappMessage::create('Hello')->previewUrl(false)->toArray();
        $this->assertFalse($payload['text']['preview_url']);
    }

    public function test_text_message_throws_when_too_long(): void
    {
        $this->expectException(CouldNotCreateMessage::class);
        WhatsappMessage::create(str_repeat('a', 4097));
    }

    public function test_to_not_given_true_before_recipient(): void
    {
        $this->assertTrue(WhatsappMessage::create('Hello')->toNotGiven());
    }

    public function test_to_not_given_false_after_recipient(): void
    {
        $this->assertFalse(WhatsappMessage::create('Hello')->to('380991234567')->toNotGiven());
    }

    // --- WhatsappAudioMessage ---

    public function test_audio_message_uses_audio_key_not_document(): void
    {
        $payload = WhatsappAudioMessage::create()->link('https://example.com/audio.mp3')->to('380991234567')->toArray();

        $this->assertArrayHasKey('audio', $payload);
        $this->assertArrayNotHasKey('document', $payload);
        $this->assertSame('https://example.com/audio.mp3', $payload['audio']['link']);
        $this->assertSame('audio', $payload['type']);
    }

    public function test_audio_message_with_media_id(): void
    {
        $payload = WhatsappAudioMessage::create()->mediaId('media-123')->to('380991234567')->toArray();
        $this->assertSame('media-123', $payload['audio']['id']);
    }

    // --- WhatsappImageMessage ---

    public function test_image_message_with_link(): void
    {
        $payload = WhatsappImageMessage::create('caption')->link('https://example.com/img.jpg')->to('380991234567')->toArray();

        $this->assertSame('image', $payload['type']);
        $this->assertSame('https://example.com/img.jpg', $payload['image']['link']);
        $this->assertSame('caption', $payload['image']['caption']);
    }

    public function test_image_message_with_media_id(): void
    {
        $payload = WhatsappImageMessage::create()->mediaId('img-id')->to('380991234567')->toArray();
        $this->assertSame('img-id', $payload['image']['id']);
    }

    public function test_image_caption_throws_when_too_long(): void
    {
        $this->expectException(CouldNotCreateMessage::class);
        WhatsappImageMessage::create(str_repeat('a', 1025));
    }

    // --- WhatsappDocumentMessage ---

    public function test_document_message_payload(): void
    {
        $payload = WhatsappDocumentMessage::create('caption')
            ->link('https://example.com/file.pdf')
            ->filename('file.pdf')
            ->to('380991234567')
            ->toArray();

        $this->assertSame('document', $payload['type']);
        $this->assertSame('https://example.com/file.pdf', $payload['document']['link']);
        $this->assertSame('caption', $payload['document']['caption']);
        $this->assertSame('file.pdf', $payload['document']['filename']);
    }

    // --- WhatsappVideoMessage ---

    public function test_video_message_with_link(): void
    {
        $payload = WhatsappVideoMessage::create('caption')->link('https://example.com/video.mp4')->to('380991234567')->toArray();

        $this->assertSame('video', $payload['type']);
        $this->assertSame('https://example.com/video.mp4', $payload['video']['link']);
        $this->assertSame('caption', $payload['video']['caption']);
    }

    // --- WhatsappLocationMessage ---

    public function test_location_message_payload(): void
    {
        $payload = WhatsappLocationMessage::create('50.4501', '30.5234')
            ->name('Independence Square')
            ->address('Kyiv, Ukraine')
            ->to('380991234567')
            ->toArray();

        $this->assertSame('location', $payload['type']);
        $this->assertSame('50.4501', $payload['location']['latitude']);
        $this->assertSame('30.5234', $payload['location']['longitude']);
        $this->assertSame('Independence Square', $payload['location']['name']);
        $this->assertSame('Kyiv, Ukraine', $payload['location']['address']);
    }

    // --- WhatsappLocationRequestMessage ---

    public function test_location_request_message_payload(): void
    {
        $payload = WhatsappLocationRequestMessage::create('Share your location')->to('380991234567')->toArray();

        $this->assertSame('interactive', $payload['type']);
        $this->assertSame('location_request_message', $payload['interactive']['type']);
        $this->assertSame('Share your location', $payload['interactive']['body']['text']);
        $this->assertSame('send_location', $payload['interactive']['action']['name']);
    }

    // --- WhatsappReaction ---

    public function test_reaction_payload(): void
    {
        $payload = WhatsappReaction::create('😊', 'wamid.original')->to('380991234567')->toArray();

        $this->assertSame('reaction', $payload['type']);
        $this->assertSame('😊', $payload['reaction']['emoji']);
        $this->assertSame('wamid.original', $payload['reaction']['message_id']);
    }
}
