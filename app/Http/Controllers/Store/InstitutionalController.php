<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Actions\Settings\GetInstitutionalPageAction;
use App\Actions\Settings\Storefront\GetContactPageDataAction;
use App\Domain\Settings\Models\InstitutionalPage;
use Illuminate\Contracts\View\View;

final class InstitutionalController
{
    public function about(GetInstitutionalPageAction $action): View
    {
        return view('store.about', [
            'content' => config('storefront.about'),
            'page' => $action->execute(InstitutionalPage::KEY_ABOUT),
        ]);
    }

    public function exchanges(GetInstitutionalPageAction $action): View
    {
        return view('store.exchanges', [
            'page' => $action->execute(InstitutionalPage::KEY_EXCHANGES),
        ]);
    }

    public function privacy(GetInstitutionalPageAction $action): View
    {
        return view('store.privacy', [
            'page' => $action->execute(InstitutionalPage::KEY_PRIVACY),
        ]);
    }

    public function contact(GetContactPageDataAction $action): View
    {
        return view('store.contact', $action->execute());
    }
}
