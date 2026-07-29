<!-- Remarks Modal -->
<div id="remarksModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="moreInfoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="moreInfoModalLabel"><strong>Remarks</strong></h3>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" id="modalCloseBtn">
                <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
            </div>
            <div class="modal-footer">
                <button class="btn btn-danger" data-dismiss="modal" id="modalCloseButton" title="View">Close</button>
            </div>
        </div>
    </div>
</div>
{{-- The .btn-remarks handler lives in user/footer.blade.php, which is where jQuery loads. --}}
