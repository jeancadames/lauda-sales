<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Status\SystemHealthService;
use Inertia\Inertia;
use Inertia\Response;

class PublicController extends Controller
{
    public function landing(): Response
    {
        return Inertia::render('public/Landing');
    }

    public function status(SystemHealthService $health): Response
    {
        return Inertia::render('public/Status', [
            'health' => $health->snapshot(),
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('public/Privacy');
    }

    public function terms(): Response
    {
        return Inertia::render('public/Terms');
    }

    public function docs(): Response
    {
        return Inertia::render('public/Docs');
    }
}
