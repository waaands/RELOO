{{-- Shared interactive confirmation modal for destructive (#DC3545) and warning (#FFC107) actions.
     JavaScript upgrades any form carrying data-confirm="..." to use this dialog
     while keeping the original form, method and CSRF token untouched. --}}
<div class="modal fade" id="relooConfirmModal" tabindex="-1" aria-labelledby="relooConfirmModalLabel"
    aria-describedby="relooConfirmModalDescription" aria-hidden="true" data-reloo-confirm-modal>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content reloo-confirm-modal">
            <div class="modal-header border-0 pb-2 pt-3 px-4">
                <div class="d-flex align-items-center gap-3">
                    <span class="reloo-confirm-badge reloo-confirm-badge--danger" data-reloo-confirm-badge aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </span>
                    <h2 class="modal-title fs-5 mb-0 fw-bold" id="relooConfirmModalLabel" data-reloo-confirm-title>Konfirmasi</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body px-4 py-2">
                <p class="mb-0 text-secondary" id="relooConfirmModalDescription" data-reloo-confirm-message></p>
                <div class="reloo-confirm-reason mt-3" style="display:none;">
                    <label class="form-label small fw-semibold d-block mb-1" for="relooConfirmModalReason">Alasan pembatalan</label>
                    <textarea class="form-control" id="relooConfirmModalReason" rows="3" placeholder="Ketik alasan pembatalan pesanan..."></textarea>
                    <div class="invalid-feedback d-block small">Alasan pembatalan wajib diisi.</div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-3 pt-2 gap-2">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal" data-reloo-confirm-cancel>Kembali</button>
                <button type="button" class="btn btn-danger" data-reloo-confirm-accept>Batalkan Pesanan</button>
            </div>
        </div>
    </div>
</div>
