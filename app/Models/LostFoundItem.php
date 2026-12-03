<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LostFoundItem extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'type',
        'location',
        'event_date',
        'description',
        'photo_path',
        'resolution_photo_path',
        'resolution_description',
        'resolution_confirmed_at',
        'status',
        'revision_expires_at',
        'revision_reminder_sent_at',
        'revision_final_warning_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'reviewed_at' => 'datetime',
            'resolution_confirmed_at' => 'datetime',
            'revision_expires_at' => 'datetime',
            'revision_reminder_sent_at' => 'datetime',
            'revision_final_warning_sent_at' => 'datetime',
        ];
    }

    public function revisions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReportRevisionRequest::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
