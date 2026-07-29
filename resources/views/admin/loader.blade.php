{{--
  Page loader.

  Styling lives in public/assets/css/eduleave-loader.css, linked from
  admin/head.blade.php, user/head.blade.php and each auth view.
  Behaviour lives in public/assets/js/eduleave-loader.js.
--}}

<div class="loader">
  <img src="{{ asset('assets/images/icons8-leave-48.png') }}" alt="Loading...">
  <div class="loading-text">Loading...</div>
</div>

<script src="{{ asset('assets/js/eduleave-loader.js') }}"></script>
