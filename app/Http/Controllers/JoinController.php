<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\LandingPage\PageResource;
use App\Models\LandingPage\Page;
use Illuminate\Contracts\View\View;

class JoinController
{
    public function about_us(): view
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.aboutUs', compact('page'));
    }
    public function joinAsDriver(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->orWhere('id', '2')->get())->toJson());
        return view('layouts.landing.custom.joinAsDriver', compact('page'));
    }

    public function joinAsInvestor(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->orWhere('id', '4')->get())->toJson());
        return view('layouts.landing.custom.joinAsInvestor', compact('page'));
    }

    public function joinAsPartner(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->orWhere('id', '3')->get())->toJson());
        return view('layouts.landing.custom.joinAsPartner', compact('page'));
    }

    public function joinAsWorker(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->orWhere('id', '5')->get())->toJson());
        return view('layouts.landing.custom.joinAsWorker', compact('page'));
    }

    public function joinAsKaidhaService(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->orWhere('id', '6')->get())->toJson());
        return view('layouts.landing.custom.joinAsKaidhaService', compact('page'));
    }
    public function privacy_policy(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.privacy-policy', compact('page'));
    }
    public function refund_policy(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.refund-policy', compact('page'));
    }
    public function cancelation_policy(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.cancelation-policy', compact('page'));
    }
    public function shipping_policy(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.shipping-policy', compact('page'));
    }
    public function terms_and_conditions(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.terms-and-conditions', compact('page'));
    }

    public function qaidha_terms(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.qaidha-terms', compact('page'));
    }

    public function jobs(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.emptyPage', compact('page'));
    }

    public function fqa(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.emptyPage', compact('page'));
    }

    public function islamic_sharia(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.islamic-sharia', compact('page'));
    }

    public function customer_declarations(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.emptyPage', compact('page'));
    }

    public function contact_us(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.emptyPage', compact('page'));
    }

    public function repoer_violations(): View
    {
        $page = json_decode(PageResource::make(Page::where('id', '1')->get())->toJson());
        return view('layouts.landing.custom.emptyPage', compact('page'));
    }
}
