<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RekamMedis;
use App\Models\RekamMedisHistori;
use Illuminate\Http\Request;

class RekamMedisController extends Controller
{
    // List rekam medis
    public function index(Request $request)
    {
        $query = RekamMedis::query();

        if ($request->has('keyword')) {
            $keyword = $request->keyword;
            $query->where(function($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('poli', 'like', "%{$keyword}%");
            });
        }

        $data = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 10));

        return response()->json([
            'data' => $data->items(),
            'meta' => [
                'total' => $data->total(),
                'currentPage' => $data->currentPage(),
                'pageSize' => $data->perPage()
            ]
        ]);
    }

    // Store rekam medis baru (Admin only)
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string',
                'poli' => 'required|string',
                'djpj' => 'required|string',
                'diagnosis' => 'required|string',
                'penjamin' => 'required|string',
                'sep' => 'required|boolean',
                'jenis' => 'required|in:0,1',
            ]);

            // Buat rekam medis
            $rekamMedis = RekamMedis::create([
                ...$validated,
                'status_validasi' => 'menunggu'
            ]);

            // Buat histori untuk admin (TANPA user_id dulu)
            RekamMedisHistori::create([
                'rekam_medis_id' => $rekamMedis->id,
                'role_type' => 'admin',
                'diagnosis' => $validated['diagnosis'],
                'user_id' => 1
            ]);

            return response()->json([
                'message' => 'Rekam medis berhasil dibuat',
                'data' => $rekamMedis
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    // Delete rekam medis
    public function destroy($id)
    {
        $rekamMedis = RekamMedis::findOrFail($id);
        $rekamMedis->delete();

        return response()->json([
            'message' => 'Rekam medis berhasil dihapus'
        ]);
    }

    // Store histori dari perawat/dokter
    public function storeHistori(Request $request)
    {
        try {
            $validated = $request->validate([
                'rekam_medis_id' => 'required|exists:rekam_medis,id',
                'role_type' => 'required|in:admin,admin_rs,perawat,dokter',
                'diagnosis' => 'required|string',
                'catatan' => 'nullable|string'
            ]);

            // Cek apakah sudah ada histori untuk role ini
            $existing = RekamMedisHistori::where('rekam_medis_id', $validated['rekam_medis_id'])
                ->where('role_type', $validated['role_type'])
                ->first();

            if ($existing) {
                // Update jika sudah ada
                $existing->update([
                    'diagnosis' => $validated['diagnosis'],
                    'catatan' => $validated['catatan'] ?? null,
                    'user_id' => auth()->id() ?? 1
                ]);
                $histori = $existing;
            } else {
                // Buat baru
                $histori = RekamMedisHistori::create([
                    ...$validated,
                    'user_id' => auth()->id() ?? 1
                ]);
            }

            // Update status validasi
            $this->updateValidationStatus($validated['rekam_medis_id']);

            return response()->json([
                'message' => 'Histori berhasil disimpan',
                'data' => $histori
            ], 201);
        } catch (\Exception $e) {
            \Log::error('Error storeHistori: ' . $e->getMessage());

            return response()->json([
                'message' => 'Gagal menyimpan histori',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getHistori($rekamMedisId)
    {
        $rekamMedis = RekamMedis::findOrFail($rekamMedisId);

        $histori = RekamMedisHistori::where('rekam_medis_id', $rekamMedisId)
            ->with('user:id,name')
            ->get()
            ->keyBy('role_type');

        $admin = $histori->get('admin');

        if (!$admin) {
            $admin = RekamMedisHistori::where('rekam_medis_id', $rekamMedisId)
                ->where('role_type', 'admin_rs')
                ->with('user:id,name')
                ->first();
        }

        return response()->json([
            'data' => [
                'rekam_medis' => $rekamMedis,
                'admin' => $admin,
                'perawat' => $histori->get('perawat'),
                'dokter' => $histori->get('dokter'),
            ]
        ]);
    }

    private function updateValidationStatus($rekamMedisId)
    {
        $histori = RekamMedisHistori::where('rekam_medis_id', $rekamMedisId)
            ->get()
            ->keyBy('role_type');

        // Cek admin atau admin_rs
        $admin = $histori->get('admin') ?? $histori->get('admin_rs');
        $perawat = $histori->get('perawat');
        $dokter = $histori->get('dokter');

        $status = 'menunggu';

        // Jika ada yang belum input
        if (!$admin || !$perawat || !$dokter) {
            $status = !$admin ? 'menunggu' : 'sebagian';
        } else {
            // Semua sudah input, cek kecocokan
            $diagAdmin = $this->normalizeDiagnosis($admin->diagnosis);
            $diagPerawat = $this->normalizeDiagnosis($perawat->diagnosis);
            $diagDokter = $this->normalizeDiagnosis($dokter->diagnosis);

            if ($diagAdmin === $diagPerawat && $diagAdmin === $diagDokter) {
                $status = 'cocok';
            } else {
                $status = 'tidak_cocok';
            }
        }

        RekamMedis::where('id', $rekamMedisId)->update([
            'status_validasi' => $status
        ]);
    }

    // Normalisasi diagnosis untuk perbandingan
    private function normalizeDiagnosis($diagnosis)
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', $diagnosis)));
    }

    // Check validation result
    public function checkValidation($rekamMedisId)
    {
        $rekamMedis = RekamMedis::findOrFail($rekamMedisId);

        $histori = RekamMedisHistori::where('rekam_medis_id', $rekamMedisId)
            ->get()
            ->keyBy('role_type');

        return response()->json([
            'data' => [
                'rekam_medis' => $rekamMedis,
                'status_validasi' => $rekamMedis->status_validasi,
                'histori' => [
                    'admin' => $histori->get('admin'),
                    'perawat' => $histori->get('perawat'),
                    'dokter' => $histori->get('dokter'),
                ]
            ]
        ]);
    }
}
