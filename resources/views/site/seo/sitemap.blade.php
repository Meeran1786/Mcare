{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach($urls as $u)
    <url>
        <loc>{{ \App\Support\Seo::url($u[0]) }}</loc>
@if(!empty($u[3]))
        <lastmod>{{ $u[3]->toDateString() }}</lastmod>
@endif
        <changefreq>{{ $u[1] }}</changefreq>
        <priority>{{ $u[2] }}</priority>
    </url>
@endforeach
</urlset>
