<?php

namespace App\Http\Controllers;

use App\Models\App;
use Inertia\Inertia;

class DebugController extends Controller
{
    public function index(App $app)
    {
        return Inertia::render('Debug', [
            'app' => $app,
            'pusherConfig' => config('broadcasting.connections.pusher.client'),
        ]);
    }
}
