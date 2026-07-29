<!-- More Info Modal -->
<div id="moreInfoModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="moreInfoModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h3 class="modal-title" id="moreInfoModalLabel"><strong>Your Information</strong></h3>
        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close" id="modalCloseBtn">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p><strong>Name:</strong> <span id="modalName"></span></p>
        <p><strong>Email:</strong> <span id="modalEmail"></span></p>
        <p><strong>Position:</strong> <span id="modalPosition"></span></p>
        <p><strong>Date Employed:</strong> <span id="modalDateEmployed"></span></p>
        <p><strong>Sex:</strong> <span id="modalSex"></span></p>
        <p><strong>Date of Birth:</strong> <span id="modalDateOfBirth"></span></p>
        <p><strong>Place of Birth:</strong> <span id="modalPlaceOfBirth"></span></p>
        <p><strong>Employee Number:</strong> <span id="modalEmployeeNumber"></span></p>
        <p><strong>Station:</strong> <span id="modalStation"></span></p>
        <p><strong>Civil Status:</strong> <span id="modalCivilStatus"></span></p>
        <p><strong>Account Status:</strong> <span id="modalStatus"></span></p>
      </div>
      <div class="modal-footer">
        <button class="btn btn-danger" data-bs-dismiss="modal" id="modalCloseButton" title="View">Close</button>
      </div>
    </div>
  </div>
</div>
{{-- Bootstrap 5 is loaded from user/footer.blade.php, not here. It must come
     AFTER the local v4.6.0 bundle, and 4.6 also assigns window.bootstrap — so a
     tag in this partial would be overwritten, since footer renders later. --}}

