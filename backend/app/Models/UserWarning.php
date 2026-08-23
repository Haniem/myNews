<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserWarning extends Model
{
    protected $fillable = ['user_id', 'report_id', 'issued_by', 'reason'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function report(): BelongsTo { return $this->belongsTo(UserReport::class); }
    public function moderator(): BelongsTo { return $this->belongsTo(User::class, 'issued_by'); }
}
