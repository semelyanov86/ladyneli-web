<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Services\ContentCacheService;
use Database\Factories\TeamMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'photo',
    'is_founder',
    'is_published',
    'sort_order',
    'name',
    'role',
    'bio',
])]
class TeamMember extends Model
{
    /** @use HasFactory<TeamMemberFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_founder' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
            'name' => 'array',
            'role' => 'array',
            'bio' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = static function (): void {
            resolve(ContentCacheService::class)->forgetTeamMembers();
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }
}
