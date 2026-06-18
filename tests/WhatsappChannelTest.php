<?php

namespace NotificationChannels\Whatsapp\Test;

use Illuminate\Notifications\Notification;
use Mockery;
use Mockery\MockInterface;
use NotificationChannels\Whatsapp\Exceptions\CouldNotCreateMessage;
use NotificationChannels\Whatsapp\Exceptions\CouldNotSendNotification;
use NotificationChannels\Whatsapp\Whatsapp;
use NotificationChannels\Whatsapp\WhatsappChannel;
use NotificationChannels\Whatsapp\WhatsappMessage;
use PHPUnit\Framework\TestCase;

class WhatsappChannelTest extends TestCase
{
    private Whatsapp|MockInterface $whatsapp;
    private WhatsappChannel $channel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->whatsapp = Mockery::mock(Whatsapp::class);
        $this->channel  = new WhatsappChannel($this->whatsapp);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function fakeResponse(array $body): FakeHttpResponse
    {
        return new FakeHttpResponse($body);
    }

    public function test_sends_message_and_returns_decoded_response(): void
    {
        $message = WhatsappMessage::create('Hello')->to('380991234567');

        $this->whatsapp
            ->shouldReceive('send')
            ->once()
            ->with(Mockery::on(fn($p) => $p['to'] === '380991234567' && $p['text']['body'] === 'Hello'))
            ->andReturn($this->fakeResponse(['messages' => [['id' => 'wamid.123']]]));

        $responses = $this->channel->send(new FakeNotifiable(), new FakeNotification($message));

        $this->assertCount(1, $responses);
        $this->assertSame('wamid.123', $responses[0]['messages'][0]['id']);
    }

    public function test_uses_route_notification_when_to_not_given(): void
    {
        $message = WhatsappMessage::create('Hello');

        $this->whatsapp
            ->shouldReceive('send')
            ->once()
            ->with(Mockery::on(fn($p) => $p['to'] === '380997654321'))
            ->andReturn($this->fakeResponse(['messages' => [['id' => 'wamid.x']]]));

        $responses = $this->channel->send(new FakeNotifiable('380997654321'), new FakeNotification($message));
        $this->assertCount(1, $responses);
    }

    public function test_throws_when_recipient_not_provided(): void
    {
        $this->expectException(CouldNotCreateMessage::class);

        $this->whatsapp->shouldNotReceive('send');

        $this->channel->send(new FakeNotifiable(null), new FakeNotification(WhatsappMessage::create('Hello')));
    }

    public function test_throws_on_api_error_in_response(): void
    {
        $this->expectException(CouldNotSendNotification::class);

        $message = WhatsappMessage::create('Hello')->to('380991234567');

        $this->whatsapp
            ->shouldReceive('send')
            ->andReturn($this->fakeResponse(['error' => ['code' => 190, 'message' => 'Invalid token']]));

        $this->channel->send(new FakeNotifiable(), new FakeNotification($message));
    }

    public function test_context_is_passed_in_payload(): void
    {
        $message = WhatsappMessage::create('Reply')
            ->to('380991234567')
            ->context('wamid.original');

        $this->whatsapp
            ->shouldReceive('send')
            ->once()
            ->with(Mockery::on(fn($p) => ($p['context']['message_id'] ?? null) === 'wamid.original'))
            ->andReturn($this->fakeResponse(['messages' => [['id' => 'wamid.reply']]]));

        $responses = $this->channel->send(new FakeNotifiable(), new FakeNotification($message));
        $this->assertSame('wamid.reply', $responses[0]['messages'][0]['id']);
    }

    public function test_sends_multiple_messages(): void
    {
        $messages = [
            WhatsappMessage::create('First')->to('380991234567'),
            WhatsappMessage::create('Second')->to('380991234567'),
        ];

        $this->whatsapp
            ->shouldReceive('send')
            ->twice()
            ->andReturn($this->fakeResponse(['messages' => [['id' => 'wamid.x']]]));

        $responses = $this->channel->send(new FakeNotifiable(), new FakeNotification($messages));
        $this->assertCount(2, $responses);
    }
}

// --- Helpers ---

class FakeNotification extends Notification
{
    public function __construct(private readonly mixed $message) {}

    public function toWhatsapp(mixed $notifiable): mixed
    {
        return $this->message;
    }
}

class FakeNotifiable
{
    public function __construct(private readonly ?string $phone = '380991234567') {}

    public function routeNotificationFor(string $channel): ?string
    {
        return $this->phone;
    }
}

class FakeHttpResponse implements \Psr\Http\Message\ResponseInterface
{
    public function __construct(private readonly array $body) {}

    public function getBody(): \Psr\Http\Message\StreamInterface
    {
        return new FakeHttpStream(json_encode($this->body));
    }

    public function getStatusCode(): int { return 200; }
    public function withStatus($code, $reasonPhrase = ''): static { return $this; }
    public function getReasonPhrase(): string { return 'OK'; }
    public function getProtocolVersion(): string { return '1.1'; }
    public function withProtocolVersion($version): static { return $this; }
    public function getHeaders(): array { return []; }
    public function hasHeader($name): bool { return false; }
    public function getHeader($name): array { return []; }
    public function getHeaderLine($name): string { return ''; }
    public function withHeader($name, $value): static { return $this; }
    public function withAddedHeader($name, $value): static { return $this; }
    public function withoutHeader($name): static { return $this; }
    public function withBody(\Psr\Http\Message\StreamInterface $body): static { return $this; }
}

class FakeHttpStream implements \Psr\Http\Message\StreamInterface
{
    public function __construct(private readonly string $contents) {}

    public function getContents(): string { return $this->contents; }
    public function __toString(): string { return $this->contents; }
    public function close(): void {}
    public function detach(): mixed { return null; }
    public function getSize(): ?int { return strlen($this->contents); }
    public function tell(): int { return 0; }
    public function eof(): bool { return true; }
    public function isSeekable(): bool { return false; }
    public function seek($offset, $whence = SEEK_SET): void {}
    public function rewind(): void {}
    public function isWritable(): bool { return false; }
    public function write($string): int { return 0; }
    public function isReadable(): bool { return true; }
    public function read($length): string { return $this->contents; }
    public function getMetadata($key = null): mixed { return null; }
}
