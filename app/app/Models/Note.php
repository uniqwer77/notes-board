<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    protected $fillable = [
        'title',
        'content',
        'color',
        'is_pinned',
        'word_count',
        'reading_time_sec',
        'tags',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'tags' => 'array',
    ];
}