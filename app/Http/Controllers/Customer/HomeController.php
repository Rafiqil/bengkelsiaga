<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $categories = ServiceCategory::orderBy('id')->get(['id', 'name']);

        $numbers = $request->session()->get('order_access', []);
        $myOrders = $numbers === []
            ? collect()
            : Order::with('vehicle')
                ->whereIn('order_number', $numbers)
                ->latest()
                ->limit(5)
                ->get();

        return view('public.home', compact('categories', 'myOrders'));
    }
}