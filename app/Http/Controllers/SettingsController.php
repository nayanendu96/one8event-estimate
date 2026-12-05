<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class SettingsController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $tabs = [
            'users.manage' => 'users.index',
            'parties.manage' => 'parties.index',
            'vendors.manage' => 'vendors.index',
            'items.manage' => 'items.index',
        ];

        foreach ($tabs as $permission => $route) {
            if ($user && $user->allows($permission)) {
                return redirect()->route($route);
            }
        }

        abort(403, 'Your role does not include any settings.');
    }
}
