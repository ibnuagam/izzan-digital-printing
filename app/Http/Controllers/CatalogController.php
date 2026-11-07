<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CatalogController extends Controller
{
    public function landing(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $query = Service::where('is_active', true);
        if ($q = trim($data['q'] ?? '')) $query->where('name', 'like', '%'.$q.'%');

        $services = Schema::hasTable('services') ? $query->orderBy('name')->limit(6)->get() : collect();
        return view('welcome', ['services' => $services, 'units' => MasterDataController::UNITS]);
    }

    public function index(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $query = Service::where('is_active', true);
        if ($q = trim($data['q'] ?? '')) {
            $query->where('name', 'like', '%'.$q.'%');
        }

        return view($request->routeIs('catalog') ? 'store-catalog' : 'catalog', ['services' => $query->orderBy('name')->paginate(9)->withQueryString(), 'units' => MasterDataController::UNITS]);
    }
}
