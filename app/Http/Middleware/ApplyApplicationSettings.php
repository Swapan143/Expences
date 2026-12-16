<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class ApplyApplicationSettings
{
    /**
     * Use the saved application name for titles, the sidebar, and the login page.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Schema::hasTable('settings')) {
            $name = Setting::getValue('app_name');

            if (is_string($name) && trim($name) !== '') {
                config(['app.name' => $name]);
            }
        }

        return $next($request);
    }
}
