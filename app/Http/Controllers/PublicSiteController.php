<?php

namespace App\Http\Controllers;

use App\Models\CustomerReview;
use App\Models\Service;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'services' => Service::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->limit(6)->get(),
            'reviews' => CustomerReview::query()->where('is_visible', true)->with('customer')->latest()->limit(3)->get(),
        ]);
    }

    public function service(Service $service): View
    {
        abort_unless($service->is_active, 404);

        return view('public.service', compact('service'));
    }

    public function howItWorks(): View
    {
        return view('public.how-it-works');
    }

    public function about(): View
    {
        return view('public.about');
    }
}
