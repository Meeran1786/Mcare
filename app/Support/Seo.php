<?php

namespace App\Support;

use App\Models\Pharmacy;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Brand facts, structured data (JSON-LD) and the list of cities and areas
 * that have verified partner pharmacies. Used by the website pages,
 * llms.txt and the sitemap.
 */
class Seo
{
    public static function url(string $path = '/'): string
    {
        return config('seo.site_url').($path === '/' ? '/' : '/'.ltrim($path, '/'));
    }

    /** One URL name per city, so "Hyd" and "Hyderabad " land on the same page. */
    public static function citySlug(?string $city): string
    {
        $slug = Str::slug((string) $city);

        return config('seo.city_aliases.'.$slug, $slug);
    }

    public static function cityName(string $slug): string
    {
        return Str::title(str_replace('-', ' ', $slug));
    }

    /**
     * Cities and areas where at least one verified pharmacy delivers.
     * Pages exist only for these, so no empty "we deliver here" pages.
     *
     * @return Collection<string, array{slug:string,name:string,pharmacies:int,areas:Collection}>
     */
    public static function coverage(): Collection
    {
        $rows = Pharmacy::query()->serving()->get(['id', 'city', 'area', 'state']);

        return $rows
            ->filter(fn ($p) => static::citySlug($p->city) !== '')
            ->groupBy(fn ($p) => static::citySlug($p->city))
            ->map(function (Collection $inCity, string $citySlug) {
                $areas = $inCity
                    ->filter(fn ($p) => Str::slug((string) $p->area) !== '')
                    ->groupBy(fn ($p) => Str::slug((string) $p->area))
                    ->map(fn (Collection $inArea, string $areaSlug) => [
                        'slug' => $areaSlug,
                        'name' => Str::title(trim($inArea->first()->area)),
                        'pharmacies' => $inArea->count(),
                    ])
                    ->sortBy('name');

                return [
                    'slug' => $citySlug,
                    'name' => static::cityName($citySlug),
                    'state' => trim((string) $inCity->first()->state),
                    'pharmacies' => $inCity->count(),
                    'areas' => $areas,
                ];
            })
            ->sortBy('name');
    }

    /* ------------------------------------------------------------------ */
    /* JSON-LD                                                             */
    /* ------------------------------------------------------------------ */

    public static function organization(): array
    {
        $address = config('seo.address');

        return [
            '@type' => 'Organization',
            '@id' => static::url('/#organization'),
            'name' => config('seo.brand'),
            'alternateName' => ['Mcare', 'Maqsusi Care'],
            'url' => static::url('/'),
            'logo' => static::url('/images/logo.png'),
            'description' => 'Mcare+ helps families manage medicines for elderly parents: reminders and spoken alarms in 12 Indian languages, missed-dose alerts for family, refill alerts, and prescription orders delivered by verified local pharmacies.',
            'contactPoint' => [[
                '@type' => 'ContactPoint',
                'telephone' => config('seo.phone_e164'),
                'contactType' => 'customer support',
                'areaServed' => 'IN',
                'availableLanguage' => array_values(config('seo.app_languages')),
            ]],
            'address' => static::postalAddress($address),
            'sameAs' => array_values(array_filter([
                config('seo.apps.patient.play_url'),
                config('seo.apps.partner.play_url'),
            ])),
        ];
    }

    public static function headquarters(): array
    {
        return [
            '@type' => 'MedicalBusiness',
            '@id' => static::url('/#headquarters'),
            'name' => config('seo.brand').' head office',
            'parentOrganization' => ['@id' => static::url('/#organization')],
            'url' => static::url('/'),
            'telephone' => config('seo.phone_e164'),
            'address' => static::postalAddress(config('seo.address')),
            'areaServed' => ['@type' => 'Country', 'name' => 'India'],
        ];
    }

    public static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => static::url('/#website'),
            'url' => static::url('/'),
            'name' => config('seo.brand'),
            'publisher' => ['@id' => static::url('/#organization')],
            'inLanguage' => 'en-IN',
        ];
    }

    /** MobileApplication entries for both apps. */
    public static function apps(): array
    {
        $out = [];
        foreach (['patient' => 'Medicine reminders, refill alerts and prescription orders for patients and their families.',
            'partner' => 'Order management app for pharmacies: receive prescriptions, send prices, and deliver.'] as $key => $about) {
            $app = config("seo.apps.$key");
            $out[] = array_filter([
                '@type' => 'MobileApplication',
                '@id' => static::url("/#app-$key"),
                'name' => $app['name'],
                'alternateName' => $app['alternate_name'] ?? null,
                'operatingSystem' => $app['app_store_url'] ? 'Android, iOS' : 'Android',
                'applicationCategory' => 'HealthApplication',
                'description' => $about,
                'installUrl' => $app['play_url'],
                'downloadUrl' => array_values(array_filter([$app['play_url'], $app['app_store_url']])),
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'INR'],
                'publisher' => ['@id' => static::url('/#organization')],
            ]);
        }

        return $out;
    }

    /** @param array<int, array{0:string,1:string}> $faqs question, answer */
    public static function faq(array $faqs): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($qa) => [
                '@type' => 'Question',
                'name' => $qa[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
            ], $faqs),
        ];
    }

    /** @param array<int, array{0:string,1:string}> $crumbs name, path */
    public static function breadcrumbs(array $crumbs): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($c, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $c[0],
                'item' => static::url($c[1]),
            ], $crumbs, array_keys($crumbs)),
        ];
    }

    public static function pharmacy(Pharmacy $p, string $path): array
    {
        $hours = null;
        if ($p->opening_time && $p->closing_time) {
            $hours = [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => substr((string) $p->opening_time, 0, 5),
                'closes' => substr((string) $p->closing_time, 0, 5),
            ];
        }

        return array_filter([
            '@type' => 'Pharmacy',
            '@id' => static::url($path.'#pharmacy'),
            'name' => $p->pharmacy_name,
            'url' => static::url($path),
            'image' => $p->photoUrls()[0] ?? null,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => trim($p->address_line.($p->landmark ? ', '.$p->landmark : '')),
                'addressLocality' => $p->area,
                'addressRegion' => $p->state,
                'postalCode' => $p->pincode,
                'addressCountry' => 'IN',
            ],
            'geo' => ($p->latitude && $p->longitude) ? [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $p->latitude,
                'longitude' => (float) $p->longitude,
            ] : null,
            'openingHoursSpecification' => $hours,
            'areaServed' => $p->service_pincodes ? array_map(fn ($pin) => ['@type' => 'PostalCodeSpecification', 'postalCode' => (string) $pin], $p->service_pincodes) : null,
            'memberOf' => ['@id' => static::url('/#organization')],
        ]);
    }

    /** The "Medically reviewed by" person, or null when none is set. */
    public static function reviewer(): ?array
    {
        $r = config('seo.reviewer');
        if (empty($r['name'])) {
            return null;
        }

        return $r;
    }

    public static function reviewerJsonLd(): ?array
    {
        $r = static::reviewer();
        if (!$r) {
            return null;
        }

        return array_filter([
            '@type' => 'Person',
            'name' => $r['name'],
            'jobTitle' => 'Pharmacist',
            'hasCredential' => $r['credential'] ? [
                '@type' => 'EducationalOccupationalCredential',
                'credentialCategory' => 'degree',
                'name' => $r['credential'],
            ] : null,
            'identifier' => $r['registration'] ?: null,
            'worksFor' => ['@id' => static::url('/#organization')],
        ]);
    }

    /** One <script type="application/ld+json"> holding all the given nodes. */
    public static function script(array $nodes): string
    {
        $graph = ['@context' => 'https://schema.org', '@graph' => array_values(array_filter($nodes))];

        return '<script type="application/ld+json">'
            .json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
            .'</script>';
    }

    /** Title, description, canonical, OpenGraph and Twitter tags. */
    public static function metaTags(string $title, string $description, string $path, bool $index = true): string
    {
        $e = fn ($v) => e($v);
        $url = static::url($path);
        $image = static::url('/images/logo.png');

        return implode("\n    ", [
            '<title>'.$e($title).'</title>',
            '<meta name="description" content="'.$e($description).'" />',
            '<link rel="canonical" href="'.$e($url).'" />',
            $index ? '<meta name="robots" content="index, follow" />' : '<meta name="robots" content="noindex, follow" />',
            '<meta property="og:type" content="website" />',
            '<meta property="og:site_name" content="Mcare+" />',
            '<meta property="og:locale" content="en_IN" />',
            '<meta property="og:title" content="'.$e($title).'" />',
            '<meta property="og:description" content="'.$e($description).'" />',
            '<meta property="og:url" content="'.$e($url).'" />',
            '<meta property="og:image" content="'.$e($image).'" />',
            '<meta name="twitter:card" content="summary" />',
            '<meta name="twitter:title" content="'.$e($title).'" />',
            '<meta name="twitter:description" content="'.$e($description).'" />',
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* React site head                                                     */
    /* ------------------------------------------------------------------ */

    public const SPA_START = '<!-- seo:start -->';
    public const SPA_END = '<!-- seo:end -->';

    /**
     * Head tags for a path the React site serves. Known pages get their own
     * title and canonical; signed-in screens (dashboard, login) get noindex.
     */
    public static function spaHead(string $path): string
    {
        $path = '/'.trim($path, '/');
        $pages = config('seo.spa_pages');
        $nodes = [static::organization()];

        if (isset($pages[$path])) {
            $meta = $pages[$path];
            $index = true;
            if ($path === '/') {
                $nodes = array_merge($nodes, [static::headquarters(), static::website()], static::apps());
            } else {
                $nodes[] = static::breadcrumbs([['Home', '/'], [$meta['title'], $path]]);
            }
        } elseif (preg_match('#^/pages/([a-z0-9-]+)$#', $path, $m)
            && ($page = \App\Models\Page::where('slug', $m[1])->first())) {
            $meta = [
                'title' => $page->title.' | Mcare+',
                'description' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $page->content))), 155, '...') ?: $page->title,
            ];
            $index = true;
        } else {
            $meta = $pages['/'];
            $index = false;
        }

        return static::metaTags($meta['title'], $meta['description'], $path, $index)
            ."\n    ".static::script($nodes);
    }

    /** Put the head block for a path into the React index.html. */
    public static function injectSpaHead(string $html, string $path): string
    {
        $start = strpos($html, self::SPA_START);
        $end = strpos($html, self::SPA_END);
        if ($start === false || $end === false) {
            return $html;
        }

        return substr($html, 0, $start + strlen(self::SPA_START))
            ."\n    ".static::spaHead($path)."\n    "
            .substr($html, $end);
    }

    private static function postalAddress(array $a): array
    {
        return [
            '@type' => 'PostalAddress',
            'streetAddress' => $a['street'],
            'addressLocality' => $a['locality'].', '.$a['city'],
            'addressRegion' => $a['region'],
            'postalCode' => $a['postal_code'],
            'addressCountry' => $a['country'],
        ];
    }
}
