<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Signalement extends Model {
    protected $fillable = ['reference','user_id','category_id','service_id','validated_by','title','description','location','priority','status','validated_at','resolved_at','closed_at'];
    protected $casts = ['validated_at'=>'datetime','resolved_at'=>'datetime','closed_at'=>'datetime'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
    public function validator(): BelongsTo { return $this->belongsTo(User::class,'validated_by'); }
    public function attachments(): HasMany { return $this->hasMany(Attachment::class); }
    public function assignments(): HasMany { return $this->hasMany(Assignment::class); }
    public function interventions(): HasMany { return $this->hasMany(Intervention::class); }
    public function statusHistories(): HasMany { return $this->hasMany(StatusHistory::class); }
    public function notifications(): HasMany { return $this->hasMany(Notification::class); }
}