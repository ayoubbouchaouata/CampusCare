<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class User extends Authenticatable {
    use HasApiTokens, HasFactory, Notifiable;
    protected $fillable = ['name','email','password','role_id','service_id','phone','student_number','is_active'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','is_active'=>'boolean']; }
    public function role(): BelongsTo { return $this->belongsTo(Role::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
    public function signalements(): HasMany { return $this->hasMany(Signalement::class); }
    public function validatedSignalements(): HasMany { return $this->hasMany(Signalement::class,'validated_by'); }
    public function uploadedAttachments(): HasMany { return $this->hasMany(Attachment::class,'uploaded_by'); }
    public function assignmentsAsAgent(): HasMany { return $this->hasMany(Assignment::class,'agent_id'); }
    public function assignmentsMade(): HasMany { return $this->hasMany(Assignment::class,'assigned_by'); }
    public function interventions(): HasMany { return $this->hasMany(Intervention::class,'agent_id'); }
    public function statusChanges(): HasMany { return $this->hasMany(StatusHistory::class,'changed_by'); }
    public function campusNotifications(): HasMany { return $this->hasMany(Notification::class); }
    public function hasRole(string ...$roles): bool { return in_array($this->role?->slug, $roles, true); }
}