<?php

namespace App\Support\Invitations;

use Carbon\Carbon;

/** The Khmer message sent with a guest's link (Telegram / copy): who is inviting, when, where, then the link. */
class ShareCaption
{
    public static function make(array $f, string $recipientName, string $link): string
    {
        $couple = collect([$f['groom_name'] ?? null, $f['bride_name'] ?? null])->map(fn ($n) => trim((string) $n))->filter()->implode(' & ');
        $celebrant = trim($f['celebrant_name'] ?? '');

        try {
            $date = ! empty($f['event_date']) ? Carbon::parse($f['event_date']) : null;
        } catch (\Throwable) {
            $date = null;
        }

        $lines = ["💌 សូមគោរពអញ្ជើញ {$recipientName}"];
        if ($couple !== '') {
            $lines[] = "ចូលរួមជាភ្ញៀវកិត្តិយស ក្នុងពិធីអាពាហ៍ពិពាហ៍របស់ {$couple}";
        } elseif ($celebrant !== '') {
            $lines[] = "ចូលរួមពិធីខួបកំណើតរបស់ {$celebrant}";
        } elseif (! empty($f['sender_name'])) {
            $lines[] = 'ពី '.trim($f['sender_name']);
        }
        if ($date) {
            $lines[] = '📅 '.$date->format('d/m/Y').($date->format('H:i') !== '00:00' ? ' · '.$date->format('g:i A') : '');
        }
        if (! empty($f['venue_name'])) {
            $lines[] = '📍 '.trim($f['venue_name']);
        }

        return implode("\n", $lines)."\n\nសូមចុចតំណខាងក្រោម ដើម្បីបើកលិខិតអញ្ជើញ 👇\n".$link;
    }
}
