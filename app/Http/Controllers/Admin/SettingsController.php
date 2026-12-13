<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Rate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/settings', ['rate' => Rate::perKwh()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rate' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ]);

        Rate::set((float) $data['rate']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Electricity rate updated.']);

        return back();
    }
}
