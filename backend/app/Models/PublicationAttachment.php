<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PublicationAttachment extends Model {
    protected $fillable = ['publication_id', 'path', 'original_name', 'mime_type', 'kind', 'size'];
    public function publication(): BelongsTo { return $this->belongsTo(Publication::class); }
}
