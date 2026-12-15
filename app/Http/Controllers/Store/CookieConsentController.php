<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Actions\Analytics\AnalyticsIdentity;
use App\Support\Consent\CookieConsent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class CookieConsentController
{
    public function __invoke(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', Rule::in([
                'acknowledge',
                'accept_optional',
                'reject_optional',
                'save_preferences',
            ])],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['string'],
        ]);

        $optional = array_keys(CookieConsent::optionalCategories());
        $requested = array_values(array_intersect(
            $optional,
            array_values(array_filter((array) ($data['categories'] ?? []), 'is_string')),
        ));

        $accepted = match ($data['action']) {
            'accept_optional' => $optional,
            'reject_optional', 'acknowledge' => [],
            'save_preferences' => $requested,
        };

        $state = CookieConsent::buildState($accepted);
        $cookie = cookie(
            CookieConsent::cookieName(),
            json_encode($state, JSON_THROW_ON_ERROR),
            CookieConsent::lifetimeDays() * 24 * 60,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        );

        $response = $request->expectsJson()
            ? response()->json(['ok' => true, 'preferences' => $state])
            : redirect()->back(302, [], route('home'));

        $identity = app(AnalyticsIdentity::class)->preferenceCookie($request, $state);
        $response->withCookie($cookie);

        return $identity === null ? $response : $response->withCookie($identity);
    }
}
