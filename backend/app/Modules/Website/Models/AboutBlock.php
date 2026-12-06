<?php

namespace App\Modules\Website\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** One block of the "Haqqımızda" page: text, an image or a YouTube video, optionally with text beside it. */
#[Fillable(['type', 'title', 'body', 'image_path', 'youtube_id', 'layout', 'position', 'status'])]
class AboutBlock extends Model
{
    public const TYPES = ['text' => 'Mətn', 'image' => 'Şəkil', 'video' => 'YouTube video'];

    public const LAYOUTS = ['full' => 'Tam en', 'left' => 'Şəkil/video solda, mətn sağda', 'right' => 'Şəkil/video sağda, mətn solda'];

    public const DISK = 'uploads';

    protected $attributes = ['status' => true, 'position' => 0, 'layout' => 'full'];

    protected function casts(): array
    {
        return ['status' => 'boolean', 'position' => 'integer'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk(self::DISK)->url($this->image_path) : null;
    }

    /**
     * The 11-character video id from any YouTube link (watch?v=, youtu.be/, shorts/, embed/, live/) or a bare id.
     * Null when it is not a YouTube video.
     */
    public static function youtubeId(?string $input): ?string
    {
        $input = trim((string) $input);

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $input)) {
            return $input;
        }

        $parts = parse_url($input);
        $host = strtolower(preg_replace('/^(www\.|m\.|music\.)/', '', $parts['host'] ?? ''));
        $path = $parts['path'] ?? '';

        $id = match (true) {
            $host === 'youtu.be' => ltrim($path, '/'),
            in_array($host, ['youtube.com', 'youtube-nocookie.com'], true) && $path === '/watch' => (function () use ($parts) {
                parse_str($parts['query'] ?? '', $query);

                return $query['v'] ?? '';
            })(),
            in_array($host, ['youtube.com', 'youtube-nocookie.com'], true) => preg_replace('#^/(shorts|embed|live|v)/#', '', $path),
            default => '',
        };

        $id = explode('/', (string) $id)[0];

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
    }

    public function deletionBlocker(): ?string
    {
        return null;
    }
}
