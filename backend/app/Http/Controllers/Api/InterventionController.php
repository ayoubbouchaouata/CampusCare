<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\{Assignment,Intervention,Signalement,StatusHistory,Notification};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class InterventionController extends Controller {
    public function myAssignments(Request $request) {
        return Assignment::with(['signalement.category','signalement.attachments','service'])->where('agent_id',$request->user()->id)->where('status','active')->latest()->paginate(15);
    }
    public function store(Request $request, Signalement $signalement) {
        abort_unless($request->user()->hasRole('technical_agent'),403);
        $assignment=Assignment::where('signalement_id',$signalement->id)->where('agent_id',$request->user()->id)->where('status','active')->firstOrFail();
        $d=$request->validate(['diagnosis'=>'nullable|string','description'=>'required|string','action_taken'=>'nullable|string','status'=>'required|in:started,in_progress,completed,blocked']);
        $intervention=DB::transaction(function() use($request,$signalement,$assignment,$d) {
            $i=Intervention::create([...$d,'signalement_id'=>$signalement->id,'assignment_id'=>$assignment->id,'agent_id'=>$request->user()->id,'started_at'=>now(),'completed_at'=>$d['status']==='completed'?now():null]);
            $newStatus=$d['status']==='completed'?'resolved':($d['status']==='blocked'?'in_progress':'in_progress');
            $old=$signalement->status;
            $signalement->update(['status'=>$newStatus,'resolved_at'=>$newStatus==='resolved'?now():null]);
            if($d['status']==='completed') $assignment->update(['status'=>'completed']);
            StatusHistory::create(['signalement_id'=>$signalement->id,'changed_by'=>$request->user()->id,'old_status'=>$old,'new_status'=>$newStatus,'comment'=>$d['description'],'created_at'=>now()]);
            Notification::create(['user_id'=>$signalement->user_id,'signalement_id'=>$signalement->id,'title'=>'Avancement de votre signalement','message'=>'Le statut de votre demande est maintenant '.$newStatus.'.','type'=>'status']);
            return $i;
        });
        return response()->json($intervention->load('agent'),201);
    }
}