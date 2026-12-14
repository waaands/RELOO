{{-- One shared confirmation modal, included once per layout.
     JavaScript upgrades any form carrying data-confirm="..." to use this dialog
     while keeping the original form, method and CSRF token untouched. --}}
<div class="modal fade" id="relooConfirmModal" tabindex="-1" aria-labelledby="relooConfirmModalLabel"
    aria-describedby="relooConfirmModalDescription" aria-hidden="true" data-reloo-confirm-modal>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content reloo-confirm-modal">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="relooConfirmModalLabel" data-reloo-confirm-title>Konfirmasi</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="relooConfirmModalDescription" data-reloo-confirm-message></p>
                <div class="reloo-confirm-reason mt-3" style="display:none;">
                    <label class="form-label small fw-semibold d-block mb-1">Alasan pembatalan</label>
                    <textarea class="form-control" id="relooConfirmModalReason" rows="3" placeholder="Ketik alasan pembatalan pesanan..."></textarea>
                    <div class="invalid-feedback d-block small">Alasan pembatalan wajib diisi.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-reloo-confirm-cancel>Kembali</button>
                <button type="button" class="btn btn-danger" data-reloo-confirm-accept>Batalkan Pesanan</button>
            </div>
        </div>
    </div>
</div>
