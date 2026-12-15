<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Extra missed-dose alerts to family by SMS or WhatsApp, on top of the app
 * push. Off until channels are set in .env, because both need a provider
 * account (and, for SMS in India, a DLT-approved template):
 *
 *   CAREGIVER_ALERT_CHANNELS=whatsapp,webhook
 *   WHATSAPP_CLOUD_TOKEN=...            Meta WhatsApp Cloud API
 *   WHATSAPP_CLOUD_PHONE_NUMBER_ID=...
 *   WHATSAPP_MISSED_DOSE_TEMPLATE=missed_dose   (approved template, 3 body variables:
 *                                                patient, medicine, time)
 *   WHATSAPP_TEMPLATE_LANGUAGE=en
 *   CAREGIVER_ALERT_WEBHOOK_URL=...     any SMS/WhatsApp gateway that accepts JSON
 */
class CaregiverMessenger
{
    /** @return string[] channels that sent */
    public function missedDose(User $caregiver, string $patientName, string $medicine, string $time, string $message): array
    {
        $phone = $this->phone($caregiver->mobile_number);
        if (!$phone) {
            return [];
        }

        $sent = [];
        foreach ($this->channels() as $channel) {
            try {
                $ok = match ($channel) {
                    'whatsapp' => $this->whatsApp($phone, [$patientName, $medicine, $time]),
                    'webhook' => $this->webhook($phone, $patientName, $medicine, $time, $message),
                    default => false,
                };
                if ($ok) {
                    $sent[] = $channel;
                }
            } catch (\Throwable $e) {
                Log::error('Caregiver alert failed', ['channel' => $channel, 'caregiver_id' => $caregiver->id, 'error' => $e->getMessage()]);
            }
        }

        return $sent;
    }

    /** @return string[] */
    public function channels(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) config('services.caregiver_alerts.channels')))));
    }

    /** Indian 10-digit numbers get the 91 country code. */
    private function phone(?string $number): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $number);
        if (strlen($digits) === 10) {
            return '91'.$digits;
        }

        return strlen($digits) >= 11 ? $digits : null;
    }

    private function whatsApp(string $phone, array $vars): bool
    {
        $c = config('services.caregiver_alerts.whatsapp');
        if (empty($c['token']) || empty($c['phone_number_id']) || empty($c['template'])) {
            return false;
        }

        $res = Http::withToken($c['token'])->timeout(10)->post(
            "https://graph.facebook.com/{$c['version']}/{$c['phone_number_id']}/messages",
            [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'template',
                'template' => [
                    'name' => $c['template'],
                    'language' => ['code' => $c['language']],
                    'components' => [[
                        'type' => 'body',
                        'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $vars),
                    ]],
                ],
            ]
        );

        if (!$res->successful()) {
            Log::warning('WhatsApp missed-dose alert refused', ['status' => $res->status(), 'body' => $res->body()]);
        }

        return $res->successful();
    }

    private function webhook(string $phone, string $patient, string $medicine, string $time, string $message): bool
    {
        $url = config('services.caregiver_alerts.webhook_url');
        if (!$url) {
            return false;
        }

        return Http::timeout(10)->post($url, [
            'event' => 'missed_dose',
            'phone' => $phone,
            'patient' => $patient,
            'medicine' => $medicine,
            'time' => $time,
            'message' => $message,
        ])->successful();
    }
}
