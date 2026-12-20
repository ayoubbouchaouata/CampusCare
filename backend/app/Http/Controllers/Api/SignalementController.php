<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\{Signalement,Category,Attachment,StatusHistory,Notification};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class SignalementController extends Controller {
    public function index(Request $request) {
        $q=Signalement::with(['category','service','attachments'])->latest();
        if (!$request->user()->hasRole('admin','manager')) $q->where('user_id',$request->user()->id);
        if ($request->filled('status')) $q->where('status',$request->string('status'));
        return $q->paginate(15);
    }
    public function store(Request $request) {
        $data=$request->validate([
            'category_id'=>'required|exists:categories,id','title'=>'required|string|max:180',
            'description'=>'required|string','location'=>'nullable|string|max:255',
            'photos'=>'sometimes|array|max:5','photos.*'=>'file|image|max:5120'
        ]);
        $signalement=DB::transaction(function() use($request,$data) {
            $s=Signalement::create([
                'reference'=>'CC-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'user_id'=>$request->user()->id,'category_id'=>$data['category_id'],
                'title'=>$data['title'],'description'=>$data['description'],
                'location'=>$data['location']??null,'status'=>'pending','priority'=>'normal'
            ]);
            StatusHistory::create(['signalement_id'=>$s->id,'changed_by'=>$request->user()->id,'old_status'=>null,'new_status'=>'pending','comment'=>'Création du signalement.','created_at'=>now()]);
            foreach($request->file('photos',[]) as $file) {
                $path=$file->store('signalements','public');
                Attachment::create(['signalement_id'=>$s->id,'uploaded_by'=>$request->user()->id,'disk'=>'public','file_path'=>$path,'original_name'=>$file->getClientOriginalName(),'mime_type'=>$file->getMimeType(),'size_bytes'=>$file->getSize()]);
            }
            return $s;
        });
        return response()->json($signalement->load('category','attachments'),201);
    }
    public function show(Request $request, Signalement $signalement) {
        abort_unless($request->user()->hasRole('admin','manager','technical_agent') || $signalement->user_id===$request->user()->id,403);
        return $signalement->load(['user','category','service','attachments','assignments.agent','interventions.agent','statusHistories.actor']);
    }
}