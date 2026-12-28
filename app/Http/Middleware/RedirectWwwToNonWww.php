<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RedirectWwwToNonWww
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $host = $request->header('host') ?: $request->getHost();
        $host = strtolower(explode(':', $host)[0]);

        $isWww = str_starts_with($host, 'www.');
        $isLocalHost = in_array($host, ['localhost', '127.0.0.1'], true) || str_ends_with($host, '.test');
        $needsHttps = app()->isProduction() && !$isLocalHost && !$request->isSecure();

        if ($isWww || $needsHttps) {
            $canonicalHost = $isWww ? substr($host, 4) : $host;
            $targetUrl = 'https://' . $canonicalHost . $request->getRequestUri();

            return redirect()->away($targetUrl, 301);
        }

        return $next($request);
    }
}
