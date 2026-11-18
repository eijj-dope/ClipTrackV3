<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GalleryItem extends Model
{
    protected $fillable = ['caption', 'mime', 'image_data', 'position', 'is_visible'];

    protected $casts = ['is_visible' => 'boolean', 'position' => 'integer'];

    // Everything except the (large) picture, for lists.
    public static function lite()
    {
        return static::query()->select('id', 'caption', 'is_visible', 'position', 'updated_at');
    }

    // The ?v= part changes whenever the picture changes, so browsers can cache each picture for a long time.
    public function row(): array
    {
        return [
            'id' => $this->id,
            'caption' => (string) $this->caption,
            'visible' => (bool) $this->is_visible,
            'url' => '/api/gallery/' . $this->id . '/image?v=' . ($this->updated_at?->timestamp ?? 0),
        ];
    }
}
