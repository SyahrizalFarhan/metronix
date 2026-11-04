<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\HasAuditColumns;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasMedia
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles, InteractsWithMedia, HasAuditColumns;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')
            ->singleFile() // foto lama otomatis diganti
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections('avatar')
            ->fit(Fit::Crop, 256, 256)
            ->nonQueued(); // thumbnail langsung tersedia setelah upload
    }

    /** URL foto profil (thumbnail 256px), atau null bila belum ada. */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(
            fn() => $this->getFirstMediaUrl('avatar', 'thumb') ?: null
        );
    }

    /** Inisial 2 huruf dari nama, dipakai bila belum ada foto. */
    protected function initials(): Attribute
    {
        return Attribute::get(
            fn() => Str::of($this->name)
                ->explode(' ')
                ->filter()
                ->take(2)
                ->map(fn($word) => Str::upper(Str::substr($word, 0, 1)))
                ->implode('')
        );
    }
}
