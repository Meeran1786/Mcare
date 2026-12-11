<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Pharmacy;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Public SEO pages: llms.txt, sitemap, the React site's head tags, city and
 * area pages, pharmacy pages, the page for pharmacies, and the two free tools.
 */
class SeoController extends Controller
{
    /** React site with the right title, canonical and JSON-LD for the path. */
    public function spa(Request $request)
    {
        $html = file_get_contents(public_path('index.html'));

        return response(Seo::injectSpaHead($html, $request->path()))
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function llms()
    {
        $coverage = Seo::coverage();

        return response()
            ->view('site.seo.llms', ['coverage' => $coverage])
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap()
    {
        $urls = [
            ['/', 'weekly', '1.0'],
            ['/about', 'monthly', '0.8'],
            ['/services', 'monthly', '0.8'],
            ['/contact', 'monthly', '0.6'],
            ['/for-pharmacies', 'monthly', '0.9'],
            ['/medicine-delivery', 'weekly', '0.8'],
            ['/tools/medication-schedule', 'monthly', '0.8'],
            ['/tools/refill-calculator', 'monthly', '0.8'],
            ['/plans', 'monthly', '0.6'],
            ['/contact-us', 'yearly', '0.4'],
            ['/refund-policy', 'yearly', '0.3'],
            ['/shipping-policy', 'yearly', '0.3'],
        ];

        foreach (Page::query()->pluck('slug') as $slug) {
            $urls[] = ['/pages/'.$slug, 'yearly', '0.3'];
        }

        foreach (Seo::coverage() as $city) {
            $urls[] = ['/medicine-delivery/'.$city['slug'], 'weekly', '0.7'];
            foreach ($city['areas'] as $area) {
                $urls[] = ['/medicine-delivery/'.$city['slug'].'/'.$area['slug'], 'weekly', '0.7'];
            }
        }

        Pharmacy::query()->listedOnWebsite()->whereNotNull('slug')
            ->get(['slug', 'city', 'updated_at'])
            ->each(function ($p) use (&$urls) {
                $urls[] = ['/pharmacies/'.Seo::citySlug($p->city).'/'.$p->slug, 'weekly', '0.6', $p->updated_at];
            });

        return response()
            ->view('site.seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function forPharmacies()
    {
        return view('site.seo.for-pharmacies', ['coverage' => Seo::coverage()]);
    }

    public function cities()
    {
        return view('site.seo.cities', ['coverage' => Seo::coverage()]);
    }

    public function city(string $city)
    {
        $data = Seo::coverage()->get($city);
        abort_unless($data, 404);

        return view('site.seo.city', ['city' => $data]);
    }

    public function area(string $city, string $area)
    {
        $cityData = Seo::coverage()->get($city);
        $areaData = $cityData['areas'][$area] ?? null;
        abort_unless($areaData, 404);

        // Only pharmacies that opted in are named; the rest are just counted.
        $listed = Pharmacy::query()->listedOnWebsite()->serving()->get()
            ->filter(fn ($p) => Seo::citySlug($p->city) === $city && Str::slug((string) $p->area) === $area)
            ->values();

        return view('site.seo.area', [
            'city' => $cityData,
            'area' => $areaData,
            'listed' => $listed,
        ]);
    }

    public function pharmacy(string $city, string $slug)
    {
        $pharmacy = Pharmacy::query()->listedOnWebsite()->where('slug', $slug)->first();
        abort_unless($pharmacy, 404);

        $realCity = Seo::citySlug($pharmacy->city);
        if ($realCity !== $city) {
            return redirect('/pharmacies/'.$realCity.'/'.$pharmacy->slug, 301);
        }

        return view('site.seo.pharmacy', [
            'pharmacy' => $pharmacy,
            'citySlug' => $realCity,
            'areaSlug' => Str::slug((string) $pharmacy->area),
        ]);
    }

    public function medicationSchedule()
    {
        return view('site.seo.tool-schedule');
    }

    public function refillCalculator()
    {
        return view('site.seo.tool-refill');
    }
}
