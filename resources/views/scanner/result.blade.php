@extends('layouts.app')

@section('content')
@php
    $is_weed = $is_weed ?? false;
    $class_label = $class_label ?? 'bacterial_leaf_blight';
    $confidence = $confidence ?? 96.5;
    $original_image = $original_image ?? 'https://placehold.co/400x400/16a34a/ffffff?text=Foto+Daun+Asli';
    $gradcam_image = $gradcam_image ?? 'https://placehold.co/400x400/dc2626/fde047?text=Heatmap+Grad-CAM';
    $recommendation = $recommendation ?? [
        'category' => 'disease',
        'display_name' => 'Hawar Daun Bakteri (Contoh Pratinjau)',
        'active_compounds' => 'Bakterisida berbahan aktif Tembaga Hidroksida atau Kasugamisin.',
        'fertilizer_advice' => 'Kurangi pupuk Nitrogen (Urea) dan tambahkan pupuk Kalium (KCL).',
        'symptoms' => 'Garis basah kekuningan di tepi daun yang mengering dan memutih.',
        'preventive_action' => 'Terapkan pengairan berselang (intermittent irrigation).'
    ];
@endphp

    <!-- KONDISI 1: JIKA TERDETEKSI GULMA / ALANG-ALANG / BUKAN PADI -->
    @if($is_weed || ($recommendation['category'] ?? '') === 'weed')
        <div class="bg-amber-50 border-2 border-amber-300 rounded-3xl p-6 sm:p-10 text-center shadow-sm">
            <div class="w-16 h-16 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <span class="bg-amber-200 text-amber-900 text-xs font-bold px-3.5 py-1 rounded-full uppercase">Objek Bukan Tanaman Padi</span>
            <h1 class="font-display text-2xl sm:text-3xl font-black text-slate-900 mt-3 mb-2">
                {{ $recommendation['display_name'] }}
            </h1>
            <p class="text-sm text-slate-600 max-w-lg mx-auto mb-6 leading-relaxed">
                Sistem mendeteksi citra ini berada di luar ambang keyakinan daun padi (keyakinan tertinggi hanya <strong>{{ $confidence }}%</strong>). Kemungkinan objek adalah alang-alang, gulma liar, atau foto kurang fokus.
            </p>
            <img src="{{ $original_image }}" alt="Citra Diunggah" class="max-h-60 mx-auto rounded-2xl shadow-md border border-amber-200 mb-6 object-contain">
            <div>
                <a href="{{ route('scan.index') }}#scanner" class="inline-block bg-slate-900 text-white text-sm font-semibold px-6 py-3 rounded-xl hover:bg-emerald-800 transition">
                    Ambil Ulang Foto Daun Padi
                </a>
            </div>
        </div>

    <!-- KONDISI 2 & 3: DAUN PADI TERDETEKSI (SAKIT ATAU SEHAT) -->
    @else
        <!-- Kartu Header Diagnosis & Visualisasi Grad-CAM -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6 sm:p-8 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-6">
                <div>
                    @if(($recommendation['category'] ?? '') === 'healthy')
                        <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-3.5 py-1 rounded-full">✓ Kondisi Optimal (Sehat)</span>
                    @else
                        <span class="bg-red-100 text-red-700 text-xs font-bold px-3.5 py-1 rounded-full">⚠ Terindikasi Penyakit</span>
                    @endif

                    <h1 class="font-display text-2xl sm:text-3xl font-black text-slate-900 mt-2.5">
                        {{ $recommendation['display_name'] }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Label Kelas Model: <code class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded font-mono">{{ $class_label }}</code>
                    </p>
                </div>

                <!-- Kotak Tingkat Keyakinan (Bebas Error Linter VS Code) -->
                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 min-w-[200px]">
                    <div class="flex justify-between text-xs font-bold text-slate-600 mb-2">
                        <span>Tingkat Keyakinan</span>
                        <span class="text-emerald-700">{{ $confidence }}%</span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden">
                        <div id="confidence-bar" data-width="{{ $confidence }}" class="bg-emerald-600 h-2.5 rounded-full transition-all duration-700 w-0"></div>
                    </div>
                </div>
            </div>

            <!-- Perbandingan Visual: Citra Asli vs Heatmap Grad-CAM -->
            <div class="mt-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-bold text-slate-800">Analisis Visual Area Perhatian Model (Grad-CAM)</h3>
                    <span class="text-[11px] bg-amber-100 text-amber-900 font-semibold px-2.5 py-0.5 rounded-full">Explainable AI</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <!-- Gambar 1: Foto Asli -->
                    <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200">
                        <div class="aspect-square bg-slate-200 rounded-xl overflow-hidden mb-3">
                            <img src="{{ $original_image }}" alt="Citra Daun Asli" class="w-full h-full object-cover">
                        </div>
                        <p class="text-xs font-bold text-center text-slate-800">1. Citra Daun Padi Asli</p>
                        <p class="text-[11px] text-center text-slate-500 mt-0.5">Gambar masukan dari pengguna</p>
                    </div>

                    <!-- Gambar 2: Overlay Grad-CAM -->
                    <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200">
                        <div class="aspect-square bg-slate-200 rounded-xl overflow-hidden mb-3">
                            <img src="{{ $gradcam_image }}" alt="Visualisasi Grad-CAM" class="w-full h-full object-cover">
                        </div>
                        <p class="text-xs font-bold text-center text-slate-800">2. Peta Panas Grad-CAM</p>
                        <p class="text-[11px] text-center text-slate-500 mt-0.5">Area merah/kuning adalah fokus utama deteksi MobileNetV3</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kartu Rekomendasi Penanganan Gaya Plantix (Langsung Terbuka) -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
            <!-- Header Tab Aktif -->
            <div class="flex border-b border-slate-200 bg-slate-50/80 overflow-x-auto">
                <button type="button" id="tab-pupuk" class="px-6 py-4 text-sm font-bold text-emerald-700 border-b-2 border-emerald-600 whitespace-nowrap">
                    🌱 Rekomendasi Pupuk
                </button>
            </div>

            <!-- Manajemen Pupuk (Kelas 'hidden' sudah dihapus agar langsung tampil) -->
            <div id="content-pupuk" class="p-6 sm:p-8">
                <div class="flex items-start gap-4">
                    <div class="bg-emerald-100 text-emerald-700 p-3 rounded-2xl shrink-0 text-xl">🌱</div>
                    <div>
                        <h4 class="font-bold text-slate-900 text-base mb-2">Pengaturan Dosis & Jenis Pupuk</h4>
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $recommendation['fertilizer_advice'] }}</p>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    // Animasikan bar tingkat keyakinan saat halaman selesai dimuat
    document.addEventListener("DOMContentLoaded", () => {
        const confBar = document.getElementById("confidence-bar");
        if (confBar) {
            setTimeout(() => {
                confBar.style.width = confBar.getAttribute("data-width") + "%";
            }, 100);
        }
    });

    // Fungsi Pindah Tab Rekomendasi
    function switchTab(tabName) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('text-emerald-700', 'border-b-2', 'border-emerald-600', 'font-bold');
            btn.classList.add('text-slate-600', 'font-medium');
        });

        document.getElementById('content-' + tabName).classList.remove('hidden');
        const activeBtn = document.getElementById('tab-' + tabName);
        activeBtn.classList.remove('text-slate-600', 'font-medium');
        activeBtn.classList.add('text-emerald-700', 'border-b-2', 'border-emerald-600', 'font-bold');
    }
</script>
@endpush