# Changelog

## 1.4.0 - 2026-06-18

### Added
- `context(string $messageId): self` on `Message` — sets reply-to threading for any message type
- `toPayload(): array` on `Message` — returns `toArray()` result with `context` injected when set
- `getContextMessageId(): ?string` on `Message`
- PHPUnit test suite (28 tests)

### Fixed
- `WhatsappAudioMessage::toArray()` was writing to `document` key instead of `audio`
- `WhatsappChannel::send()` was checking for API errors on a non-decoded PSR-7 response — errors were silently ignored
- `CouldNotSendNotification::whatsappRespondedWithAnExceptionError()` caused `Array to string conversion` when error field was an array

### Changed
- Removed duplicate `jsonSerialize()` from all concrete message classes (already defined in base `Message`)
- Removed unused `serviceRespondedWithAnError()` placeholder from `CouldNotSendNotification`

## 1.3.0 - 2025-08-01
- setting configs in the message class

## 1.2.0 - 2025-05-17
- ability to send multiple files

## 1.1.2 - 2025-05-16
- add default to buttons

## 1.1.1 - 2025-05-16
- add default values

## 1.1.0 - 2025-05-26
- Buttons Reply
- CTA URL Buttons
- Audio
- Document
- Image
- Location
- Video
- Reaction

## 1.0.1 - 2025-05-16
- fix bugs

## 1.0.0 - 2025-05-16
- initial release
