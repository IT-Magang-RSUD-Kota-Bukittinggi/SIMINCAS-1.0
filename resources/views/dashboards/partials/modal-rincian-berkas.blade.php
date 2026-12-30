<template x-teleport="body">
    <div x-data="window.simincasRincianModal()" x-on:open-rincian-modal.window="openModal($event.detail)" x-show="modalOpen" x-cloak
        x-transition.opacity @keydown.escape.window="closeModal()"
        class="fixed inset-0 z-[9999] w-screen h-screen overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-[1px]"
        role="dialog" aria-modal="true" aria-labelledby="modal-rincian-title">
        <div @click.outside="closeModal()"
            class="w-full max-w-2xl rounded-2xl bg-white border border-simincas-mist shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
            {{-- Header Gradasi Seragam dengan Pop Up Tindakan --}}
            <div
                class="px-6 py-4 bg-gradient-to-r from-simincas-forest to-simincas-leaf text-white flex items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-simincas-mist text-simincas-forest">
                            Rincian Berkas
                        </span>
                        <span
                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-900">
                            Terverifikasi
                        </span>
                    </div>
                    <h3 id="modal-rincian-title" class="text-base sm:text-lg font-extrabold mt-1.5">
                        Rincian Pemeriksaan &amp; Penerimaan Berkas
                    </h3>
                    <p class="text-xs text-simincas-mist mt-0.5">
                        <span class="font-semibold text-white" x-text="claim.patient_name || '-'"></span>
                        <span> &bull; No. RM: </span>
                        <span class="font-mono" x-text="claim.no_rm || '-'"></span>
                    </p>
                </div>

                <button type="button" @click="closeModal()"
                    class="p-1.5 rounded-lg text-simincas-mist hover:bg-white/15 hover:text-white transition cursor-pointer"
                    aria-label="Tutup modal rincian">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Body --}}
            <form :action="claim.action_url || '#'" method="POST"
                class="p-6 space-y-5 overflow-y-auto flex-1 bg-white">
                @csrf
                <input type="hidden" name="claim_files_id" :value="claim.claim_files_id || ''">
                <input type="hidden" name="decision" value="verified">

                {{-- Kartu Ringkasan Metadata --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-xl border border-simincas-mist bg-simincas-mist/25 p-3">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Unit Asal</div>
                        <div class="text-xs font-extrabold text-simincas-forest mt-1" x-text="claim.unit_name || '-'">
                        </div>
                    </div>

                    <div class="rounded-xl border border-simincas-mist bg-simincas-mist/25 p-3">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Tanggal Layanan</div>
                        <div class="text-xs font-extrabold text-slate-800 font-mono mt-1"
                            x-text="claim.service_date || '-'"></div>
                    </div>

                    <div class="rounded-xl border border-simincas-mist bg-simincas-mist/25 p-3">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Kelengkapan</div>
                        <div class="text-xs font-extrabold text-simincas-forest font-mono mt-1"
                            x-text="checkedCount() + '/' + (claim.checklist_items?.length || 0) + ' item'"></div>
                    </div>
                </div>

                {{-- No. SEP & Banner Penerimaan Casemix --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-xl border border-simincas-mist p-3.5">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Nomor
                            SEP</label>
                        <input type="text" name="no_sep" x-model="claim.no_sep" :readonly="!editMode"
                            :class="editMode ? 'bg-white border-simincas-leaf text-slate-900 ring-2 ring-simincas-mist' :
                                'bg-slate-50 border-slate-200 text-slate-800'"
                            placeholder="(Belum Ada SEP)"
                            class="w-full rounded-xl border px-3 py-2 text-xs font-mono focus:outline-none">
                    </div>

                    <div
                        class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 flex flex-col justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-900">Penerimaan
                                Casemix</div>
                            <div class="text-xs font-bold text-emerald-700 mt-1"
                                x-text="claim.received_label || 'Diterima Casemix & terverifikasi'"></div>
                        </div>
                        <label x-show="editMode"
                            class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-950 cursor-pointer">
                            <input type="checkbox" name="mark_received" value="1" x-model="claim.mark_received"
                                class="rounded border-emerald-400 text-simincas-forest">
                            <span>Tandai sudah diterima</span>
                        </label>
                    </div>
                </div>

                {{-- Checklist Berkas --}}
                <div class="rounded-2xl border border-simincas-mist p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-extrabold uppercase tracking-wider text-simincas-forest">
                                Checklist Dokumen
                            </h4>
                            <p class="text-[11px] text-slate-500">Ringkasan kelengkapan dokumen yang telah diperiksa.
                            </p>
                        </div>
                        <button type="button" @click="editMode = !editMode"
                            class="px-3 py-1.5 rounded-xl border border-simincas-mist bg-simincas-mist/40 hover:bg-simincas-mist text-simincas-forest text-xs font-bold transition cursor-pointer"
                            x-text="editMode ? 'Batal Edit' : 'Mode Edit Checklist'"></button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <template x-for="(doc, idx) in claim.checklist_items" :key="idx">
                            <div class="rounded-xl border p-3 transition"
                                :class="doc.checked ?
                                    'border-emerald-200 bg-emerald-50/50' :
                                    'border-amber-200 bg-amber-50/60'">
                                <input type="hidden" :name="'checklist[' + idx + '][checklist_item_id]'" :value="doc.checklist_item_id || ''">
                                <input type="hidden" :name="'checklist[' + idx + '][checklist_id]'" :value="doc.checklist_id || ''">
                                <input type="hidden" :name="'checklist[' + idx + '][name]'" :value="doc.name || ''">
                                <div class="flex items-center justify-between gap-2">
                                    <label
                                        class="inline-flex items-center gap-2 text-xs font-bold text-slate-900 cursor-pointer">
                                        <input type="checkbox" :name="'checklist[' + idx + '][checked]'" value="1"
                                            x-model="doc.checked" :disabled="!editMode"
                                            class="rounded border-slate-300 text-simincas-forest disabled:opacity-75">
                                        <span x-text="doc.name"></span>
                                    </label>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                        :class="doc.checked ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                        x-text="doc.checked ? 'Lengkap' : 'Kurang'"></span>
                                </div>

                                <div class="mt-2" x-show="!doc.checked || editMode || doc.note">
                                    <template x-if="!editMode">
                                        <p class="text-[11px] text-slate-600">
                                            <span class="font-semibold text-slate-700">Catatan:</span>
                                            <span x-text="doc.note || 'Tidak ada catatan'"></span>
                                        </p>
                                    </template>
                                    <template x-if="editMode">
                                        <input type="text" :name="'checklist[' + idx + '][note]'" x-model="doc.note"
                                            placeholder="Catatan / alasan kendala..."
                                            class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px]">
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Catatan Umum --}}
                <div class="rounded-xl border border-simincas-mist bg-slate-50/60 p-3.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Catatan Verifikasi
                    </div>
                    <template x-if="!editMode">
                        <p class="text-xs text-slate-700"
                            x-text="claim.general_note || 'Berkas telah diperiksa dan dinyatakan lengkap.'"></p>
                    </template>
                    <template x-if="editMode">
                        <textarea name="general_note" rows="2" x-model="claim.general_note"
                            class="w-full rounded-xl border border-simincas-mist bg-white px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-simincas-leaf"></textarea>
                    </template>
                </div>

                {{-- Footer --}}
                <div class="pt-3 border-t border-simincas-mist flex flex-wrap items-center justify-between gap-2">
                    <button type="button" @click="closeModal()"
                        class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                        Tutup
                    </button>

                    <button x-show="editMode" type="submit"
                        class="px-4 py-2 rounded-xl bg-simincas-forest hover:bg-[#37633D] text-white text-xs font-bold transition cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

<script>
    window.simincasRincianModal = window.simincasRincianModal || function() {
        return {
            modalOpen: false,
            editMode: false,
            claim: {
                claim_files_id: null,
                patient_name: '',
                no_rm: '',
                no_sep: '',
                unit_name: '',
                service_date: '',
                received_label: '',
                general_note: '',
                mark_received: true,
                action_url: '#',
                checklist_items: [],
            },

            openModal(payload) {
                const parsed = typeof payload === 'string' ? JSON.parse(payload) : (payload || {});
                this.claim = {
                    claim_files_id: parsed.claim_files_id ?? null,
                    patient_name: parsed.patient_name ?? '-',
                    no_rm: parsed.no_rm ?? '-',
                    no_sep: parsed.no_sep ?? '',
                    unit_name: parsed.unit_name ?? '-',
                    service_date: parsed.service_date ?? '-',
                    received_label: parsed.received_label ?? 'Diterima Casemix & terverifikasi',
                    general_note: parsed.general_note ?? '',
                    mark_received: Boolean(parsed.mark_received ?? true),
                    action_url: parsed.action_url ?? '#',
                    checklist_items: Array.isArray(parsed.checklist_items) ? parsed.checklist_items : [],
                };
                this.editMode = false;
                this.modalOpen = true;
            },

            closeModal() {
                this.modalOpen = false;
                this.editMode = false;
            },

            checkedCount() {
                return (this.claim.checklist_items || []).filter((item) => Boolean(item.checked)).length;
            },
        };
    };
</script>
