<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class UserRole extends Model
{
    protected $table = 'user_roles';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'user_id',
        'role',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $userRole): void {
            $peranUtama = User::query()->whereKey($userRole->user_id)->value('role');

            if ($peranUtama === 'siswa' && $userRole->role !== 'siswa') {
                throw new InvalidArgumentException('Akun siswa tidak dapat digabung dengan peran staf.');
            }

            if ($peranUtama !== null && $peranUtama !== 'siswa' && $userRole->role === 'siswa') {
                throw new InvalidArgumentException('Akun staf tidak dapat digabung dengan peran siswa.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
        ];
    }

    /**
     * Dukungan penyimpanan untuk composite primary key (user_id, role).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    protected function setKeysForSaveQuery($query): Builder
    {
        return $query
            ->where('user_id', $this->getOriginal('user_id') ?? $this->getAttribute('user_id'))
            ->where('role', $this->getOriginal('role') ?? $this->getAttribute('role'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
