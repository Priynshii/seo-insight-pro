<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Website;
use Illuminate\Console\Command;

class CreateDemoSites extends Command
{
    protected $signature = 'app:create-demo-sites {email : Client ka email (client pehle se bana hona chahiye)}';

    protected $description = 'Ek client ke liye kuch demo websites banayein (sirf website entries, koi metrics save nahi hote)';

    private const SITES = [
        ['Northwind Shoes', 'https://northwind-shoes.example/'],
        ['Cafe Aroma', 'https://cafe-aroma.example/'],
        ['Learn Python Hub', 'https://learn-python-hub.example/'],
        ['CloudDesk Analytics', 'https://clouddesk-analytics.example/'],
    ];

    public function handle(): int
    {
        $client = User::where('email', strtolower((string) $this->argument('email')))->first();

        if (! $client || $client->role !== User::ROLE_CLIENT) {
            $this->error('Is email ka koi client account nahi mila.');

            return self::FAILURE;
        }

        foreach (self::SITES as [$name, $url]) {
            $site = $client->websites()->firstOrCreate(
                ['url' => $url],
                ['name' => $name, 'data_source' => Website::SOURCE_DEMO],
            );

            $this->line(($site->wasRecentlyCreated ? 'Banayi: ' : 'Pehle se hai: ').$site->name.' ('.$site->data_source.')');
        }

        $this->info('Done. Demo data database mein save nahi hota, sirf dashboard par simulate hota hai.');

        return self::SUCCESS;
    }
}
