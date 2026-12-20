<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\{Signalement,Assignment,StatusHistory,Notification,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AdminSignalementController extends Controller {
    public function updateQualification(Request $request, Signalement $signalement) {
        $d=$request->validate(['priority'=>'required|in:low,normal,high,urgent','status'=>'required|in:to_qualify,validated,rejected','comment'=>'nullable|string']);
        DB::transaction(function() use($request,$signalement,$d) {
            $old=$signalement->status;
            $signalement->update(['priority'=>$d['priority'],'status'=>$d['status'],'validated_by'=>$request->user()->id,'validated_at'=>now()]);
            StatusHistory::create(['signalement_id'=>$signalement->id,'changed_by'=>$request->user()->id,'old_status'=>$old,'new_status'=>$d['status'],'comment'=>$d['comment']??null,'created_at'=>now()]);
            Notification::create(['user_id'=>$signalement->user_id,'signalement_id'=>$signalement->id,'title'=>'Mise à jour du signalement','message'=>'Votre signalement '.$signalement->reference.' a été '.$d['status'].'.','type'=>'status']);
        });
        return $signalement->fresh()->load('category','service');
    }
    public function assign(Request $request, Signalement $signalement) {
        $d=$request->validate(['service_id'=>'nullable|exists:services,id','agent_id'=>'nullable|exists:users,id','notes'=>'nullable|string']);
        if(empty($d['service_id']) && empty($d['agent_id'])) return response()->json(['message'=>'Choisissez un service ou un agent.'],422);
        if(!empty($d['agent_id'])) {
            $agent=User::with('role')->findOrFail($d['agent_id']);
            abort_unless($agent->hasRole('technical_agent'),422,'L’utilisateur choisi n’est pas un agent technique.');
        }
        $assignment=DB::transaction(function() use($request,$signalement,$d) {
            $a=Assignment::create(['signalement_id'=>$signalement->id,'service_id'=>$d['service_id']??null,'agent_id'=>$d['agent_id']??null,'assigned_by'=>$request->user()->id,'assigned_at'=>now(),'status'=>'active','notes'=>$d['notes']??null]);
            $old=$signalement->status;
            $signalement->update(['service_id'=>$d['service_id']??$signalement->service_id,'status'=>'assigned']);
            StatusHistory::create(['signalement_id'=>$signalement->id,'changed_by'=>$request->user()->id,'old_status'=>$old,'new_status'=>'assigned','comment'=>'Signalement affecté.','created_at'=>now()]);
            if($signalement->user_id) Notification::create(['user_id'=>$signalement->user_id,'signalement_id'=>$signalement->id,'title'=>'Signalement affecté','message'=>'Votre demande a été affectée au service concerné.','type'=>'assignment']);
            if(!empty($d['agent_id'])) Notification::create(['user_id'=>$d['agent_id'],'signalement_id'=>$signalement->id,'title'=>'Nouvelle affectation','message'=>'Un signalement vous a été affecté.','type'=>'assignment']);
            return $a;
        });
        return response()->json($assignment->load('service','agent'),201);
    }
}