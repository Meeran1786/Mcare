<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Order;
use App\Models\Pharmacy;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function pharmacy(): Pharmacy
    {
        $vendor = User::create(['mobile_number' => '9200000001', 'role' => 'vendor', 'status' => 'active', 'name' => 'Ravi']);

        return Pharmacy::create([
            'user_id' => $vendor->id, 'owner_name' => 'Ravi', 'pharmacy_name' => 'Shop',
            'license_number' => 'LIC-1', 'license_file' => 'pharmacies/licenses/lic.jpg',
            'address_line' => '1 Main Road', 'area' => 'Center', 'city' => 'Hyderabad', 'state' => 'Telangana',
            'pincode' => '500001', 'latitude' => 17.38, 'longitude' => 78.48,
            'verification_status' => 'approved', 'is_verified' => true, 'is_delivery_available' => true,
        ]);
    }

    private function patientWithData(Pharmacy $pharmacy): array
    {
        $user = User::create(['mobile_number' => '9100000001', 'role' => 'user', 'status' => 'active', 'name' => 'Asha']);
        $address = Address::create(['user_id' => $user->id, 'name' => 'Asha', 'phone' => '9100000001', 'address_line' => 'Home',
            'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500024', 'latitude' => 17.3, 'longitude' => 78.5]);
        Reminder::create(['user_id' => $user->id, 'time' => '08:00', 'days' => ['Mon'], 'is_active' => true, 'medicine_name' => 'Metformin', 'timezone' => 'Asia/Kolkata']);

        Storage::disk('local')->put('prescriptions/rx.jpg', 'x');
        $rxId = DB::table('prescriptions')->insertGetId(['user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('prescription_files')->insert(['prescription_id' => $rxId, 'file_path' => 'prescriptions/rx.jpg', 'created_at' => now(), 'updated_at' => now()]);

        $order = Order::create(['user_id' => $user->id, 'pharmacy_id' => $pharmacy->id, 'prescription_id' => $rxId,
            'address_id' => $address->id, 'delivery_lat' => 17.3, 'delivery_lng' => 78.5, 'status' => 'delivered', 'total_amount' => 250]);

        return [$user, $order];
    }

    public function test_patient_deletes_account_in_the_app(): void
    {
        [$user, $order] = $this->patientWithData($this->pharmacy());
        Sanctum::actingAs($user);

        $this->deleteJson('/api/account')->assertOk()->assertJson(['success' => true]);

        $user->refresh();
        $this->assertSame('Deleted user', $user->name);
        $this->assertNotSame('9100000001', $user->mobile_number);
        $this->assertNotNull($user->account_deleted_at);
        $this->assertDatabaseCount('addresses', 0);
        $this->assertDatabaseCount('reminders', 0);
        $this->assertDatabaseCount('prescriptions', 0);
        $this->assertDatabaseCount('prescription_files', 0);
        Storage::disk('local')->assertMissing('prescriptions/rx.jpg');

        // The order stays as a tax record, with nothing that points to the person.
        $order->refresh();
        $this->assertSame('250.00', (string) $order->total_amount);
        $this->assertNull($order->prescription_id);
        $this->assertNull($order->address_id);

        // The same number can sign up again as a new account.
        $this->assertNull(User::where('mobile_number', '9100000001')->first());
    }

    public function test_pharmacy_deletion_hides_the_shop_and_removes_documents(): void
    {
        $pharmacy = $this->pharmacy();
        Storage::disk('local')->put('pharmacies/licenses/lic.jpg', 'x');
        Sanctum::actingAs($pharmacy->user);

        $this->postJson('/api/account/delete')->assertOk();

        $pharmacy->refresh();
        $this->assertFalse($pharmacy->is_verified);
        $this->assertFalse($pharmacy->is_delivery_available);
        $this->assertNull($pharmacy->owner_name);
        $this->assertNull($pharmacy->license_file);
        Storage::disk('local')->assertMissing('pharmacies/licenses/lic.jpg');
        $this->assertSame(0, $pharmacy->user->tokens()->count());
    }

    public function test_web_page_deletes_after_phone_code(): void
    {
        [$user] = $this->patientWithData($this->pharmacy());

        foreach (['/delete-account', '/account-deletion'] as $url) {
            $this->get($url)->assertOk()->assertSee('Mcare+ Partner')->assertSee('What we keep');
        }

        $this->postJson('/delete-account/send-otp', ['mobile_number' => '9999999999'])->assertStatus(404);

        // Not signed in yet: nothing is deleted.
        $this->post('/delete-account/confirm', ['confirm' => '1'])->assertRedirect('/delete-account');
        $this->assertSame('Asha', $user->fresh()->name);

        DB::table('otps')->insert(['mobile_number' => '9100000001', 'otp' => 4321,
            'expires_at' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now()]);
        $this->postJson('/delete-account/verify-otp', ['mobile_number' => '9100000001', 'otp' => '4321'])->assertOk();
        $this->get('/delete-account')->assertSee('Delete my account');

        $this->post('/delete-account/confirm', ['confirm' => '1'])->assertRedirect('/delete-account');
        $this->assertSame('Deleted user', $user->fresh()->name);
        $this->get('/delete-account')->assertSee('Your account has been deleted');
    }
}
