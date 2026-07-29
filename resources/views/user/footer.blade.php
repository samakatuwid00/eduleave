<footer class="application-footer">
  <p>&copy; {{ now()->year }} EduLeave. All rights reserved.</p>
</footer>

<style>
  .application-footer {
    position: static !important;
    top: auto !important;
    right: auto !important;
    bottom: auto !important;
    left: auto !important;
    display: block !important;
    float: none !important;
    clear: both !important;
    width: auto !important;
    margin: 24px 10px 10px 290px !important;
    padding: 16px 20px !important;
    box-sizing: border-box;
    text-align: center;
  }

  .application-footer p {
    margin: 0 !important;
  }

  .mini-sidebar .application-footer {
    margin-left: 110px !important;
  }

  @media (max-width: 991.98px) {
    .application-footer,
    .mini-sidebar .application-footer {
      margin-left: 10px !important;
    }
  }
</style>

<!-- Scripts -->
<script src="{{ asset('usercss/assets/js/jquery-3.6.0.min.js') }}"></script>
<script src="{{ asset('usercss/assets/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('usercss/assets/js/jquery.slimscroll.js') }}"></script>
<script src="{{ asset('usercss/assets/js/select2.min.js') }}"></script>
<script src="{{ asset('usercss/assets/js/moment.min.js') }}"></script>
<script src="{{ asset('usercss/assets/js/fullcalendar.min.js') }}"></script>
<script src="{{ asset('usercss/assets/js/jquery.fullcalendar.js') }}"></script>
<script src="{{ asset('usercss/assets/plugins/morris/morris.min.js') }}"></script>
<script src="{{ asset('usercss/assets/plugins/raphael/raphael-min.js') }}"></script>
<script src="{{ asset('usercss/assets/js/apexcharts.js') }}"></script>
<script src="{{ asset('usercss/assets/js/chart-data.js') }}"></script>
<script src="{{ asset('usercss/assets/js/app.js') }}"></script>
<script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/pdfmake@0.1.53/build/pdfmake.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/pdfmake@0.1.53/build/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
<script src="{{ asset('admincss/assets/js/admin-shell.js') }}"></script>
<script src="{{ asset('usercss/assets/js/custom.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Include AlertifyJS JS -->
<script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.13.1/build/alertify.min.js"></script>

{{-- NOT a duplicate of usercss/assets/js/bootstrap.bundle.min.js above, which is
     v4.6.0. This is Bootstrap 5, and it must load AFTER it: 4.6 also assigns
     window.bootstrap, so whichever loads last owns that global. The remarks
     handler below calls `new bootstrap.Modal()`, and user/more_info.blade.php
     uses data-bs-dismiss — both 5.x only.
     See docs/improvements/bootstrap-version-audit.md. --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
  // Remarks modal (markup in user/remarks-modal.blade.php). Delegated, so it is
  // a no-op on pages that include this footer without the modal.
  $(document).on('click', '.btn-remarks', function () {
    $.ajax({
      url: '/get-remarks',
      type: 'GET',
      data: { id: $(this).data('id'), cardType: $(this).data('card-type') },
      success: function (response) {
        // .text() — remarks are operator-entered free text and must never render as HTML
        $('#remarksModal .modal-body').empty().append($('<p>').text(response.remarks || ''));
        new bootstrap.Modal(document.getElementById('remarksModal')).show();
      },
      error: function (xhr, status, error) {
        console.error('Error fetching remarks:', error);
      }
    });
  });

  // Set AlertifyJS notification position
  alertify.set('notifier', 'position', 'top-right');

  // Check if login_success session variable exists using Blade syntax and passing it to JavaScript
  @if(session('login_success'))
    window.onload = function() {
        alertify.success('Welcome To Your Dashboard!');
    };
    // Remove the session variable after showing the notification
    @php session()->forget('login_success'); @endphp
  @endif
</script>
