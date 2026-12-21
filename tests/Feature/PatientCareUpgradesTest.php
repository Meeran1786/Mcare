<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\Prescription;
use App\Models\PrescriptionFile;
use App\Models\PrescriptionPharmacy;
use App\Models\Reminder;
use App\Models\User;
use App\Services\FirebaseService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PatientCareUpgradesTest extends TestCase
{
    use RefreshDatabase;

    private const EVERY = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->app->instance(FirebaseService::class, new class extends FirebaseService {
            public function __construct() {}
            public function sendNotification($fcmToken, $title, $message, $extraData = [])
            {
                return true;
            }
        });
        $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
        foreach (['acos' => 'acos', 'cos' => 'cos', 'sin' => 'sin', 'radians' => 'deg2rad'] as $name => $fn) {
            $pdo->sqliteCreateFunction($name, $fn, 1);
        }
        $pdo->sqliteCreateFunction('LEAST', fn (...$a) => min($a));
        $pdo->sqliteCreateFunction('GREATEST', fn (...$a) => max($a));
        Carbon::setTestNow(Carbon::parse('2026-12-14 07:00', 'Asia/Kolkata')); // Monday
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function patient(string $mobile = '9000000701'): User
    {
        return User::create(['mobile_number' => $mobile, 'name' => 'Amma', 'role' => 'user']);
    }

    public function test_skipped_and_missed_doses_do_not_use_up_tablets(): void
    {
        $user = $this->patient();
        $id = $this->actingAs($user)->postJson('/api/reminders', [
            'time' => '08:00', 'days' => self::EVERY, 'timezone' => 'Asia/Kolkata',
            'medicine_name' => 'Amlodipine', 'pills_left' => 10,
        ])->assertOk()->json('data.id');

        Carbon::setTestNow(Carbon::parse('2026-12-17 09:00', 'Asia/Kolkata')); // 4 doses since
        $this->postJson('/api/doses', ['reminder_id' => $id, 'scheduled_for' => '2026-12-14 08:00', 'status' => 'taken'])->assertOk();
        $this->postJson('/api/doses', ['reminder_id' => $id, 'scheduled_for' => '2026-12-15 08:00', 'status' => 'skipped'])->assertOk();
        \App\Models\DoseLog::create(['user_id' => $user->id, 'reminder_id' => $id, 'scheduled_for' => '2026-12-16 08:00', 'status' => 'missed']);
        // 17th: no answer yet, counted as taken (old-app patients never tap).

        $this->getJson('/api/reminders')->assertJsonPath('data.0.pills_left', 8);
    }

    public function test_pill_photo_and_tag_are_saved_private_and_removable(): void
    {
        $user = $this->patient();
        $id = $this->actingAs($user)->postJson('/api/reminders', [
            'time' => '08:00', 'days' => self::EVERY, 'pill_color' => 'white', 'pill_shape' => 'round',
        ])->assertOk()->json('data.id');

        $this->postJson('/api/reminders', ['time' => '08:00', 'days' => ['Mon'], 'pill_color' => 'purple-ish'])->assertStatus(422);

        $url = $this->post("/api/reminders/{$id}/pill-photo", ['photo' => UploadedFile::fake()->image('strip.jpg')])
            ->assertOk()->json('data.pill_photo_url');
        $this->assertStringContainsString('/storage/reminders/pills/', $url);
        $this->assertStringContainsString('signature=', $url);
        $path = Reminder::find($id)->pill_photo;
        Storage::disk('local')->assertExists($path);

        $this->getJson('/api/reminders')
            ->assertJsonPath('data.0.pill_color', 'white')
            ->assertJsonPath('data.0.pill_shape', 'round');

        // Someone else cannot touch it.
        $this->actingAs($this->patient('9000000702'))->post("/api/reminders/{$id}/pill-photo", ['photo' => UploadedFile::fake()->image('x.jpg')])->assertNotFound();

        $this->actingAs($user)->deleteJson("/api/reminders/{$id}/pill-photo")->assertOk();
        Storage::disk('local')->assertMissing($path);
        $this->assertNull(Reminder::find($id)->pill_photo);
    }

    private function savedPrescription(User $user, array $over = []): Prescription
    {
        $p = Prescription::create(array_merge(['user_id' => $user->id, 'latitude' => 17.37, 'longitude' => 78.5, 'status' => 'sent'], $over));
        Storage::disk('local')->put('prescriptions/old.jpg', 'img');
        PrescriptionFile::create(['prescription_id' => $p->id, 'file_path' => 'prescriptions/old.jpg']);

        return $p;
    }

    public function test_vault_lists_names_and_reorders_without_new_photos(): void
    {
        $user = $this->patient();
        $vendor = User::create(['mobile_number' => '9200000701', 'role' => 'vendor', 'status' => 'active']);
        $pharmacy = Pharmacy::create([
            'user_id' => $vendor->id, 'owner_name' => 'O', 'pharmacy_name' => 'Shop', 'license_number' => 'L',
            'registration_number' => 'R', 'address_line' => '1', 'area' => 'Malakpet', 'city' => 'Hyderabad',
            'state' => 'Telangana', 'pincode' => '500024', 'latitude' => 17.37, 'longitude' => 78.5,
            'is_verified' => true, 'is_delivery_available' => true,
        ]);
        $p = $this->savedPrescription($user);

        $this->actingAs($user)->putJson("/api/user/prescription-vault/{$p->id}", ['title' => 'Dr Rao - BP', 'valid_until' => '2027-06-30'])->assertOk();
        $this->getJson('/api/user/prescription-vault')
            ->assertJsonPath('data.0.title', 'Dr Rao - BP')
            ->assertJsonPath('data.0.is_expired', false)
            ->assertJsonCount(1, 'data.0.file_urls');

        $res = $this->postJson('/api/prescriptions', [
            'reorder_of' => $p->id, 'mode' => 'single', 'pharmacy_id' => $pharmacy->id, 'latitude' => 17.37, 'longitude' => 78.5,
        ])->assertCreated();

        $new = Prescription::with('files')->find($res->json('prescription_id'));
        $this->assertSame($p->id, $new->reorder_of);
        $this->assertSame('Dr Rao - BP', $new->title);
        $this->assertCount(1, $new->files);
        $this->assertNotSame('prescriptions/old.jpg', $new->files[0]->file_path);
        Storage::disk('local')->assertExists($new->files[0]->file_path);
        $this->assertTrue(PrescriptionPharmacy::where('prescription_id', $new->id)->where('pharmacy_id', $pharmacy->id)->exists());

        // The repeat order is not listed as a second vault entry.
        $this->getJson('/api/user/prescription-vault')->assertJsonCount(1, 'data')->assertJsonPath('data.0.reorders', 1);
    }

    public function test_expired_or_someone_elses_prescription_cannot_be_reordered(): void
    {
        $user = $this->patient();
        $expired = $this->savedPrescription($user, ['valid_until' => '2026-12-01']);
        $this->actingAs($user)->postJson('/api/prescriptions', ['reorder_of' => $expired->id, 'mode' => 'nearby', 'latitude' => 1, 'longitude' => 1])
            ->assertStatus(422)->assertJsonPath('code', 'PRESCRIPTION_EXPIRED');

        $other = $this->savedPrescription($this->patient('9000000703'));
        $this->actingAs($user)->postJson('/api/prescriptions', ['reorder_of' => $other->id, 'mode' => 'nearby', 'latitude' => 1, 'longitude' => 1])
            ->assertNotFound();

        // A normal upload still needs photos.
        $this->postJson('/api/prescriptions', ['mode' => 'nearby', 'latitude' => 1, 'longitude' => 1])->assertStatus(422);
    }

    public function test_adherence_report_counts_each_dose(): void
    {
        $user = $this->patient();
        Carbon::setTestNow(Carbon::parse('2026-12-10 07:00', 'Asia/Kolkata'));
        $r = Reminder::create(['user_id' => $user->id, 'time' => '08:00', 'days' => self::EVERY, 'is_active' => true, 'medicine_name' => 'Metformin', 'timezone' => 'Asia/Kolkata']);
        Carbon::setTestNow(Carbon::parse('2026-12-14 09:00', 'Asia/Kolkata')); // doses on 10..14 = 5

        foreach (['2026-12-10 08:00' => 'taken', '2026-12-11 08:00' => 'taken', '2026-12-12 08:00' => 'skipped', '2026-12-13 08:00' => 'missed'] as $at => $status) {
            \App\Models\DoseLog::create(['user_id' => $user->id, 'reminder_id' => $r->id, 'scheduled_for' => $at, 'status' => $status]);
        }

        $this->actingAs($user)->getJson('/api/user/adherence-report?days=30')->assertOk()
            ->assertJsonPath('data.totals.scheduled', 5)
            ->assertJsonPath('data.totals.taken', 2)
            ->assertJsonPath('data.totals.skipped', 1)
            ->assertJsonPath('data.totals.missed', 1)
            ->assertJsonPath('data.totals.not_recorded', 1)
            ->assertJsonPath('data.totals.taken_percent', 40)
            ->assertJsonPath('data.medicines.0.medicine', 'Metformin');

        $this->getJson('/api/user/adherence-report?days=12')->assertStatus(422);
    }

    public function test_missed_dose_goes_to_whatsapp_only_when_switched_on(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'x']]])]);
        $patient = $this->patient();
        $son = User::create(['mobile_number' => '9000000799', 'name' => 'Ravi', 'role' => 'user']);
        $code = $this->actingAs($patient)->postJson('/api/caregivers/invite')->json('data.code');
        $this->actingAs($son)->postJson('/api/caregivers/accept', ['code' => $code])->assertOk();
        Reminder::create(['user_id' => $patient->id, 'time' => '08:00', 'days' => ['Mon'], 'is_active' => true, 'medicine_name' => 'Metformin', 'timezone' => 'Asia/Kolkata']);
        Carbon::setTestNow(Carbon::parse('2026-12-14 08:40', 'Asia/Kolkata'));

        $this->artisan('doses:check-missed --grace=30')->assertSuccessful();
        Http::assertNothingSent();

        \App\Models\DoseLog::query()->update(['caregivers_notified_at' => null]);
        config(['services.caregiver_alerts.channels' => 'whatsapp', 'services.caregiver_alerts.whatsapp.token' => 't', 'services.caregiver_alerts.whatsapp.phone_number_id' => '123']);
        $this->artisan('doses:check-missed --grace=30')->assertSuccessful();
        Http::assertSent(fn ($req) => str_contains($req->url(), '/123/messages')
            && $req['to'] === '919000000799'
            && $req['template']['components'][0]['parameters'][1]['text'] === 'Metformin');
    }
}
