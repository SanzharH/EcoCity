<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Direction extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'placeholder_image',
        'sort_order',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /** URL изображения-заглушки для мероприятий этого направления. */
    public function placeholderUrl(): string
    {
        return asset('images/'.$this->placeholder_image);
    }
}
