<dialog id="nfmReceiptsDialog" class="nfm-dialog nfm-receipt-dialog" aria-labelledby="nfmReceiptsTitle">
    <header class="nfm-dialog-head">
        <div><span class="nf-kicker">NELFUND / Receipts</span><h2 id="nfmReceiptsTitle">Download receipts</h2><p>Individual PDF receipts in a ZIP archive, using your applied payment filters.</p></div>
        <button type="button" class="nfm-close" data-nfm-receipt-close aria-label="Close"><i class="fas fa-times"></i></button>
    </header>
    <div class="nfm-dialog-content">
        <div class="nfm-receipt-status" id="nfmReceiptLoading" role="status"><span class="nfm-spinner"></span><strong>Finding matching receipts…</strong></div>
        <div id="nfmReceiptError" class="nfm-message nfm-error" role="alert" hidden></div>
        <div id="nfmReceiptPlan" hidden>
            <div class="nfm-receipt-summary">
                <span class="nf-icon green"><i class="fas fa-file-pdf"></i></span>
                <div><small>Paid NELFUND receipts</small><strong id="nfmReceiptTotal">0</strong><small id="nfmReceiptSession"></small></div>
                <span class="nf-pill" id="nfmReceiptParts"></span>
            </div>
            <p class="nfm-hint" id="nfmReceiptNote"></p>
            <div class="nf-field" id="nfmReceiptPartField" hidden>
                <label for="nfmReceiptPart">Choose a ZIP part</label>
                <select class="nf-select" id="nfmReceiptPart"></select>
                <small id="nfmReceiptPartCount"></small>
            </div>
            <div class="nfm-receipt-status" id="nfmReceiptProgress" hidden role="status"><span class="nfm-spinner"></span><strong id="nfmReceiptProgressText">Preparing your ZIP…</strong></div>
            <div class="nfm-receipt-done" id="nfmReceiptDone" role="status" aria-live="polite" hidden></div>
        </div>
        <div class="nf-empty" id="nfmReceiptEmpty" hidden><i class="fas fa-file-pdf"></i><strong>No matching receipts</strong>Change the payment filters and try again.</div>
    </div>
    <footer class="nfm-dialog-footer">
        <span id="nfmReceiptFooter">Each receipt is generated from the recorded payment.</span>
        <div><button type="button" class="nf-btn" data-nfm-receipt-close>Close</button><button type="button" class="nf-btn nf-primary" id="nfmReceiptDownload" disabled><i class="fas fa-download"></i> Download ZIP</button></div>
    </footer>
</dialog>
