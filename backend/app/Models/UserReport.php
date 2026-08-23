<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserReport extends Model
{
    protected $fillable = ['reporter_id', 'reported_user_id', 'publication_id', 'comment_id', 'source', 'reason', 'status', 'resolved_by', 'resolution_note', 'resolved_at'];
    protected function casts(): array { return ['resolved_at' => 'datetime']; }
    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reporter_id'); }
    public function reportedUser(): BelongsTo { return $this->belongsTo(User::class, 'reported_user_id'); }
    public function publication(): BelongsTo { return $this->belongsTo(Publication::class); }
    public function comment(): BelongsTo { return $this->belongsTo(Comment::class); }
}
