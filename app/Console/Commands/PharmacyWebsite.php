<?php

namespace App\Console\Commands;

use App\Models\Pharmacy;
use App\Support\Seo;
use Illuminate\Console\Command;

/**
 * Switch a pharmacy's public page on maqsusi.care on or off, with the owner's
 * agreement. The partner app will get its own switch for this later.
 */
class PharmacyWebsite extends Command
{
    protected $signature = 'pharmacies:website {id : Pharmacy id} {--off : Hide the page}';

    protected $description = 'Show or hide a verified pharmacy page on the website';

    public function handle(): int
    {
        $pharmacy = Pharmacy::find($this->argument('id'));
        if (!$pharmacy) {
            $this->error('No pharmacy with that id.');

            return self::FAILURE;
        }
        $pharmacy->show_on_website = !$this->option('off');
        $pharmacy->slug = $pharmacy->slug ?: Pharmacy::makeSlug($pharmacy);
        $pharmacy->save();

        $url = Seo::url('/pharmacies/'.Seo::citySlug($pharmacy->city).'/'.$pharmacy->slug);
        if (!$pharmacy->show_on_website) {
            $this->info("Hidden: {$url}");
        } elseif (!$pharmacy->is_verified) {
            $this->warn("Saved, but the page stays hidden until the pharmacy is verified: {$url}");
        } else {
            $this->info("Live: {$url}");
        }

        return self::SUCCESS;
    }
}
