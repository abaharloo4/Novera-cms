<?php

declare(strict_types=1);

namespace App\Localization\Http;

use App\Localization\Domain\LocaleManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

final class SetLocaleMiddleware
{
    public function __construct(
        private readonly LocaleManager $locales,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $resolved = $this->locales->resolveFromPath($request->getPathInfo());
        $this->locales->setCurrent($resolved->code);

        App::setLocale($resolved->code);
        View::share('currentLocale', $resolved);
        View::share('textDirection', $resolved->direction);

        return $next($request);
    }
}
