<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use App\Models\User;
use App\Services\FirebaseService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PartnerToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $vendor;
    private User $patient;
    private Pharmacy $pharmacy;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->app->instance(FirebaseService::class, new class extends FirebaseService {
            public function __construct() {}
            public function sendNotification($fcmToken, $title, $message, $extraData = [])
            {
                return true;
            }
        });
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00', 'Asia/Kolkata'));

        $this->vendor = User::create(['mobile_number' => '9300000001', 'name' => 'Owner', 'role' => 'vendor', 'status' => 'active']);
        $this->patient = User::create(['mobile_number' => '9300000002', 'name' => 'Amma', 'role' => 'user', 'local_reminders' => true]);
        $this->pharmacy = Pharmacy::create([
            'user_id' => $this->vendor->id, 'owner_name' => 'Owner', 'pharmacy_name' => 'Shop', 'license_number' => 'L',
            'registration_number' => 'R', 'address_line' => '1', 'area' => 'Malakpet', 'city' => 'Hyderabad',
            'state' => 'Telangana', 'pincode' => '500024', 'latitude' => 17.37, 'longitude' => 78.5,
            'is_verified' => true, 'is_delivery_available' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function order(array $extra = []): Order
    {
        return Order::create(array_merge([
            'user_id' => $this->patient->id,
            'pharmacy_id' => $this->pharmacy->id,
            'status' => 'accepted',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
            'delivery_lat' => 17.37,
            'delivery_lng' => 78.5,
        ], $extra));
    }

    public function test_website_settings_are_saved_and_listed_only_when_verified(): void
    {
        $this->actingAs($this->vendor)->putJson('/api/vendor/pharmacy/website', [
            'show_on_website' => true,
            'delivery_radius_km' => 5,
            'service_pincodes' => ['500024', '500036', '500024'],
        ])->assertOk()->assertJsonPath('data.is_listed', true)->assertJsonPath('data.service_pincodes', ['500024', '500036']);

        $this->getJson('/api/vendor/pharmacy/details')
            ->assertJsonPath('data.pharmacy.show_on_website', true)
            ->assertJsonPath('data.pharmacy.delivery_radius_km', 5);

        $this->putJson('/api/vendor/pharmacy/website', ['show_on_website' => true, 'service_pincodes' => ['5000']])
            ->assertStatus(422);
    }

    public function test_pharmacy_ticks_medicines_and_sees_common_ones(): void
    {
        $common = Medicine::create(['name' => 'Paracetamol', 'strength' => '500 mg', 'is_common' => true]);
        $insulin = Medicine::create(['name' => 'Insulin glargine', 'strength' => '100 IU/ml', 'needs_cold_chain' => true]);

        $this->actingAs($this->vendor)->getJson('/api/vendor/medicines')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $common->id)->assertJsonPath('data.0.in_stock', false);

        $this->putJson("/api/vendor/medicines/{$insulin->id}", ['in_stock' => true, 'price' => 650, 'expiry_date' => '2027-01-10'])->assertOk();

        $this->getJson('/api/vendor/medicines')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $insulin->id)
            ->assertJsonPath('data.0.in_stock', true)
            ->assertJsonPath('data.0.expires_soon', true)
            ->assertJsonPath('data.0.needs_cold_chain', true)
            ->assertJsonPath('summary.stocked', 1);

        $this->getJson('/api/vendor/medicines?q=insu')->assertJsonCount(1, 'data');

        // Adding a name that exists (any case) ticks it instead of making a copy.
        $this->postJson('/api/vendor/medicines', ['name' => 'paracetamol', 'strength' => '500 MG'])->assertCreated()->assertJsonPath('data.id', $common->id);
        $this->postJson('/api/vendor/medicines', ['name' => 'Dolo', 'strength' => '650 mg'])->assertCreated();
        $this->assertSame(3, Medicine::count());
        $this->assertSame(3, PharmacyMedicine::where('pharmacy_id', $this->pharmacy->id)->count());

        $this->deleteJson("/api/vendor/medicines/{$insulin->id}")->assertOk();
        $this->assertSame(2, PharmacyMedicine::where('pharmacy_id', $this->pharmacy->id)->count());
    }

    public function test_expiry_alerts_go_out_at_30_and_7_days(): void
    {
        $m = Medicine::create(['name' => 'Metformin', 'strength' => '500 mg']);
        $other = Medicine::create(['name' => 'Amlodipine', 'strength' => '5 mg']);
        PharmacyMedicine::create(['pharmacy_id' => $this->pharmacy->id, 'medicine_id' => $m->id, 'is_available' => true, 'expiry_date' => now()->addDays(30)->toDateString()]);
        PharmacyMedicine::create(['pharmacy_id' => $this->pharmacy->id, 'medicine_id' => $other->id, 'is_available' => true, 'expiry_date' => now()->addDays(12)->toDateString()]);

        $this->artisan('medicines:expiry-alerts')->assertSuccessful();

        $note = Notification::where('user_id', $this->vendor->id)->sole();
        $this->assertStringContainsString('Metformin 500 mg', $note->body);
        $this->assertStringNotContainsString('Amlodipine', $note->body);
    }

    public function test_import_adds_and_updates_medicines(): void
    {
        $this->artisan('medicines:import', ['file' => base_path('database/data/medicines-starter.csv')])->assertSuccessful();
        $count = Medicine::count();
        $this->assertGreaterThan(10, $count);
        $this->assertTrue(Medicine::where('name', 'Insulin glargine')->value('needs_cold_chain'));

        $this->artisan('medicines:import', ['file' => base_path('database/data/medicines-starter.csv')])->assertSuccessful();
        $this->assertSame($count, Medicine::count());
    }

    public function test_quote_carries_substitutes_and_cold_chain(): void
    {
        $order = $this->order();

        $this->actingAs($this->vendor)->postJson("/api/vendor/orders/{$order->id}/quote", [
            'amount' => 420,
            'substitutes' => [
                ['prescribed' => ' Dolo 650 ', 'substitute' => 'Calpol 650'],
            ],
            'needs_cold_chain' => true,
        ])->assertOk()->assertJsonPath('data.substitutes.0.prescribed', 'Dolo 650')->assertJsonPath('data.needs_cold_chain', true);

        $this->assertStringContainsString('1 medicine is a substitute', Notification::where('user_id', $this->patient->id)->latest('id')->value('body'));

        // Older Partner apps send no substitutes: nothing changes for them.
        $plain = $this->order();
        $this->postJson("/api/vendor/orders/{$plain->id}/quote", ['amount' => 100])->assertOk()->assertJsonPath('data.substitutes', null);
    }

    public function test_delivery_needs_the_patients_code_or_a_photo(): void
    {
        $order = $this->order(['status' => 'ready_for_delivery', 'total_amount' => 200, 'delivery_date' => '2026-12-22', 'delivery_clock_time' => '18:00']);

        $this->actingAs($this->vendor)->putJson("/api/vendor/orders/{$order->id}/status", ['status' => 'out_for_delivery'])
            ->assertOk()->assertJsonMissingPath('data.delivery_otp');
        $code = $order->fresh()->delivery_otp;
        $this->assertMatchesRegularExpression('/^\d{4}$/', $code);

        $this->actingAs($this->patient)->getJson("/api/user/orders/{$order->id}/delivery-code")->assertJsonPath('data.code', $code);
        $this->actingAs($this->patient)->getJson("/api/orders/{$order->id}")->assertJsonMissingPath('data.delivery_otp');

        $wrong = $code === '1111' ? '2222' : '1111';
        $this->actingAs($this->vendor)->postJson("/api/vendor/orders/{$order->id}/deliver", ['otp' => $wrong])
            ->assertStatus(422)->assertJsonPath('code', 'WRONG_CODE');
        $this->postJson("/api/vendor/orders/{$order->id}/deliver", ['otp' => $code])->assertOk()->assertJsonPath('data.status', 'delivered');
        $this->assertSame('otp', $order->fresh()->delivery_proof);

        // The patient still confirms as before.
        $this->actingAs($this->patient)->postJson("/api/user/orders/{$order->id}/confirm")->assertOk();
    }

    public function test_photo_proof_and_wrong_code_limit(): void
    {
        $order = $this->order(['status' => 'out_for_delivery', 'delivery_otp' => '4321']);

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($this->vendor)->postJson("/api/vendor/orders/{$order->id}/deliver", ['otp' => '0000'])->assertStatus(422);
        }
        $this->postJson("/api/vendor/orders/{$order->id}/deliver", ['otp' => '4321'])->assertStatus(429);

        $this->post("/api/vendor/orders/{$order->id}/deliver", ['photo' => UploadedFile::fake()->image('handover.jpg')], ['Accept' => 'application/json'])
            ->assertOk();
        $fresh = $order->fresh();
        $this->assertSame('photo', $fresh->delivery_proof);
        Storage::disk('local')->assertExists($fresh->delivery_photo);
    }

    public function test_other_pharmacies_cannot_deliver_or_read_the_code(): void
    {
        $order = $this->order(['status' => 'out_for_delivery', 'delivery_otp' => '4321']);
        $stranger = User::create(['mobile_number' => '9300000009', 'role' => 'user']);

        $this->actingAs($stranger)->getJson("/api/user/orders/{$order->id}/delivery-code")->assertNotFound();
        $this->actingAs($stranger)->postJson("/api/vendor/orders/{$order->id}/deliver", ['otp' => '4321'])->assertNotFound();
    }
}
