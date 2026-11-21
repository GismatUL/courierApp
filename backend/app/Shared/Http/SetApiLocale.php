<?php

namespace App\Shared\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** API language from Accept-Language: the website's AZ / RU / EN switcher, Azerbaijani by default. */
class SetApiLocale
{
    public const LOCALES = ['az', 'ru', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($request->getPreferredLanguage(self::LOCALES) ?? self::LOCALES[0]);

        return $next($request);
    }
}
