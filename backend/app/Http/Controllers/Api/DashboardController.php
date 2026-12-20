<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Signalement;
use Illuminate\Support\Facades\DB;
class DashboardController extends Controller {
    public function summary() {
        return response()->json([
            'total'=>Signalement::count(),
            'by_status'=>Signalement::select('status',DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total','status'),
            'by_priority'=>Signalement::select('priority',DB::raw('COUNT(*) as total'))->groupBy('priority')->pluck('total','priority'),
            'by_category'=>Signalement::select('categories.name',DB::raw('COUNT(signalements.id) as total'))->join('categories','categories.id','=','signalements.category_id')->groupBy('categories.id','categories.name')->orderByDesc('total')->get(),
            'recent'=>Signalement::with(['category','user','service'])->latest()->limit(10)->get()
        ]);
    }
}