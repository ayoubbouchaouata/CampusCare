<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReferenceDataController extends Controller
{
    public function categories()
    {
        return Category::where('is_active', true)->orderBy('name')->get();
    }

    public function services()
    {
        return Service::where('is_active', true)->orderBy('name')->get();
    }

    public function agents()
    {
        return User::query()
            ->with('service:id,name')
            ->whereHas('role', fn ($query) => $query->where('slug', 'technical_agent'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'service_id']);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120|unique:categories,name',
            'description' => 'nullable|string',
        ]);
        $data['slug'] = Str::slug($data['name']);

        return response()->json(Category::create($data), 201);
    }

    public function storeService(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150|unique:services,name',
            'code' => 'nullable|string|max:50|unique:services,code',
            'description' => 'nullable|string',
            'contact_email' => 'nullable|email',
            'phone' => 'nullable|string|max:30',
        ]);

        return response()->json(Service::create($data), 201);
    }
}
