<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Lead;
use App\Enums\LeadStatus; // if you use the enum
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {   
        // return "i am here";
        // // Option A: render one view but show sections by permission in Blade
        $tz    = config('app.timezone', 'UTC');
        $start = Carbon::now($tz)->startOfDay()->utc();
        $end   = Carbon::now($tz)->endOfDay()->utc();

        $stats = [
            'today'         => Lead::whereBetween('created_at', [$start, $end])->count(),
            'total'         => Lead::count(),
            'converted'     => Lead::where('status', class_exists(LeadStatus::class) ? LeadStatus::CONVERTED->value     : 'converted')->count(),
            'not_converted' => Lead::where('status', class_exists(LeadStatus::class) ? LeadStatus::NOT_CONVERTED->value : 'not_converted')->count(),
        ];

        return view('dashboard', compact('stats'));

        // Option B: redirect based on role
        // if (Auth::user()->hasRole('admin')) return view('dashboards.admin');
        // if (Auth::user()->hasRole('manager')) return view('dashboards.manager');
        // return view('dashboards.user');
    }
}
