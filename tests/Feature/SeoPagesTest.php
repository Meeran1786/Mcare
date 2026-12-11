<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoPagesTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function pharmacy(array $over = []): Pharmacy
    {
        $this->n++;
        $vendor = User::create(['mobile_number' => '92000000'.str_pad((string) $this->n, 2, '0', STR_PAD_LEFT), 'role' => 'vendor', 'status' => 'active']);

        return Pharmacy::create(array_merge([
            'user_id' => $vendor->id,
            'owner_name' => 'Owner',
            'pharmacy_name' => 'Sri Sai Medicals',
            'license_number' => 'LIC-'.$this->n,
            'registration_number' => 'REG-'.$this->n,
            'address_line' => '1 Main Road',
            'area' => 'Malakpet',
            'city' => 'Hyderabad',
            'state' => 'Telangana',
            'pincode' => '500024',
            'latitude' => 17.37,
            'longitude' => 78.5,
            'opening_time' => '09:00:00',
            'closing_time' => '22:00:00',
            'verification_status' => 'approved',
            'is_verified' => true,
            'is_delivery_available' => true,
        ], $over));
    }

    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertNotEmpty($m[1], 'no JSON-LD on page');
        $types = [];
        foreach ($m[1] as $block) {
            $data = json_decode($block, true);
            $this->assertIsArray($data, 'JSON-LD is not valid JSON');
            foreach ($data['@graph'] as $node) {
                $types[] = $node['@type'];
            }
        }

        return $types;
    }

    public function test_react_pages_get_their_own_head_and_body_is_untouched(): void
    {
        $original = file_get_contents(public_path('index.html'));
        $body = substr($original, strpos($original, '<body>'));

        $res = $this->get('/about')->assertOk();
        $html = $res->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="https://maqsusi.care/about" />', $html);
        $this->assertStringContainsString('<title>About Mcare+', $html);
        $this->assertStringContainsString('index, follow', $html);
        $this->assertStringContainsString($body, $html);
        $this->assertStringContainsString('/assets/index-BQcnJykd.js', $html);
        $this->assertContains('Organization', $this->jsonLd($html));

        // Signed-in screens are not indexed.
        $this->assertStringContainsString('noindex', $this->get('/dashboard')->getContent());
    }

    public function test_home_index_html_carries_org_and_both_apps(): void
    {
        $types = $this->jsonLd(file_get_contents(public_path('index.html')));
        $this->assertContains('Organization', $types);
        $this->assertContains('MedicalBusiness', $types);
        $this->assertSame(2, count(array_keys($types, 'MobileApplication')));
    }

    public function test_llms_txt_and_sitemap(): void
    {
        $this->pharmacy(['show_on_website' => true]);

        $llms = $this->get('/llms.txt')->assertOk();
        $this->assertStringStartsWith('text/plain', $llms->headers->get('Content-Type'));
        $this->assertStringContainsString('# Mcare+', $llms->getContent());
        $this->assertStringContainsString('Hyderabad', $llms->getContent());

        $map = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringStartsWith('application/xml', $map->headers->get('Content-Type'));
        $xml = simplexml_load_string($map->getContent());
        $this->assertNotFalse($xml);
        $locs = array_map('strval', $xml->xpath('//*[local-name()="loc"]'));
        $this->assertContains('https://maqsusi.care/medicine-delivery/hyderabad/malakpet', $locs);
        $this->assertContains('https://maqsusi.care/pharmacies/hyderabad/sri-sai-medicals-malakpet', $locs);
        $this->assertContains('https://maqsusi.care/for-pharmacies', $locs);
    }

    public function test_area_pages_exist_only_where_verified_pharmacies_deliver(): void
    {
        $this->get('/medicine-delivery/hyderabad/malakpet')->assertNotFound();

        $this->pharmacy(['city' => 'Hyd']); // alias of Hyderabad, not opted in
        $this->pharmacy(['area' => 'Dilsukhnagar', 'is_verified' => false]);

        $html = $this->get('/medicine-delivery/hyderabad/malakpet')->assertOk()->getContent();
        $this->assertStringContainsString('1 verified local pharmacy', $html);
        // Not opted in: counted, never named.
        $this->assertStringNotContainsString('Sri Sai Medicals', $html);
        $this->assertContains('FAQPage', $this->jsonLd($html));

        $this->get('/medicine-delivery/hyderabad/dilsukhnagar')->assertNotFound();
        $this->get('/medicine-delivery/hyderabad')->assertOk()->assertSee('Malakpet');
        $this->get('/medicine-delivery')->assertOk()->assertSee('Hyderabad');
    }

    public function test_pharmacy_page_needs_opt_in_and_verification(): void
    {
        $p = $this->pharmacy();
        $this->assertSame('sri-sai-medicals-malakpet', $p->slug);
        $this->get('/pharmacies/hyderabad/'.$p->slug)->assertNotFound();

        $p->update(['show_on_website' => true, 'service_pincodes' => ['500024', '500036']]);
        $html = $this->get('/pharmacies/hyderabad/'.$p->slug)->assertOk()->getContent();
        $this->assertContains('Pharmacy', $this->jsonLd($html));
        $this->assertStringContainsString('500036', $html);
        $this->assertStringNotContainsString('LIC-', $html);

        $this->get('/pharmacies/bengaluru/'.$p->slug)->assertRedirect('/pharmacies/hyderabad/'.$p->slug);

        $p->update(['is_verified' => false]);
        $this->get('/pharmacies/hyderabad/'.$p->slug)->assertNotFound();

        $this->assertSame('sri-sai-medicals-malakpet-2', $this->pharmacy()->slug);
    }

    public function test_static_seo_pages_render(): void
    {
        foreach (['/for-pharmacies', '/tools/medication-schedule', '/tools/refill-calculator'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('<link rel="canonical" href="https://maqsusi.care'.$path.'" />', $html);
            $this->assertContains('FAQPage', $this->jsonLd($html));
        }
    }

    public function test_reviewer_block_shows_only_when_set(): void
    {
        $this->get('/tools/refill-calculator')->assertDontSee('Medically reviewed by');

        config(['seo.reviewer' => ['name' => 'Test Pharmacist', 'credential' => 'B.Pharm', 'registration' => null, 'reviewed_on' => '2026-12-11']]);
        $this->get('/tools/refill-calculator')->assertSee('Medically reviewed by')->assertSee('B.Pharm');
    }

    public function test_insights_expose_website_counters_and_keep_old_keys(): void
    {
        $user = User::create(['mobile_number' => '9300000001', 'role' => 'user', 'status' => 'active']);
        Reminder::create(['user_id' => $user->id, 'time' => '08:00', 'days' => ['mon'], 'medicine_name' => 'X']);

        $this->getJson('/api/insights')->assertOk()
            ->assertJsonPath('languages', 12)
            ->assertJsonPath('reminders_set', 1)
            ->assertJsonStructure(['users', 'vendors', 'completed_orders', 'total_orders']);
    }

    public function test_no_fake_mailbox_on_site_pages(): void
    {
        config(['plans.business.email' => null]);
        $this->get('/contact-us')->assertOk()->assertDontSee('mailto:', false)->assertSee('wa.me/919391035778', false);
        $this->getJson('/api/site-content')->assertOk()->assertJsonPath('data.footer.contact.email', 'WhatsApp: +91 93910 35778');
    }
}
