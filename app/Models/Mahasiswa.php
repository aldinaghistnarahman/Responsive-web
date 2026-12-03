<?php

namespace App\Models;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Mahasiswa extends Authenticatable
implements FilamentUser, HasName

        //pertahankan $table. $fillable, $hidden, relasi, dl
{
        protected $casts = [
'is_admin' => 'boolean',
        ];
public function canAccessPanel (Panel $panel): bool
{
return $panel->getId() === 'admin' && (bool) $this->is_admin;
}
public function getFilamentName(): string
{
return $this->nama;
}
    protected $table = 'mahasiswas';
    protected $fillable = ['nim', 'nama', 'email','bio', 'foto'];
    protected $hidden = ['password'];

    public function prestasis(): BelongsToMany
    {
        return $this->belongsToMany(Prestasi::class, 'mahasiswa_prestasi');
    }  

    
}