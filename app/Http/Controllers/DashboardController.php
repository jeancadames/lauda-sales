<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('Dashboard', [
            'stats' => [
                'products' => Product::count(),
                'customers' => Customer::count(),
                'suppliers' => Supplier::count(),
                'active_products' => Product::where('is_active', true)->count(),
            ],
        ]);
    }
}
