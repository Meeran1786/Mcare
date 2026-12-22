<?php

namespace App\Services;

use App\Models\User;
use App\Support\PrivateFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes a patient or pharmacy account, as Google Play's account deletion
 * policy requires (in the app and on maqsusi.care/delete-account).
 *
 * Personal data, uploads and app data are removed straight away. Orders and
 * plan payments are kept as business and tax records, but the user row is
 * emptied ("Deleted user", no phone number), so nothing in them still points
 * to a person. The same phone number can sign up again as a new account.
 */
class AccountDeletionService
{
    /** Tables whose rows belong only to the user (column user_id). */
    private const USER_TABLES = [
        'user_profiles',
        'addresses',
        'reminders',
        'dose_logs',
        'notification_receivers',
        'device_tokens',
        'patients',
        'help_requests',
        'subscriptions',
        'sessions',
    ];

    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $this->deleteFiles($user);

            foreach (self::USER_TABLES as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'user_id')) {
                    DB::table($table)->where('user_id', $user->id)->delete();
                }
            }

            if (Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'user_id')) {
                DB::table('notifications')->where('user_id', $user->id)->delete();
            }

            if (Schema::hasTable('caregiver_links')) {
                DB::table('caregiver_links')
                    ->where('patient_id', $user->id)
                    ->orWhere('caregiver_id', $user->id)
                    ->delete();
            }

            // Prescriptions are medical records: remove them. Orders keep a null prescription_id.
            DB::table('prescriptions')->where('user_id', $user->id)->get(['id'])->each(function ($p) {
                DB::table('prescription_files')->where('prescription_id', $p->id)->delete();
                DB::table('prescription_pharmacies')->where('prescription_id', $p->id)->delete();
            });
            DB::table('prescriptions')->where('user_id', $user->id)->delete();

            if ($user->role === 'vendor') {
                $this->closePharmacy($user);
            }

            $user->tokens()->delete();

            $user->forceFill([
                'name' => 'Deleted user',
                'email' => null,
                'mobile_number' => $this->freedNumber($user),
                'status' => 'blocked',
                'fcm_token' => null,
                'account_deleted_at' => now(),
            ])->save();
        });
    }

    private function deleteFiles(User $user): void
    {
        $prescriptionIds = DB::table('prescriptions')->where('user_id', $user->id)->pluck('id');
        DB::table('prescription_files')->whereIn('prescription_id', $prescriptionIds)
            ->pluck('file_path')->each(fn ($path) => PrivateFiles::delete($path));

        if (Schema::hasColumn('reminders', 'pill_photo')) {
            DB::table('reminders')->where('user_id', $user->id)
                ->pluck('pill_photo')->each(fn ($path) => PrivateFiles::delete($path));
        }

        if (Schema::hasColumn('orders', 'delivery_photo')) {
            DB::table('orders')->where('user_id', $user->id)->whereNotNull('delivery_photo')
                ->pluck('delivery_photo')->each(fn ($path) => PrivateFiles::delete($path));
            DB::table('orders')->where('user_id', $user->id)->update(['delivery_photo' => null]);
        }
    }

    /**
     * The shop disappears from the apps and the website. Its name and area stay
     * on past orders so patients' order history still makes sense.
     */
    private function closePharmacy(User $user): void
    {
        $pharmacy = $user->pharmacy;
        if (!$pharmacy) {
            return;
        }

        foreach ($pharmacy->files as $file) {
            $file->deleteWithFile();
        }

        PrivateFiles::delete($pharmacy->license_file);
        PrivateFiles::delete($pharmacy->gst_file);
        if ($pharmacy->pharmacy_photo) {
            Storage::disk('public')->delete($pharmacy->pharmacy_photo);
        }

        if (Schema::hasTable('pharmacy_medicines')) {
            DB::table('pharmacy_medicines')->where('pharmacy_id', $pharmacy->id)->delete();
        }
        DB::table('prescription_pharmacies')->where('pharmacy_id', $pharmacy->id)
            ->whereIn('status', ['sent', 'viewed'])->delete();

        $pharmacy->forceFill([
            'owner_name' => null,
            'pharmacy_photo' => null,
            'license_file' => null,
            'gst_file' => null,
            'is_verified' => false,
            'is_delivery_available' => false,
            'show_on_website' => false,
            'verification_status' => 'rejected',
            'rejection_reason' => 'Account deleted by the owner',
        ])->save();
    }

    /** mobile_number is unique and may be NOT NULL on older databases. */
    private function freedNumber(User $user): ?string
    {
        $column = collect(Schema::getColumns('users'))->firstWhere('name', 'mobile_number');

        return ($column['nullable'] ?? false) ? null : 'del'.$user->id;
    }
}
