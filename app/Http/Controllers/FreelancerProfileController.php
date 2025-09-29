<?php

namespace App\Http\Controllers;

use App\Models\FreelancerProfile;
use Illuminate\Http\Request;
use App\Http\Requests\StoreProfileRequest;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Routing\Controller;

class FreelancerProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:Read Profile')->only(['index','show']);
        $this->middleware('permission:Create Profile')->only(['create','store']);
        $this->middleware('permission:Edit Profile')->only(['edit','update']);
        $this->middleware('permission:Delete Profile')->only(['destroy']);
    }
    
    public function index(Request $request)
    {
        $q = $request->string('q')->toString();
        $profiles = FreelancerProfile::query()
            ->when($q, fn($qry) => $qry->where('name','like',"%{$q}%"))
             ->where('status', 1)
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('profiles.index', compact('profiles','q'));
    }

    public function create()
    {
        $profile = new FreelancerProfile(['status' => true]); // default active
        return view('profiles.create', compact('profile'));
    }

    public function store(StoreProfileRequest $request)
    {
        FreelancerProfile::create($request->validated());
        return redirect()->route('portals.index')->with('success', 'Profile created.');
    }

    public function show(FreelancerProfile $profile)
    {
        return view('profiles.show', compact('profile'));
    }

    public function edit(FreelancerProfile $profile)
    {
        return view('profiles.edit', compact('profile'));
    }

    public function update(UpdateProfileRequest $request, FreelancerProfile $profile)
    {
        $profile->update($request->validated());
        return redirect()->route('portals.index')->with('success', 'Profile updated.');
    }

    public function destroy(FreelancerProfile $profile)
    {
        $profile->delete();
        return redirect()->route('portals.index')->with('success', 'Profile deleted.');
    }
}
