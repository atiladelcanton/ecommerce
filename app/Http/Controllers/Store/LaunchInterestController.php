<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Actions\Catalog\RegisterLaunchInterestAction;
use App\Domain\Catalog\Models\LaunchInterest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class LaunchInterestController
{
    public function store(Request $request, string $slug, RegisterLaunchInterestAction $register): RedirectResponse
    {
        $register->execute($slug, $request->only(['name', 'email', 'interest']));

        return redirect()->to(route('store.product', $slug).'#avise-me')
            ->with('launch_interest_received', true);
    }

    public function cancellation(LaunchInterest $interest): Response
    {
        return response()->view('store.cancel-launch-interest', ['cancelled' => $interest->cancelled_at !== null])
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function cancel(LaunchInterest $interest): RedirectResponse
    {
        $interest->cancel();

        return redirect()->to(request()->fullUrl())->header('Cache-Control', 'no-store');
    }
}
