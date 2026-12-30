<template x-teleport="body">
    <div x-data="window.simincasPemeriksaanModal()" x-on:open-pemeriksaan-modal.window="openModal($event.detail)" x-show="modalOpen" x-cloak
        x-transition.opacity @keydown.escape.window="closeModal()"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-[1px]" role="dialog"
        aria-modal="true" aria-labelledby="modal-pemeriksaan-title">
        <div @click.outside="closeModal()"
            class="w-full max-w-2xl rounded-2xl bg-white border border-simincas-mist shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div
                class="px-5 py-4 bg-gradient-to-r from-simincas-forest to-simincas-leaf text-white flex items-start justify-between gap-4">
                <div>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-simincas-mist text-simincas-forest">
                        Casemix / Verifikasi
                    </span>
                    <h3 id="modal-pemeriksaan-title" class="text-base sm:text-lg font-extrabold mt-1">
                        Pemeriksaan &amp; Input Penerimaan Berkas
                    </h3>
                    <p class="text-xs text-simincas-mist mt-0.5">
                        <span class="font-semibold text-white" x-text="activeClaim.patient_name || '-'"></span>
                        <span> &bull; No. RM: </span>
                        <span class="font-mono" x-text="activeClaim.no_rm || '-'"></span>
                    </p>
                </div>

                <button type="button" @click="closeModal()"
                    class="p-1.5 rounded-lg text-simincas-mist hover:bg-white/15 hover:text-white transition"
                    aria-label="Tutup modal">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form :action="activeClaim.action_url || '#'" method="POST" class="p-5 space-y-5 overflow-y-auto flex-1">
                @csrf
                <input type="hidden" name="claim_files_id" :value="activeClaim.claim_files_id || ''">
                <input type="hidden" name="decision" x-model="decision">

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-xl border border-simincas-mist bg-simincas-mist/25 p-3">
                        <div class="text-[10px] font-bold uppercase text-slate-500">Unit Asal</div>
                        <div class="text-xs font-bold text-simincas-forest mt-0.5"
                            x-text="activeClaim.unit_name || '-'">
                        </div>
                    </div>
                    <div class="rounded-xl border border-simincas-mist bg-simincas-mist/25 p-3">
                        <div class="text-[10px] font-bold uppercase text-slate-500">Tanggal Layanan</div>
                        <div class="text-xs font-bold text-slate-800 mt-0.5" x-text="activeClaim.service_date || '-'">
                        </div>
                    </div>
                    <div class="rounded-xl border border-simincas-mist bg-simincas-mist/25 p-3">
                        <div class="text-[10px] font-bold uppercase text-slate-500">Status Saat Ini</div>
                        <div class="mt-1">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                                :class="statusBadgeClass(activeClaim.status)"
                                x-text="statusLabel(activeClaim.status)"></span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor SEP</label>
                        <input type="text" name="no_sep" x-model="activeClaim.no_sep"
                            placeholder="Contoh: 0301R0011226V000101"
                            class="w-full rounded-xl border border-simincas-mist px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-simincas-leaf">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Penerimaan di Ruang Casemix</label>
                        <div
                            class="rounded-xl border border-dashed border-simincas-leaf/60 bg-simincas-mist/20 px-3 py-2 text-xs text-simincas-forest flex items-center justify-between gap-2">
                            <span x-text="activeClaim.received_label || 'Belum dicatat penerimaannya'"></span>
                            <label class="inline-flex items-center gap-1.5 font-semibold cursor-pointer shrink-0">
                                <input type="checkbox" name="mark_received" value="1"
                                    x-model="activeClaim.mark_received" class="rounded text-simincas-forest">
                                <span>Diterima</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-simincas-mist p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-extrabold uppercase tracking-wide text-simincas-forest">
                                Checklist Berkas &amp; Catatan Kendala
                            </h4>
                            <p class="text-[11px] text-slate-500">
                                Progress: <span class="font-mono font-bold"
                                    x-text="(activeClaim.checklist_done || 0) + '/' + (activeClaim.checklist_total || 0)"></span>
                                item
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <template x-for="(doc, idx) in activeClaim.checklist_items" :key="idx">
                            <div class="rounded-xl border border-slate-200 p-2.5 space-y-1.5 bg-slate-50/50">
                                <input type="hidden" :name="'checklist[' + idx + '][checklist_item_id]'" :value="doc.checklist_item_id || ''">
                                <input type="hidden" :name="'checklist[' + idx + '][checklist_id]'" :value="doc.checklist_id || ''">
                                <input type="hidden" :name="'checklist[' + idx + '][name]'" :value="doc.name || ''">
                                <label
                                    class="flex items-center gap-2 text-xs font-semibold text-slate-800 cursor-pointer">
                                    <input type="checkbox" :name="'checklist[' + idx + '][checked]'" value="1"
                                        x-model="doc.checked" class="rounded text-simincas-forest">
                                    <span x-text="doc.name"></span>
                                </label>
                                <input type="text" :name="'checklist[' + idx + '][note]'" x-model="doc.note"
                                    placeholder="Catatan / alasan kendala..."
                                    class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px]">
                            </div>
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan / Umpan Balik Umum</label>
                        <textarea name="general_note" rows="2" x-model="activeClaim.general_note"
                            placeholder="Tuliskan catatan revisi atau keterangan verifikasi..."
                            class="w-full rounded-xl border border-simincas-mist px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-simincas-leaf"></textarea>
                    </div>
                </div>

                <div class="pt-2 border-t border-simincas-mist flex flex-wrap items-center justify-between gap-2">
                    <button type="button" @click="closeModal()"
                        class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                        Tutup
                    </button>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" @click="decision = 'revision_needed'"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition">
                            Kirim Umpan Balik (Perlu Revisi)
                        </button>
                        <button type="submit" @click="decision = 'verified'"
                            class="px-4 py-2 rounded-xl bg-simincas-forest hover:bg-[#37633D] text-white text-xs font-bold transition">
                            Verifikasi / Selesai
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>


<script>
    window.simincasPemeriksaanModal = window.simincasPemeriksaanModal || function() {
        return {
            modalOpen: false,
            decision: 'verified',
            activeClaim: {
                claim_files_id: null,
                patient_name: '',
                no_rm: '',
                no_sep: '',
                unit_name: '',
                service_date: '',
                status: '',
                general_note: '',
                checklist_done: 0,
                checklist_total: 0,
                mark_received: false,
                received_label: '',
                action_url: '#',
                checklist_items: [],
            },

            openModal(payload) {
                const parsed = typeof payload === 'string' ? JSON.parse(payload) : (payload || {});
                this.activeClaim = {
                    claim_files_id: parsed.claim_files_id ?? null,
                    patient_name: parsed.patient_name ?? '-',
                    no_rm: parsed.no_rm ?? '-',
                    no_sep: parsed.no_sep ?? '',
                    unit_name: parsed.unit_name ?? '-',
                    service_date: parsed.service_date ?? '-',
                    status: parsed.status ?? 'Belum Lengkap',
                    general_note: parsed.general_note ?? '',
                    checklist_done: parsed.checklist_done ?? 0,
                    checklist_total: parsed.checklist_total ?? 0,
                    mark_received: Boolean(parsed.mark_received),
                    received_label: parsed.received_label ?? 'Belum dicatat penerimaannya',
                    action_url: parsed.action_url ?? '#',
                    checklist_items: Array.isArray(parsed.checklist_items) ? parsed.checklist_items : [],
                };
                this.decision = 'verified';
                this.modalOpen = true;
            },

            closeModal() {
                this.modalOpen = false;
            },

            statusLabel(status) {
                const map = {
                    verified: 'Terverifikasi',
                    Terverifikasi: 'Terverifikasi',
                    submitted: 'Terkumpul',
                    Terkumpul: 'Terkumpul',
                    revision_needed: 'Perlu Revisi',
                    'Perlu Revisi': 'Perlu Revisi',
                    'Menunggu SEP': 'Menunggu SEP',
                    'Belum Lengkap': 'Belum Lengkap',
                };
                return map[status] || status || '-';
            },

            statusBadgeClass(status) {
                const map = {
                    verified: 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-300',
                    Terverifikasi: 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-300',
                    submitted: 'bg-sky-100 text-sky-800 ring-1 ring-sky-300',
                    Terkumpul: 'bg-sky-100 text-sky-800 ring-1 ring-sky-300',
                    revision_needed: 'bg-rose-100 text-rose-800 ring-1 ring-rose-300',
                    'Perlu Revisi': 'bg-rose-100 text-rose-800 ring-1 ring-rose-300',
                    'Menunggu SEP': 'bg-amber-100 text-amber-800 ring-1 ring-amber-300',
                    'Belum Lengkap': 'bg-amber-100 text-amber-800 ring-1 ring-amber-300',
                };
                return map[status] || 'bg-slate-100 text-slate-700 ring-1 ring-slate-300';
            },
        };
    };
</script>
