<?php

namespace App\Console\Commands;

use App\Models\Shop;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SellerPackageExpiry extends Command
{
    protected $signature = 'seller:package_expiry';
    protected $description = 'Expire seller packages that have passed their validity date';

    public function handle()
    {
        $shops = Shop::whereNotNull('seller_package_id')
            ->whereNotNull('package_invalid_at')
            ->where('package_invalid_at', '<', Carbon::now()->format('Y-m-d'))
            ->get();

        foreach ($shops as $shop) {
            $shop->seller_package_id = null;
            $shop->package_invalid_at = null;
            $shop->save();
        }

        $this->info("Expired {$shops->count()} seller package(s).");
    }
}
