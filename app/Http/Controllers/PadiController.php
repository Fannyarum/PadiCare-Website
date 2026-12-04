<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PadiController extends Controller
{
    public function index()
    {
        return view('scanner.index');
    }

    public function predict(Request $request)
    {
        $request->validate([
            'leaf_image' => 'required|file|mimes:jpeg,png,jpg|max:5120',
        ], [
            'leaf_image.required' => 'Silakan pilih foto daun padi terlebih dahulu.',
            'leaf_image.mimes'    => 'Format file harus JPG, PNG, atau JPEG.',
            'leaf_image.max'      => 'Ukuran gambar maksimal 5MB.',
        ]);

        try {
            $file = $request->file('leaf_image');
            $imageBytes = file_get_contents($file->getRealPath());
            $extension = strtolower($file->getClientOriginalExtension());
            $mime = ($extension === 'png') ? 'image/png' : 'image/jpeg';

            $originalBase64 = 'data:' . $mime . ';base64,' . base64_encode($imageBytes);

            // Kirim ke FastAPI Port 8001
            // $response = Http::timeout(30)->attach(
            //     'file',
            //     $imageBytes,
            //     $file->getClientOriginalName()
            // )->post('http://127.0.0.1:8001/api/predict');

            // Kirim ke FastAPI di Railway
            $apiUrl = rtrim(env('FASTAPI_URL', 'https://padicare-api-production.up.railway.app'), '/');

            $response = Http::timeout(60)->attach(
                'file',
                $imageBytes,
                $file->getClientOriginalName()
            )->post($apiUrl . '/api/predict');

            if ($response->failed()) {
                return back()->with('error', 'Server AI gagal memproses gambar (' . $response->status() . '): ' . $response->body());
            }

            $data = $response->json();

            // Ambil Peta Panas Grad-CAM dari FastAPI
            $gradcamBase64 = !empty($data['gradcam_base64'])
                ? 'data:image/jpeg;base64,' . $data['gradcam_base64']
                : $originalBase64;

            $klasifikasi = $data['hasil_klasifikasi'] ?? [];
            $evaluasi    = $data['evaluasi_standar_ilmiah'] ?? [];
            $kuantitatif  = $data['parameter_gejala_kuantitatif'] ?? [];

            return view('scanner.result', [
                'class_label'    => $klasifikasi['kelas_prediksi'] ?? 'unknown',
                'confidence'     => $klasifikasi['confidence_model_persen'] ?? 0,
                'is_weed'        => $data['is_weed_or_unknown'] ?? false,
                'original_image' => $originalBase64,
                'gradcam_image'  => $gradcamBase64,
                'recommendation' => [
                    'category'          => ($klasifikasi['kelas_prediksi'] ?? '') === 'normal' ? 'healthy' : 'disease',
                    'display_name'      => $klasifikasi['nama_penyakit'] ?? 'Tidak Diketahui',
                    'patogen'           => $klasifikasi['patogen'] ?? '-',
                    'fertilizer_advice' => $data['rekomendasi_penanganan'] ?? 'Sesuaikan pemupukan N-P-K berimbang dan hindari nitrogen berlebih.',
                ],
                'quantitative'   => $kuantitatif,
                'ses_evaluation' => $evaluasi,
            ]);

        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal terhubung ke Server AI Python (Port 8001): ' . $e->getMessage());
        }
    }
}