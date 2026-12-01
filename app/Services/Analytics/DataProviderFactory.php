<?php

namespace App\Services\Analytics;

use App\Models\Website;

class DataProviderFactory
{
    public function for(Website $website): DataProvider
    {
        return $website->isDemo() ? new DemoDataProvider : new StoredDataProvider;
    }
}
