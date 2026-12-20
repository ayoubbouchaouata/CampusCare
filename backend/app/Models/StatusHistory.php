<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class StatusHistory extends Model {
    public $timestamps = false;
    protected $fillable = ['signalement_id','changed_by','old_status','new_status','comment','created_at'];
    protected $casts = ['created_at'=>'datetime'];
    public function signalement(): BelongsTo { return $this->belongsTo(Signalement::class); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class,'changed_by'); }
}