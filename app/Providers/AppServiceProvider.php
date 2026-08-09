<?php

namespace App\Providers;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Keep API responses as plain arrays/objects, consistent with the
        // rest of the API which doesn't use the {"data": ...} envelope.
        JsonResource::withoutWrapping();
    }
}
