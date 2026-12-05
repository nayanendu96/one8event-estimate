@php
    $avatarName = trim((string) ($name ?? ''));
    $avatarWords = preg_split('/\s+/', preg_replace('/[^\p{L}\p{N}\s]/u', '', $avatarName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $avatarInitials = mb_strtoupper(
        count($avatarWords) >= 2
            ? mb_substr($avatarWords[0], 0, 1).mb_substr($avatarWords[1], 0, 1)
            : mb_substr($avatarWords[0] ?? '?', 0, 2)
    );
    $avatarHue = crc32(mb_strtolower($avatarName)) % 360;
@endphp
<span class="avatarInit {{ $size ?? '' }}" style="--hue: {{ $avatarHue }}" aria-hidden="true">{{ $avatarInitials }}</span>
