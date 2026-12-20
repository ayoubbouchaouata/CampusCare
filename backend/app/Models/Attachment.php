<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Attachment extends Model {
    protected $fillable = ['signalement_id','uploaded_by','disk','file_path','original_name','mime_type','size_bytes'];
    public function signalement(): BelongsTo { return $this->belongsTo(Signalement::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class,'uploaded_by'); }
}