<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Doctor extends Model
{
    /** @use HasFactory<\Database\Factories\DoctorFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'specialty',
        'bio',
        'email',
        'phone',
        'is_active',
        'user_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($doctor) {
            if (empty($doctor->slug)) {
                $doctor->slug = Str::slug($doctor->name);
            }
        });
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function citas()
    {
        return $this->hasMany(Citas::class);
    }

    public function disponibilidades()
    {
        return $this->hasMany(Disponibilidades::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
