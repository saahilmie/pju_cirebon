@extends('layouts.app')

@section('title', 'Photo Upload')
@section('page-title', 'Photo Upload')

@section('content')
    <div x-data="photoUpload()" class="space-y-5">

        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Bulk Photo Upload</h1>
                <p class="text-gray-600 text-sm mt-0.5">Upload multiple PJU photos at once with auto-matching</p>
            </div>
            <a href="{{ route('pju-report') }}"
                class="px-4 py-2 text-xs font-medium bg-white border border-gray-300 text-gray-700 rounded-[4px] hover:bg-gray-50 transition">
                Back to Report
            </a>
        </div>

        <!-- Drop Zone -->
        <div class="drop-zone rounded-[4px] p-6 text-center cursor-pointer border-2 border-dashed border-[#29AAE1] bg-[#29AAE1]/5 hover:bg-[#29AAE1]/10 transition"
            :class="{ 'bg-[#29AAE1]/15': isDragging }" @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false" @drop.prevent="handleDrop($event)" @click="$refs.fileInput.click()">

            <input type="file" x-ref="fileInput" @change="handleFileSelect($event)" multiple accept="image/*"
                class="hidden">

            <div class="flex flex-col items-center">
                <svg class="w-10 h-10 text-[#29AAE1] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                </svg>
                <p class="text-base font-semibold text-gray-800 mb-0.5">
                    Drag &amp; Drop Photos Here
                </p>
                <p class="text-gray-500 text-xs">
                    or click to browse — Supports JPG, JPEG, PNG up to 20MB each
                </p>
            </div>
        </div>

        <!-- Loading State -->
        <div x-show="isAnalyzing" x-cloak class="text-center py-4">
            <div class="inline-flex items-center px-4 py-2 bg-[#29AAE1] text-white text-xs font-medium rounded-[4px]">
                <svg class="animate-spin -ml-1 mr-2.5 h-4 w-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                    </path>
                </svg>
                Analyzing files...
            </div>
        </div>

        <!-- Results Table -->
        <div x-show="results.length > 0 && !isAnalyzing" x-cloak
            class="bg-white rounded-[4px] border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-gray-200 flex justify-between items-center">
                <h3 class="text-sm font-semibold text-gray-800">
                    Preview Upload (<span x-text="results.length"></span> files)
                </h3>
                <div class="flex gap-2">
                    <button @click="clearAll()" type="button"
                        class="px-3 py-1.5 text-xs font-medium bg-white border border-gray-300 text-gray-700 rounded-[4px] hover:bg-gray-50 transition">
                        Clear All
                    </button>
                    <button @click="processUploads()" :disabled="isProcessing" type="button"
                        class="px-4 py-1.5 text-xs font-medium bg-[#29AAE1] text-white rounded-[4px] hover:bg-[#1E8CC0] transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!isProcessing">Process All</span>
                        <span x-show="isProcessing">Processing...</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Preview</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Filename</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">IDPEL</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Action</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <template x-for="(item, index) in results" :key="index">
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-2">
                                    <img :src="'/storage/' + item.temp_path" class="w-10 h-10 object-cover rounded-[4px]" alt="">
                                </td>
                                <td class="px-3 py-2">
                                    <span class="text-xs text-gray-900" x-text="item.original_name"></span>
                                    <div x-show="item.parsed.sequence" class="text-[10px] text-[#B45309]">
                                        Branch #<span x-text="item.parsed.sequence"></span>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="font-mono text-xs text-gray-700" x-text="item.parsed.idpel || '-'"></span>
                                    <div x-show="item.parsed.lat" class="text-[10px] text-gray-500">
                                        <span x-text="item.parsed.lat?.toFixed(4)"></span>, <span x-text="item.parsed.lng?.toFixed(4)"></span>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-[4px]" :class="{
                                                'bg-green-100 text-green-700': item.match.status === 'match',
                                                'bg-[#FEF7E0] text-[#8A5A00]': item.match.status === 'duplicate',
                                                'bg-red-100 text-red-700': item.match.status === 'not_found'
                                            }"
                                        x-text="item.match.status === 'match' ? 'Match' : item.match.status === 'duplicate' ? 'Duplicate' : 'Not Found'">
                                    </span>
                                    <p class="text-[10px] text-gray-500 mt-0.5" x-text="item.match.message"></p>
                                </td>
                                <td class="px-3 py-2">
                                    <select x-model="item.action"
                                        class="text-xs border border-gray-300 rounded-[4px] px-2 py-1 bg-white">
                                        <option value="attach" x-show="item.match.status === 'match'">Attach to record</option>
                                        <option value="duplicate" x-show="item.match.status === 'duplicate'">Create duplicate</option>
                                        <option value="skip">Skip</option>
                                    </select>
                                </td>
                                <td class="px-3 py-2">
                                    <button @click="removeItem(index)" type="button" class="text-red-500 hover:text-red-700">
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
        <div x-show="processResult" x-cloak
            class="bg-green-50 border border-green-200 rounded-[4px] p-4">
            <h3 class="text-sm font-semibold text-green-800 mb-3">Upload Complete</h3>
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="bg-white border border-gray-200 p-3 rounded-[4px]">
                    <p class="text-2xl font-bold text-green-600" x-text="processResult?.processed || 0"></p>
                    <p class="text-xs text-gray-600">Photos Attached</p>
                </div>
                <div class="bg-white border border-gray-200 p-3 rounded-[4px]">
                    <p class="text-2xl font-bold text-[#B45309]" x-text="processResult?.duplicated || 0"></p>
                    <p class="text-xs text-gray-600">Records Created</p>
                </div>
                <div class="bg-white border border-gray-200 p-3 rounded-[4px]">
                    <p class="text-2xl font-bold text-gray-500" x-text="processResult?.skipped || 0"></p>
                    <p class="text-xs text-gray-600">Skipped</p>
                </div>
            </div>
        </div>

        <!-- Compact Horizontal Process Chart Card (Dashboard-proportional height, hidden horizontal scrollbar) -->
        <div class="bg-white rounded-[4px] border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-1 h-4 bg-[#29AAE1] inline-block"></span>
                    <h2 class="text-sm font-bold text-gray-800">Alur Langkah Upload Foto</h2>
                </div>
                <span class="text-[11px] text-gray-400">Geser ke samping jika layar sempit</span>
            </div>

            <div class="px-5 py-5 overflow-x-auto no-scrollbar cursor-grab active:cursor-grabbing"
                x-on:mousedown="startDrag($event)" x-on:mousemove="onDrag($event)" x-on:mouseup="endDrag()" x-on:mouseleave="endDrag()">
                <div class="flex items-start min-w-[780px]">

                    <!-- STEP 1 -->
                    <div class="flex-1 min-w-[190px] flex flex-col items-center text-center">
                        <div class="mb-2.5 text-[#29AAE1]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </div>
                        <div class="chevron-first w-full h-9 bg-[#29AAE1] text-white flex items-center justify-center text-xs font-bold tracking-wider">
                            STEP 1
                        </div>
                        <div class="px-3 pt-3">
                            <h4 class="text-xs font-bold text-gray-800">Ubah Nama File Foto</h4>
                            <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">Beri nama foto sesuai nomor IDPEL (12 digit angka) sebelum diunggah.</p>
                        </div>
                    </div>

                    <!-- STEP 2 -->
                    <div class="flex-1 min-w-[190px] flex flex-col items-center text-center -ml-2">
                        <div class="mb-2.5 text-[#1E8CC0]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                        </div>
                        <div class="chevron-mid w-full h-9 bg-[#1E8CC0] text-white flex items-center justify-center text-xs font-bold tracking-wider">
                            STEP 2
                        </div>
                        <div class="px-3 pt-3">
                            <h4 class="text-xs font-bold text-gray-800">Upload Banyak Foto</h4>
                            <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">Tarik (drag &amp; drop) atau pilih banyak file foto sekaligus ke area upload.</p>
                        </div>
                    </div>

                    <!-- STEP 3 -->
                    <div class="flex-1 min-w-[190px] flex flex-col items-center text-center -ml-2">
                        <div class="mb-2.5 text-[#475569]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </div>
                        <div class="chevron-mid w-full h-9 bg-[#475569] text-white flex items-center justify-center text-xs font-bold tracking-wider">
                            STEP 3
                        </div>
                        <div class="px-3 pt-3">
                            <h4 class="text-xs font-bold text-gray-800">Cek Hasil Pencocokan</h4>
                            <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">Sistem otomatis mencocokkan IDPEL foto dengan database PJU.</p>
                        </div>
                    </div>

                    <!-- STEP 4 -->
                    <div class="flex-1 min-w-[190px] flex flex-col items-center text-center -ml-2">
                        <div class="mb-2.5 text-[#29AAE1]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <div class="chevron-mid w-full h-9 bg-[#29AAE1] text-white flex items-center justify-center text-xs font-bold tracking-wider">
                            STEP 4
                        </div>
                        <div class="px-3 pt-3">
                            <h4 class="text-xs font-bold text-gray-800">Klik Simpan Data</h4>
                            <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">Tekan tombol "Process All" untuk menyimpan foto ke sistem.</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Format Penamaan & Catatan Penting (Same page, below process chart, basic SIPJU blue + warm amber note) -->
        <div class="bg-white rounded-[4px] border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-1 h-4 bg-[#29AAE1] inline-block"></span>
                    <h2 class="text-sm font-bold text-gray-800">Contoh Format Penamaan File Foto</h2>
                </div>
                <span class="text-xs text-gray-500">Petunjuk Resmi</span>
            </div>

            <div class="p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <!-- Format 1 -->
                    <div class="p-3.5 bg-white border border-gray-200 border-t-2 border-t-[#29AAE1] rounded-[4px]">
                        <span class="text-[11px] font-bold text-[#1E8CC0] uppercase tracking-wide">Format 1 · Foto Utama</span>
                        <div class="mt-2 font-mono text-[11px] font-semibold text-gray-800 bg-gray-50 px-2 py-1.5 rounded-[4px] border border-gray-200 text-center break-all">
                            533113714188.jpg
                        </div>
                        <p class="text-gray-700 font-medium mt-2">Untuk foto utama IDPEL.</p>
                        <p class="text-gray-500 text-[11px] mt-0.5 leading-relaxed">Sistem langsung menghubungkan foto ke IDPEL 533113714188.</p>
                    </div>

                    <!-- Format 2 -->
                    <div class="p-3.5 bg-white border border-gray-200 border-t-2 border-t-[#29AAE1] rounded-[4px]">
                        <span class="text-[11px] font-bold text-[#1E8CC0] uppercase tracking-wide">Format 2 · Tiang Cabang</span>
                        <div class="mt-2 font-mono text-[11px] font-semibold text-gray-800 bg-gray-50 px-2 py-1.5 rounded-[4px] border border-gray-200 text-center break-all">
                            533113714188(1).jpg
                        </div>
                        <p class="text-gray-700 font-medium mt-2">Untuk tiang cabang ke-1, ke-2, dst.</p>
                        <p class="text-gray-500 text-[11px] mt-0.5 leading-relaxed">Gunakan tanda kurung (1), (2) untuk membedakan tiang dalam 1 IDPEL.</p>
                    </div>

                    <!-- Format 3 -->
                    <div class="p-3.5 bg-white border border-gray-200 border-t-2 border-t-[#29AAE1] rounded-[4px]">
                        <span class="text-[11px] font-bold text-[#1E8CC0] uppercase tracking-wide">Format 3 · Foto + Koordinat</span>
                        <div class="mt-2 font-mono text-[11px] font-semibold text-gray-800 bg-gray-50 px-2 py-1.5 rounded-[4px] border border-gray-200 text-center break-all">
                            533113714188_-6.767,108.556.jpg
                        </div>
                        <p class="text-gray-700 font-medium mt-2">Update foto &amp; posisi titik peta.</p>
                        <p class="text-gray-500 text-[11px] mt-0.5 leading-relaxed">Menambahkan koordinat Latitude &amp; Longitude setelah garis bawah (_).</p>
                    </div>

                    <!-- Format 4 -->
                    <div class="p-3.5 bg-white border border-gray-200 border-t-2 border-t-[#29AAE1] rounded-[4px]">
                        <span class="text-[11px] font-bold text-[#1E8CC0] uppercase tracking-wide">Format 4 · Cabang + Koordinat</span>
                        <div class="mt-2 font-mono text-[11px] font-semibold text-gray-800 bg-gray-50 px-2 py-1.5 rounded-[4px] border border-gray-200 text-center break-all">
                            533113714188(1)_-6.767,108.556.jpg
                        </div>
                        <p class="text-gray-700 font-medium mt-2">Tiang cabang presisi koordinat.</p>
                        <p class="text-gray-500 text-[11px] mt-0.5 leading-relaxed">Kombinasi nomor urut cabang dan lokasi titik peta presisi.</p>
                    </div>
                </div>

                <!-- Catatan Penting (Basic warm yellow-orange, zero neon) -->
                <div class="px-4 py-3 bg-[#FEF7E0] border border-[#E5B84B] border-l-4 border-l-[#D98218] rounded-[4px] text-xs">
                    <p class="font-bold text-[#7A4F01] mb-1">Catatan Penting</p>
                    <ol class="list-decimal list-inside space-y-1 text-[#7A4F01]">
                        <li>Jangan gunakan spasi pada nama file foto (gunakan garis bawah <code class="bg-white/80 px-1 rounded-[3px] border border-[#E5B84B]">_</code> jika ingin menambah keterangan).</li>
                        <li>Format file foto yang didukung: <strong>JPG, JPEG, PNG</strong> (maksimum 20MB per file foto).</li>
                        <li>Anda dapat mengunggah puluhan hingga ratusan foto sekaligus dalam satu kali proses upload.</li>
                    </ol>
                </div>
            </div>
        </div>

    </div>
@endsection

@push('styles')
    <style>
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .chevron-first {
            clip-path: polygon(0 0, calc(100% - 14px) 0, 100% 50%, calc(100% - 14px) 100%, 0 100%);
        }
        .chevron-mid {
            clip-path: polygon(0 0, calc(100% - 14px) 0, 100% 50%, calc(100% - 14px) 100%, 0 100%, 14px 50%);
        }
    </style>
@endpush

@push('scripts')
    <script>
        function photoUpload() {
            return {
                isDragging: false,
                isAnalyzing: false,
                isProcessing: false,
                results: [],
                processResult: null,
                _drag: { active: false, startX: 0, scrollLeft: 0, el: null },

                startDrag(e) {
                    this._drag = { active: true, startX: e.pageX, scrollLeft: e.currentTarget.scrollLeft, el: e.currentTarget };
                },
                onDrag(e) {
                    if (!this._drag.active || !this._drag.el) return;
                    this._drag.el.scrollLeft = this._drag.scrollLeft - (e.pageX - this._drag.startX);
                },
                endDrag() {
                    this._drag.active = false;
                },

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
