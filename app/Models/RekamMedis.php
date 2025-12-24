<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// Model RekamMedis
class RekamMedis extends Model
{
    use SoftDeletes;

    protected $table = 'rekam_medis';

    protected $fillable = [
        'name',
        'poli',
        'djpj',
        'diagnosis',
        'penjamin',
        'sep',
        'jenis',
        'status_validasi'
    ];

    protected $casts = [
        'sep' => 'boolean',
        'jenis' => 'integer',
    ];

    // Relasi ke histori
    public function histori()
    {
        return $this->hasMany(RekamMedisHistori::class);
    }

    // Relasi ke histori admin
    public function historiAdmin()
    {
        return $this->hasOne(RekamMedisHistori::class)
            ->where('role_type', 'admin');
    }

    // Relasi ke histori perawat
    public function historiPerawat()
    {
        return $this->hasOne(RekamMedisHistori::class)
            ->where('role_type', 'perawat');
    }

    // Relasi ke histori dokter
    public function historiDokter()
    {
        return $this->hasOne(RekamMedisHistori::class)
            ->where('role_type', 'dokter');
    }

    // Accessor untuk status validasi label
    public function getStatusValidasiLabelAttribute()
    {
        $labels = [
            'menunggu' => 'Menunggu Input',
            'sebagian' => 'Sebagian Lengkap',
            'cocok' => 'Diagnosis Cocok',
            'tidak_cocok' => 'Diagnosis Tidak Cocok'
        ];

        return $labels[$this->status_validasi] ?? 'Unknown';
    }

    // Scope untuk filter berdasarkan status validasi
    public function scopeByValidationStatus($query, $status)
    {
        return $query->where('status_validasi', $status);
    }

    // Scope untuk filter BPJS yang valid (diagnosis cocok)
    public function scopeValidForBpjs($query)
    {
        return $query->where('status_validasi', 'cocok')
            ->where('penjamin', 'BPJS');
    }
}

