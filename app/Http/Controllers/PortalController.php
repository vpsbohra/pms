<?php

namespace App\Http\Controllers;

use App\Models\Portal;
use Illuminate\Http\Request;
use App\Http\Requests\StorePortalRequest;
use App\Http\Requests\UpdatePortalRequest;
use App\Models\FreelancerProfile;
use Illuminate\Routing\Controller;

class PortalController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:Read Portal')->only(['index','show']);
        $this->middleware('permission:Create Portal')->only(['create','store']);
        $this->middleware('permission:Edit Portal')->only(['edit','update']);
        $this->middleware('permission:Delete Portal')->only(['destroy']);
    }
    
    public function index(Request $request)
    {
        $q = $request->string('q')->toString();
        $portals = Portal::query()
            ->when($q, fn($qry) => $qry->where('name','like',"%{$q}%"))
             ->where('status', 1)
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $query = $request->string('query')->toString();
        $profiles = FreelancerProfile::query()
            ->when($query, fn($qry) => $qry->where('name','like',"%{$query}%"))
             ->where('status', 1)
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('portals.index', compact('portals','q', 'profiles','query'));
    }

    public function create()
    {
        $portal = new Portal(['status' => true]); // default active
        return view('portals.create', compact('portal'));
    }

    public function store(StorePortalRequest $request)
    {
        Portal::create($request->validated());
        return redirect()->route('portals.index')->with('success', 'Portal created.');
    }

    public function show(Portal $portal)
    {
        return view('portals.show', compact('portal'));
    }

    public function edit(Portal $portal)
    {
        return view('portals.edit', compact('portal'));
    }

    public function update(UpdatePortalRequest $request, Portal $portal)
    {
        $portal->update($request->validated());
        return redirect()->route('portals.index')->with('success', 'Portal updated.');
    }

    public function destroy(Portal $portal)
    {
        $portal->delete();
        return redirect()->route('portals.index')->with('success', 'Portal deleted.');
    }
}
