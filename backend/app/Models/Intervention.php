<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Intervention extends Model {
    protected $fillable = ['signalement_id','assignment_id','agent_id','diagnosis','description','action_taken','status','started_at','completed_at'];
    protected $casts = ['started_at'=>'datetime','completed_at'=>'datetime'];
    public function signalement(): BelongsTo { return $this->belongsTo(Signalement::class); }
    public function assignment(): BelongsTo { return $this->belongsTo(Assignment::class); }
    public function agent(): BelongsTo { return $this->belongsTo(User::class,'agent_id'); }
}