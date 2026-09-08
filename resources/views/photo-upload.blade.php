@extends('layouts.app')

@section('title', 'Photo Upload')
@section('page-title', 'Photo Upload')

@section('content')
    <div x-data="photoUpload()" class="space-y-6">

        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Bulk Photo Upload</h1>
                <p class="text-gray-600 text-sm mt-1">Upload multiple PJU photos at once with
                    auto-matching</p>
            </div>
            <a href="{{ route('pju-report') }}"
                class="px-4 py-2 text-sm bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300:bg-slate-600 transition">
                Back to Report
            </a>
        </div>

        <!-- Drop Zone -->
        <div class="drop-zone rounded-xl p-8 text-center cursor-pointer border-2 border-dashed border-[#29AAE1] bg-blue-50/50 hover:bg-blue-50 transition"
            :class="{ 'bg-blue-100': isDragging }" @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false" @drop.prevent="handleDrop($event)" @click="$refs.fileInput.click()">

            <input type="file" x-ref="fileInput" @change="handleFileSelect($event)" multiple accept="image/*"
                class="hidden">

            <div class="flex flex-col items-center">
                <svg class="w-12 h-12 text-[#29AAE1] mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                </svg>
                <p class="text-lg font-semibold text-gray-700 mb-1">
                    Drag & Drop Photos Here
                </p>
                <p class="text-gray-500 text-sm">
                    or click to browse - Supports JPG, PNG up to 20MB each
                </p>
            </div>
        </div>

        <!-- Enhanced Instruction & Filename Guide -->
        <div class="bg-white rounded-xl shadow-sm border border-blue-200 overflow-hidden">
            <!-- Header Banner -->
            <div class="bg-gradient-to-r from-[#29AAE1] to-[#1E8CC0] px-5 py-3 text-white flex items-center justify-between">
                <div class="flex items-center gap-2 font-bold text-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Panduan Penamaan File Foto (Bulk Photo Upload Guide)</span>
                </div>
                <span class="text-xs bg-white/20 px-2.5 py-1 rounded-full text-white font-medium">Petunjuk Resmi / Official Instructions</span>
            </div>

            <div class="p-5 space-y-5">
                <!-- Snake / ZigZag Horizontal Flow Diagram -->
                <div>
                    <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-4">Alur Langkah Upload (Step-by-Step Flow Diagram)</h4>
                    
                    <!-- Horizontal Snake Layout Container -->
                    <div class="relative py-4">
                        <!-- Connecting Line (Desktop) -->
                        <div class="hidden md:block absolute top-1/2 left-8 right-8 h-1 bg-gradient-to-r from-blue-400 via-emerald-400 via-amber-400 to-purple-400 -translate-y-1/2 z-0 rounded-full"></div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 relative z-10">
                            
                            <!-- Step 1: Up -->
                            <div class="flex flex-col items-center text-center transform md:-translate-y-2 transition-transform hover:-translate-y-3">
                                <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-sky-400 text-white font-black text-lg flex items-center justify-center shadow-lg shadow-blue-200 border-4 border-white mb-3">
                                    01
                                </div>
                                <div class="bg-blue-50/90 border border-blue-200 rounded-xl p-3.5 w-full shadow-sm">
                                    <span class="text-[10px] font-bold uppercase tracking-wider bg-blue-500 text-white px-2 py-0.5 rounded-full inline-block mb-1.5">Langkah 1</span>
                                    <h5 class="text-xs font-bold text-blue-900">Ubah Nama File Foto</h5>
                                    <p class="text-[11px] text-blue-700 mt-1 leading-snug">Beri nama foto sesuai nomor IDPEL (12 digit angka) sebelum diunggah.</p>
                                </div>
                            </div>

                            <!-- Step 2: Down -->
                            <div class="flex flex-col items-center text-center transform md:translate-y-2 transition-transform hover:translate-y-1">
                                <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-400 text-white font-black text-lg flex items-center justify-center shadow-lg shadow-emerald-200 border-4 border-white mb-3">
                                    02
                                </div>
                                <div class="bg-emerald-50/90 border border-emerald-200 rounded-xl p-3.5 w-full shadow-sm">
                                    <span class="text-[10px] font-bold uppercase tracking-wider bg-emerald-500 text-white px-2 py-0.5 rounded-full inline-block mb-1.5">Langkah 2</span>
                                    <h5 class="text-xs font-bold text-emerald-900">Upload Banyak Foto</h5>
                                    <p class="text-[11px] text-emerald-700 mt-1 leading-snug">Tarik (drag & drop) atau pilih banyak file foto sekaligus ke area upload.</p>
                                </div>
                            </div>

                            <!-- Step 3: Up -->
                            <div class="flex flex-col items-center text-center transform md:-translate-y-2 transition-transform hover:-translate-y-3">
                                <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-amber-500 to-orange-400 text-white font-black text-lg flex items-center justify-center shadow-lg shadow-amber-200 border-4 border-white mb-3">
                                    03
                                </div>
                                <div class="bg-amber-50/90 border border-amber-200 rounded-xl p-3.5 w-full shadow-sm">
                                    <span class="text-[10px] font-bold uppercase tracking-wider bg-amber-500 text-white px-2 py-0.5 rounded-full inline-block mb-1.5">Langkah 3</span>
                                    <h5 class="text-xs font-bold text-amber-900">Cek Hasil Pencocokan</h5>
                                    <p class="text-[11px] text-amber-700 mt-1 leading-snug">Sistem secara otomatis mencocokkan IDPEL foto dengan database PJU.</p>
                                </div>
                            </div>

                            <!-- Step 4: Down -->
                            <div class="flex flex-col items-center text-center transform md:translate-y-2 transition-transform hover:translate-y-1">
                                <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-purple-600 to-indigo-400 text-white font-black text-lg flex items-center justify-center shadow-lg shadow-purple-200 border-4 border-white mb-3">
                                    04
                                </div>
                                <div class="bg-purple-50/90 border border-purple-200 rounded-xl p-3.5 w-full shadow-sm">
                                    <span class="text-[10px] font-bold uppercase tracking-wider bg-purple-500 text-white px-2 py-0.5 rounded-full inline-block mb-1.5">Langkah 4</span>
                                    <h5 class="text-xs font-bold text-purple-900">Klik Simpan Data</h5>
                                    <p class="text-[11px] text-purple-700 mt-1 leading-snug">Tekan tombol "Process All" / "Proses Semua" untuk menyimpan foto ke sistem.</p>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Color-Coded Examples -->
                <div>
                    <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider mb-3">Contoh Format Penamaan File Foto (Supported Filename Formats)</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        
                        <!-- Format 1: IDPEL Main -->
                        <div class="p-3 bg-blue-50/70 border-l-4 border-blue-500 rounded-r-lg">
                            <span class="px-2 py-0.5 bg-blue-500 text-white font-bold rounded text-[10px]">Format 1: Foto Utama</span>
                            <div class="mt-2 font-mono font-bold text-blue-700 bg-white p-1.5 rounded border border-blue-200 text-center">
                                533113714188.jpg
                            </div>
                            <p class="text-gray-700 font-medium mt-2">Untuk foto utama IDPEL.</p>
                            <p class="text-gray-500 text-[11px] mt-0.5">Sistem akan langsung menghubungkan foto ke IDPEL 533113714188.</p>
                        </div>

                        <!-- Format 2: Branch sequence -->
                        <div class="p-3 bg-amber-50/70 border-l-4 border-amber-500 rounded-r-lg">
                            <span class="px-2 py-0.5 bg-amber-500 text-white font-bold rounded text-[10px]">Format 2: Tiang Cabang</span>
                            <div class="mt-2 font-mono font-bold text-amber-700 bg-white p-1.5 rounded border border-amber-200 text-center">
                                533113714188(1).jpg
                            </div>
                            <p class="text-gray-700 font-medium mt-2">Untuk tiang cabang ke-1, ke-2, dst.</p>
                            <p class="text-gray-500 text-[11px] mt-0.5">Gunakan tanda kurung (1), (2) untuk membedakan tiang dalam 1 IDPEL.</p>
                        </div>

                        <!-- Format 3: With Coordinates -->
                        <div class="p-3 bg-emerald-50/70 border-l-4 border-emerald-500 rounded-r-lg">
                            <span class="px-2 py-0.5 bg-emerald-500 text-white font-bold rounded text-[10px]">Format 3: Foto + Koordinat</span>
                            <div class="mt-2 font-mono font-bold text-emerald-700 bg-white p-1.5 rounded border border-emerald-200 text-center">
                                533113714188_-6.767,108.556.jpg
                            </div>
                            <p class="text-gray-700 font-medium mt-2">Update foto & posisi titik peta.</p>
                            <p class="text-gray-500 text-[11px] mt-0.5">Menambahkan koordinat Latitude & Longitude setelah garis bawah _.</p>
                        </div>

                        <!-- Format 4: Branch + Coordinates -->
                        <div class="p-3 bg-purple-50/70 border-l-4 border-purple-500 rounded-r-lg">
                            <span class="px-2 py-0.5 bg-purple-500 text-white font-bold rounded text-[10px]">Format 4: Cabang + Koordinat</span>
                            <div class="mt-2 font-mono font-bold text-purple-700 bg-white p-1.5 rounded border border-purple-200 text-center">
                                533113714188(1)_-6.767,108.556.jpg
                            </div>
                            <p class="text-gray-700 font-medium mt-2">Tiang cabang presisi koordinat.</p>
                            <p class="text-gray-500 text-[11px] mt-0.5">Kombinasi nomor urut cabang dan lokasi titik peta presisi.</p>
                        </div>

                    </div>
                </div>

                <!-- Disclaimers & Notes -->
                <div class="p-3.5 bg-amber-50 border border-amber-200 rounded-lg text-xs">
                    <p class="font-bold text-amber-900 mb-1">Catatan Penting / Important Notes:</p>
                    <ul class="list-disc list-inside space-y-1 text-amber-800">
                        <li>Jangan gunakan spasi pada nama file foto (gunakan garis bawah _ jika ingin menambah keterangan).</li>
                        <li>Format file foto yang didukung: <strong>JPG, JPEG, PNG</strong> (Ukuran maksimum: 20MB per file foto).</li>
                        <li>Anda dapat mengunggah puluhan hingga ratusan foto sekaligus dalam satu kali proses upload.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Loading State -->
        <div x-show="isAnalyzing" class="text-center py-6">
            <div class="inline-flex items-center px-5 py-2.5 bg-[#29AAE1] text-white rounded-lg">
                <svg class="animate-spin -ml-1 mr-3 h-4 w-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                    </path>
                </svg>
                Analyzing files...
            </div>
        </div>

        <!-- Results Table -->
        <div x-show="results.length > 0 && !isAnalyzing"
            class="bg-white rounded-lg shadow overflow-hidden">
            <div class="p-3 border-b border-gray-200 flex justify-between items-center">
                <h3 class="text-sm font-semibold text-gray-800">
                    Preview Upload (<span x-text="results.length"></span> files)
                </h3>
                <div class="flex gap-2">
                    <button @click="clearAll()"
                        class="px-3 py-1.5 text-xs bg-gray-200 text-gray-700 rounded hover:bg-gray-300:bg-slate-600 transition">
                        Clear All
                    </button>
                    <button @click="processUploads()" :disabled="isProcessing"
                        class="px-4 py-1.5 text-xs bg-[#29AAE1] text-white rounded hover:bg-[#1E8CC0] transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!isProcessing">Process All</span>
                        <span x-show="isProcessing">Processing...</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">
                                Preview</th>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">
                                Filename</th>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">
                                IDPEL</th>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">
                                Status</th>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">
                                Action</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <template x-for="(item, index) in results" :key="index">
                            <tr class="hover:bg-gray-50:bg-slate-700/50">
                                <td class="px-3 py-2">
                                    <img :src="'/storage/' + item.temp_path" class="w-10 h-10 object-cover rounded" alt="">
                                </td>
                                <td class="px-3 py-2">
                                    <span class="text-xs text-gray-900" x-text="item.original_name"></span>
                                    <div x-show="item.parsed.sequence"
                                        class="text-[10px] text-amber-600">
                                        Branch #<span x-text="item.parsed.sequence"></span>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="font-mono text-xs text-gray-700"
                                        x-text="item.parsed.idpel || '-'"></span>
                                    <div x-show="item.parsed.lat" class="text-[10px] text-gray-500">
                                        <span x-text="item.parsed.lat?.toFixed(4)"></span>, <span
                                            x-text="item.parsed.lng?.toFixed(4)"></span>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="px-2 py-0.5 text-[10px] font-medium rounded-full" :class="{
                                                'bg-green-100 text-green-700': item.match.status === 'match',
                                                'bg-amber-100 text-amber-700': item.match.status === 'duplicate',
                                                'bg-red-100 text-red-700': item.match.status === 'not_found'
                                            }"
                                        x-text="item.match.status === 'match' ? 'Match' : item.match.status === 'duplicate' ? 'Duplicate' : 'Not Found'">
                                    </span>
                                    <p class="text-[10px] text-gray-500 mt-0.5" x-text="item.match.message"></p>
                                </td>
                                <td class="px-3 py-2">
                                    <select x-model="item.action"
                                        class="text-xs border rounded px-2 py-1 bg-white">
                                        <option value="attach" x-show="item.match.status === 'match'">Attach to record
                                        </option>
                                        <option value="duplicate" x-show="item.match.status === 'duplicate'">
                                            Create duplicate</option>
                                        <option value="skip">Skip</option>
                                    </select>
                                </td>
                                <td class="px-3 py-2">
                                    <button @click="removeItem(index)" class="text-red-500 hover:text-red-700">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Process Result -->
        <div x-show="processResult"
            class="bg-green-50 border border-green-200 rounded-lg p-4">
            <h3 class="text-sm font-semibold text-green-800 mb-3">Upload Complete!</h3>
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="bg-white p-3 rounded">
                    <p class="text-2xl font-bold text-green-600" x-text="processResult?.processed || 0"></p>
                    <p class="text-xs text-gray-600">Photos Attached</p>
                </div>
                <div class="bg-white p-3 rounded">
                    <p class="text-2xl font-bold text-amber-600" x-text="processResult?.duplicated || 0"></p>
                    <p class="text-xs text-gray-600">Records Created</p>
                </div>
                <div class="bg-white p-3 rounded">
                    <p class="text-2xl font-bold text-gray-500" x-text="processResult?.skipped || 0"></p>
                    <p class="text-xs text-gray-600">Skipped</p>
                </div>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
    <script>
        function photoUpload() {
            return {
                isDragging: false,
                isAnalyzing: false,
                isProcessing: false,
                results: [],
                processResult: null,

                handleDrop(event) {
                    this.isDragging = false;
                    const files = event.dataTransfer.files;
                    this.uploadFiles(files);
                },

                handleFileSelect(event) {
                    const files = event.target.files;
                    this.uploadFiles(files);
                },

                async uploadFiles(files) {
                    if (files.length === 0) return;

                    this.isAnalyzing = true;
                    this.processResult = null;

                    const formData = new FormData();
                    for (let i = 0; i < files.length; i++) {
                        formData.append('files[]', files[i]);
                    }

                    try {
                        const response = await fetch('/api/photo-upload/analyze', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: formData
                        });

                        const data = await response.json();

                        if (data.success) {
                            data.results.forEach(item => {
                                item.action = item.match.action || 'skip';
                            });
                            this.results = [...this.results, ...data.results];
                        } else {
                            alert('Error analyzing files: ' + (data.message || 'Unknown error'));
                        }
                    } catch (error) {
                        console.error('Upload error:', error);
                        alert('Failed to upload files. Please try again.');
                    } finally {
                        this.isAnalyzing = false;
                    }
                },

                removeItem(index) {
                    this.results.splice(index, 1);
                },

                clearAll() {
                    this.results = [];
                    this.processResult = null;
                },

                async processUploads() {
                    if (this.results.length === 0) return;

                    this.isProcessing = true;

                    const items = this.results.map(item => ({
                        temp_path: item.temp_path,
                        action: item.action,
                        target_id: item.match.target_id,
                        parsed: item.parsed
                    }));

                    try {
                        const response = await fetch('/api/photo-upload/process', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: JSON.stringify({ items })
                        });

                        const data = await response.json();

                        if (data.success) {
                            this.processResult = data;
                            this.results = [];
                        } else {
                            alert('Error processing files: ' + (data.message || 'Unknown error'));
                        }
                    } catch (error) {
                        console.error('Process error:', error);
                        alert('Failed to process uploads. Please try again.');
                    } finally {
                        this.isProcessing = false;
                    }
                }
            };
        }
    </script>
@endpush