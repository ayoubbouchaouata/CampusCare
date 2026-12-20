<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Service extends Model {
    protected $fillable = ['name','code','description','contact_email','phone','is_active'];
    protected $casts = ['is_active'=>'boolean'];
    public function users(): HasMany { return $this->hasMany(User::class); }
    public function signalements(): HasMany { return $this->hasMany(Signalement::class); }
    public function assignments(): HasMany { return $this->hasMany(Assignment::class); }
}