<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Citas extends Model
{
    /** @use HasFactory<\Database\Factories\CitasFactory> */
    use HasFactory;

    protected $fillable = [
        'slug',
        'doctor_id',
        'patient_name',
        'patient_email',
        'patient_phone',
        'start_time',
        'end_time',
        'status',
        'notes',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($cita) {
            if (empty($cita->slug)) {
                $cita->slug = Str::random(10);
            }
        });
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function getColorAttribute()
    {
        return match($this->status) {
            'pending' => '#F59E0B',
            'confirmed' => '#10B981',
            'rejected' => '#EF4444',
            'completed' => '#6B7280',
            default => '#F59E0B',
        };
    }
}
