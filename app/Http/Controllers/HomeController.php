<?php

namespace App\Http\Controllers;

use App\Models\RequestType;
use App\Support\TicketWizardState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private TicketWizardState $wizard) {}

    public function index(Request $request): View
    {
        $types = Schema::hasTable('request_types')
            ? RequestType::query()->active()->where('slug', '!=', RequestType::CALLBACK_SLUG)->get()
            : collect();

        return view('public.home', $this->wizard->for($request) + [
            'types' => $types,
            'source' => 'home',
            'variant' => 'premium',
        ]);
    }
}
