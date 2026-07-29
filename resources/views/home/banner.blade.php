<section class="section main-banner" id="top" data-section="section1">
    {{-- playsinline: without it iOS Safari refuses inline autoplay and takes over
         fullscreen. preload="none" plus the JS source-swap in custom.js keeps the
         8 MB file off phones entirely; the .main-banner gradient is the hero there. --}}
    <video autoplay muted loop playsinline preload="none" id="bg-video"
           data-src="{{ asset('assets/images/banner-video.mp4') }}"></video>

    <div class="video-overlay header-text">
        <div class="caption">
            
            <h2 class ="mb-2"><em>Time Off</em> Hassle Free</h2>
            <h6 class ="mb-4">For Teaching and Non Teaching Leave Card Monitoring</h6>
            <div class="main-button mt-4">
                <div class="scroll-to-section">
                @if (auth()->check() && auth()->user()->usertype == 'admin')
                    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                @elseif (auth()->check() && auth()->user()->status == 'active')
                    <a href="{{ route('user/dashboard') }}">Dashboard</a>
                @elseif (auth()->check() && auth()->user()->status == 'pending' && auth()->user()->email_verified_at != null)
                    <a href="{{ route('/user/dashboard/warning') }}">Dashboard</a>
                @elseif (auth()->check() && auth()->user()->status == 'rejected')
                <a href="#" id="contact-link" onclick="alert('Your account has been rejected. Please contact the admin.');">Dashboard</a>
                @else
                    <a href="{{ route('register') }}">REGISTER NOW!</a>
                @endif
            </div>
            </div>
        </div>
    </div>
</section>

{{-- The former `html, body { overflow: hidden }` block lived here and was released
     only at 768px, while the nav collapses at 950px — so 769-950px could not scroll
     at all. Scroll locking now happens via body.el-nav-open in eduleave-mobile.css,
     scoped to the moment the mobile menu is actually open. --}}

