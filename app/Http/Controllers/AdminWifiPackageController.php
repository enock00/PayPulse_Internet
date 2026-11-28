<?php

namespace App\Http\Controllers;

use App\Models\WifiPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminWifiPackageController extends Controller
{
    /**
     * Display all Wi-Fi packages.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $packages = WifiPackage::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', function ($query) {
                $query->where('is_active', true);
            })
            ->when($status === 'inactive', function ($query) {
                $query->where('is_active', false);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.wifi-packages.index', compact(
            'packages',
            'search',
            'status'
        ));
    }

/**
 * Display the create package form.
 */
public function create()
{
    return view('admin.wifi-packages.create');
}

/**
 * Display the edit package form.
 */
public function edit(WifiPackage $wifiPackage)
{
    return view('admin.wifi-packages.edit', compact('wifiPackage'));
}

/**
 * Update an existing Wi-Fi package.
 */
public function update(Request $request, WifiPackage $wifiPackage)
{
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        'duration_minutes' => ['required', 'integer', 'min:1'],
        'speed_mbps' => ['nullable', 'integer', 'min:1'],
        'data_limit_mb' => ['nullable', 'integer', 'min:1'],
        'description' => ['nullable', 'string'],
        'sort_order' => ['nullable', 'integer', 'min:0'],
        'is_active' => ['nullable', 'boolean'],
    ]);

    $baseSlug = Str::slug($validated['name']);

    if ($baseSlug === '') {
        return back()
            ->withErrors([
                'name' => 'Please provide a name that can generate a valid slug.',
            ])
            ->withInput();
    }

    // Generate a unique slug, excluding the current package.
    $slug = $baseSlug;
    $counter = 1;

    while (
        WifiPackage::where('slug', $slug)
            ->where('id', '!=', $wifiPackage->id)
            ->exists()
    ) {
        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }

    $validated['slug'] = $slug;
    $validated['is_active'] = $request->boolean('is_active');
    $validated['sort_order'] = $validated['sort_order'] ?? 0;

    $wifiPackage->update($validated);

    return redirect()
        ->route('admin.wifi-packages.index')
        ->with('success', 'Wi-Fi package updated successfully.');
}


public function store(Request $request)
{
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        'duration_minutes' => ['required', 'integer', 'min:1'],
        'speed_mbps' => ['nullable', 'integer', 'min:1'],
        'data_limit_mb' => ['nullable', 'integer', 'min:1'],
        'description' => ['nullable', 'string'],
        'sort_order' => ['nullable', 'integer', 'min:0'],
        'is_active' => ['nullable', 'boolean'],
    ]);

    $baseSlug = Str::slug($validated['name']);

    if ($baseSlug === '') {
        return back()
            ->withErrors(['name' => 'Please provide a name that can generate a valid slug.'])
            ->withInput();
    }

    $slug = $baseSlug;
    $counter = 1;

    while (WifiPackage::where('slug', $slug)->exists()) {
        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }

    $validated['slug'] = $slug;
    $validated['is_active'] = $request->boolean('is_active');
    $validated['sort_order'] = $validated['sort_order'] ?? 0;

    WifiPackage::create($validated);

    return redirect()
        ->route('admin.wifi-packages.index')
        ->with('success', 'Wi-Fi package created successfully.');
}

}
