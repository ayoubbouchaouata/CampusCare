<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\{Category,Service};
use Illuminate\Http\Request;
class ReferenceDataController extends Controller {
    public function categories() { return Category::where('is_active',true)->orderBy('name')->get(); }
    public function services() { return Service::where('is_active',true)->orderBy('name')->get(); }
    public function storeCategory(Request $request) {
        $d=$request->validate(['name'=>'required|string|max:120|unique:categories,name','description'=>'nullable|string']);
        $d['slug']=\Illuminate\Support\Str::slug($d['name']);
        return response()->json(Category::create($d),201);
    }
    public function storeService(Request $request) {
        $d=$request->validate(['name'=>'required|string|max:150|unique:services,name','code'=>'nullable|string|max:50|unique:services,code','description'=>'nullable|string','contact_email'=>'nullable|email','phone'=>'nullable|string|max:30']);
        return response()->json(Service::create($d),201);
    }
}