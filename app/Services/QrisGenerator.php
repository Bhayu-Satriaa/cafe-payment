<?php

namespace App\Services;

use App\Models\QrisSetting;

class QrisGenerator
{
    private string $qrisStatic;

    public function __construct(?int $ownerId = null, ?string $staticPayload = null)
    {
        if ($staticPayload !== null) {
            $this->qrisStatic = $staticPayload;
            return;
        }

        // Try to load QRIS from database first
        $qrisSetting = null;
        if ($ownerId) {
            $qrisSetting = QrisSetting::where('owner_id', $ownerId)
                ->where('is_active', true)
                ->latest()
                ->first();
        }

        if (!$qrisSetting) {
            // Fallback to system default QRIS
            // Try to find any active QRIS
            $qrisSetting = QrisSetting::where('is_active', true)->latest()->first();
        }

        if ($qrisSetting) {
            $this->qrisStatic = $qrisSetting->payload ?? '';
        }

        if (empty($this->qrisStatic)) {
            $this->qrisStatic = config('services.qris.static', '');
        }
    }

    public function generate(float $amount): string
    {
        if (empty($this->qrisStatic)) {
            throw new \Exception('QRIS statis belum dikonfigurasi. Owner harus upload QRIS terlebih dahulu.');
        }

        $payload = static::parsePayload($this->qrisStatic);

        $newPayload = '';
        foreach ($payload as $tag => $data) {
            if ((string)$tag === '01' || (string)$tag === '63') continue;
            $newPayload .= $tag . sprintf('%02d', strlen($data)) . $data;
        }

        $newPayload = $this->insertTag($newPayload, '01', '12');

        // IDR has zero minor units — no decimal point per EMV QRCPS & Bank Indonesia QRIS spec
        $amountStr = (string)(int)round($amount);
        $newPayload = $this->insertTag($newPayload, '54', $amountStr);

        // Do NOT strtoupper the full payload — it forces alphanumeric+byte multi-mode on the QR image
        // which causes stricter bank scanners (e.g. Bank Jago) to reject the code.
        // The original static QRIS from the acquirer is byte-mode; preserve its casing so the dynamic
        // QR stays byte-mode too. Only the 4-char CRC hex is uppercased (always safe).
        $crc = static::crc16($newPayload . '6304');
        $newPayload .= '6304' . strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));

        return $newPayload;
    }

    private static function parsePayload(string $payload): array
    {
        $result = [];
        $i = 0;
        $len = strlen($payload);

        while ($i < $len - 3) {
            $tag = substr($payload, $i, 2);
            $length = intval(substr($payload, $i + 2, 2));
            $value = substr($payload, $i + 4, $length);

            if ($length > 0 && $i + 4 + $length <= $len) {
                $result[$tag] = $value;
                $i += 4 + $length;
            } else {
                break;
            }
        }

        return $result;
    }

    private function insertTag(string $payload, string $tag, string $value): string
    {
        $tagEntry = $tag . sprintf('%02d', strlen($value)) . $value;

        if (empty($payload)) {
            return $tagEntry;
        }

        $i = 0;
        $len = strlen($payload);
        $insertPos = $len;

        while ($i < $len - 3) {
            $currentTag = substr($payload, $i, 2);
            if (intval($tag) < intval($currentTag)) {
                $insertPos = $i;
                break;
            }
            $length = intval(substr($payload, $i + 2, 2));
            $i += 4 + $length;
        }

        return substr($payload, 0, $insertPos) . $tagEntry . substr($payload, $insertPos);
    }

    private static function crc16(string $data): int
    {
        $crc = 0xFFFF;
        $poly = 0x1021;

        for ($i = 0; $i < strlen($data); $i++) {
            $crc ^= (ord($data[$i]) << 8);
            for ($j = 0; $j < 8; $j++) {
                if ($crc & 0x8000) {
                    $crc = ($crc << 1) ^ $poly;
                } else {
                    $crc <<= 1;
                }
                $crc &= 0xFFFF;
            }
        }

        return $crc;
    }

    public function getMerchantInfo(): array
    {
        $payload = static::parsePayload($this->qrisStatic);

        return [
            'name' => $payload['59'] ?? '',
            'city' => $payload['60'] ?? '',
        ];
    }

    public static function validatePayload(string $raw): bool
    {
        $payload = trim($raw);

        if (!str_starts_with($payload, '000201')) {
            return false;
        }

        if (!preg_match('/6304[0-9A-Fa-f]{4}$/', $payload)) {
            return false;
        }

        $tags = static::parsePayload($payload);
        if (!isset($tags['26']) && !isset($tags['51'])) {
            return false;
        }

        $body = substr($payload, 0, -4);
        $storedCrc = strtoupper(substr($payload, -4));
        $computedCrc = strtoupper(str_pad(dechex(static::crc16($body)), 4, '0', STR_PAD_LEFT));

        return $storedCrc === $computedCrc;
    }
}
