<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekamMedisHistori extends Model
{
    protected $table = 'rekam_medis_histori';

    protected $fillable = [
        'rekam_medis_id',
        'role_type',
        'diagnosis',
        'catatan',
        'user_id'
    ];

    /**
     * Relasi ke Rekam Medis
     */
    public function rekamMedis()
    {
        return $this->belongsTo(RekamMedis::class, 'rekam_medis_id');
    }

    /**
     * Relasi ke User (Admin / Perawat / Dokter)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Label role (akses: $histori->role_label)
     */
    public function getRoleLabelAttribute()
    {
        return match ($this->role_type) {
            'admin', 'admin_rs' => 'Admin',
            'perawat' => 'Perawat',
            'dokter' => 'Dokter',
            default => 'Unknown',
        };
    }
}
