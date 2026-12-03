<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

abstract class AdminController extends Controller
{
    protected function ensureAdmin(): void
    {
        $user = auth()->user();

        abort_unless($user && ($user->is_admin || $user->hasRole('admin')), 403);
    }
}
