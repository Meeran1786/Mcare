<?php

namespace App\Console\Commands;

use App\Support\Seo;
use Illuminate\Console\Command;

/**
 * Writes the home page head tags (title, canonical, JSON-LD) into
 * public/index.html. Apache serves that file for "/" without Laravel, so the
 * home page needs them baked in. Run after changing config/seo.php.
 */
class SeoRefreshIndex extends Command
{
    protected $signature = 'seo:refresh-index';

    protected $description = 'Write the home page SEO head tags into public/index.html';

    public function handle(): int
    {
        $file = public_path('index.html');
        $html = file_get_contents($file);
        if (!str_contains($html, Seo::SPA_START)) {
            $this->error('index.html has no '.Seo::SPA_START.' marker.');

            return self::FAILURE;
        }
        file_put_contents($file, Seo::injectSpaHead($html, '/'));
        $this->info('Updated public/index.html');

        return self::SUCCESS;
    }
}
