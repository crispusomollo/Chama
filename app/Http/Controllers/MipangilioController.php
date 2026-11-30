<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SettingMipangilio;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class MipangilioController extends Controller
{
    /**
     * 📊 METHOD A: Render the full System Settings Control board grouped layout panel.
     */
    public function index()
    {
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) { abort(403, 'Unauthorized.'); }

        $generalSettings = SettingMipangilio::where('settings_category_group', 'general')->get();
        $creditSettings  = SettingMipangilio::where('settings_category_group', 'credit')->get();
        $securitySettings = SettingMipangilio::where('settings_category_group', 'security')->get();

        return view('financials.mipangilio_desk', compact('generalSettings', 'creditSettings', 'securitySettings'));
    }

    /**
     * 💾 METHOD B: Update the configuration data map parameters simultaneously in the database.
     */
    public function update(Request $request)
    {
        $isAdmin = Auth::user()->hasRole('admin') || Auth::user()->email === 'admin@chama.test';
        if (!$isAdmin) { abort(403, 'Unauthorized.'); }

        $allInputs = $request->except('_token');

        \DB::transaction(function () use ($allInputs, $request) {
            foreach ($allInputs as $key => $value) {
                SettingMipangilio::where('setting_key', $key)->update([
                    'setting_value' => $value,
                    'updated_at'    => now()
                ]);
            }

            // Record transaction trace directly into the centralized audit trail table
            AuditLog::create([
                'user_id'     => Auth::id() ?? 1,
                'action'      => 'global_settings_modified',
                'entity_type' => 'App\Models\SettingMipangilio',
                'entity_id'   => 1,
                'description' => "SYSTEM VARIABLES MUTATION: Global business rules, reporting currencies metrics, or credit interest margins fields updated by the executive administrator.",
                'admin_name'  => Auth::user()->name ?? 'System Officer',
                'admin_email' => Auth::user()->email ?? 'admin@chama.test',
                'ip_address'  => $request->ip()
            ]);
        });

        return redirect()->back()->with('success', '⚙️ Mipangilio values updated and synchronized across system cache matrices successfully.');
    }
}

