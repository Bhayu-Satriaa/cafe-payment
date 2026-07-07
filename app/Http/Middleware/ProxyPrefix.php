<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class ProxyPrefix
{
    public function handle(Request $request, Closure $next)
    {
        $rootUrl = config('app.url');
        $proxyPath = parse_url($rootUrl, PHP_URL_PATH);

        if ($proxyPath && $proxyPath !== '/') {
            $proxyPath = rtrim($proxyPath, '/');
            if (str_starts_with($request->getRequestUri(), $proxyPath)) {
                $ref = new \ReflectionClass($request);
                
                $baseUrlProp = $ref->getProperty('baseUrl');
                $baseUrlProp->setAccessible(true);
                $baseUrlProp->setValue($request, $proxyPath);

                $basePathProp = $ref->getProperty('basePath');
                $basePathProp->setAccessible(true);
                $basePathProp->setValue($request, $proxyPath);

                $pathInfoProp = $ref->getProperty('pathInfo');
                $pathInfoProp->setAccessible(true);
                $pathInfoProp->setValue($request, null);
            }
        }

        $scheme = $request->getScheme();
        URL::forceRootUrl($rootUrl);
        URL::forceScheme($scheme);

        return $next($request);
    }
}
