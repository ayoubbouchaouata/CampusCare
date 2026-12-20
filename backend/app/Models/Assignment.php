<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Assignment extends Model {
    protected $fillable = ['signalement_id','service_id','agent_id','assigned_by','assigned_at','status','notes'];
    protected $casts = ['assigned_at'=>'datetime'];
    public function signalement(): BelongsTo { return $this->belongsTo(Signalement::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
    public function agent(): BelongsTo { return $this->belongsTo(User::class,'agent_id'); }
    public function assigner(): BelongsTo { return $this->belongsTo(User::class,'assigned_by'); }
    public function interventions(): HasMany { return $this->hasMany(Intervention::class); }
}