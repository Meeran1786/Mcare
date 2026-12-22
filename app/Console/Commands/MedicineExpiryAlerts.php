<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\PharmacyMedicine;
use App\Services\FirebaseService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Tells each pharmacy which of its listed medicines expire in 30 days, in
 * 7 days, or today. One message per pharmacy per day, on those days only.
 */
class MedicineExpiryAlerts extends Command
{
    protected $signature = 'medicines:expiry-alerts';
    protected $description = 'Warn pharmacies about medicines that are about to expire';

    private const WARN_DAYS = [30, 7, 0];

    public function handle(FirebaseService $firebase)
    {
        $dates = array_map(fn ($d) => now()->addDays($d)->toDateString(), self::WARN_DAYS);

        $rows = PharmacyMedicine::whereIn('expiry_date', $dates)
            ->where('is_available', true)
            ->with(['medicine', 'pharmacy.user'])
            ->get()
            ->groupBy('pharmacy_id');

        foreach ($rows as $items) {
            $vendor = $items->first()->pharmacy?->user;
            if (!$vendor) {
                continue;
            }

            $names = $items->map(fn ($r) => trim($r->medicine->name . ' ' . ($r->medicine->strength ?? '')))->unique()->values();
            $first = $names->take(3)->implode(', ');
            $more = $names->count() > 3 ? ' and ' . ($names->count() - 3) . ' more' : '';
            $title = 'Medicines expiring soon';
            $body = "{$first}{$more}: check the expiry dates in My medicines.";

            Notification::create([
                'user_id' => $vendor->id,
                'title' => $title,
                'body' => $body,
                'type' => 'medicine',
                'is_read' => false,
            ]);

            if ($vendor->fcm_token) {
                try {
                    $firebase->sendNotification($vendor->fcm_token, $title, $body, [
                        'type' => 'MEDICINE_EXPIRY',
                        'channel_id' => 'admin_channel_v2',
                        'sound' => 'app_push_sound',
                    ]);
                } catch (\Throwable $e) {
                    Log::error('Expiry push failed', ['user_id' => $vendor->id, 'error' => $e->getMessage()]);
                }
            }
        }

        $this->info('Pharmacies warned: ' . $rows->count());

        return self::SUCCESS;
    }
}
