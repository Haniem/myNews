<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Publication extends Model
{
    use HasFactory;

    protected $fillable = [
        'city_id', 'district_id', 'author_id', 'organization_id', 'type', 'status', 'title', 'body',
        'category', 'is_pinned', 'comments_enabled', 'published_at', 'scheduled_at', 'body_html', 'cover_path',
    ];

    protected function casts(): array
    {
        return [
            'type' => PublicationType::class,
            'status' => PublicationStatus::class,
            'is_pinned' => 'boolean',
            'comments_enabled' => 'boolean',
            'published_at' => 'datetime',
            'scheduled_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PublicationStatus::Published);
    }

    public function city(): BelongsTo { return $this->belongsTo(City::class); }
    public function district(): BelongsTo { return $this->belongsTo(District::class); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function event(): HasOne { return $this->hasOne(Event::class); }
    public function comments(): HasMany { return $this->hasMany(Comment::class); }
    public function views(): HasMany { return $this->hasMany(PublicationView::class); }
    public function attachments(): HasMany { return $this->hasMany(PublicationAttachment::class); }
    public function likes(): HasMany { return $this->hasMany(PublicationLike::class); }
}
