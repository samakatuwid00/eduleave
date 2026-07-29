(function($) {

	$(document).ready(function() {
	  $('body').addClass('js');

	  var NAV_BREAKPOINT = 950;
	  var $menu = $('#menu'),
	      $menulink = $('.menu-link'),
	      $body = $('body');

	  function isMobileNav() {
	    return window.matchMedia('(max-width: ' + NAV_BREAKPOINT + 'px)').matches;
	  }

	  function setMenu(open) {
	    $menu.toggleClass('active', open);
	    $menulink.toggleClass('active', open).attr('aria-expanded', open ? 'true' : 'false');
	    // Locks the page behind the panel only while it is open — see .el-nav-open.
	    $body.toggleClass('el-nav-open', open);
	  }

	  function closeMenu() {
	    setMenu(false);
	    $('.el-submenu-toggle').attr('aria-expanded', 'false')
	      .closest('.has-submenu').removeClass('el-open');
	  }

	  $menulink.on('click', function(e) {
	    e.preventDefault();
	    setMenu(!$menu.hasClass('active'));
	  });

	  // Submenu accordions. The theme force-expands every .sub-menu below the
	  // breakpoint, which buried the last items in an inner scroll.
	  $('.el-submenu-toggle').on('click', function(e) {
	    e.preventDefault();
	    var $item = $(this).closest('.has-submenu'),
	        willOpen = !$item.hasClass('el-open');

	    // One open section at a time keeps the panel inside the viewport.
	    $('.has-submenu').not($item).removeClass('el-open')
	      .find('.el-submenu-toggle').attr('aria-expanded', 'false');

	    $item.toggleClass('el-open', willOpen);
	    $(this).attr('aria-expanded', willOpen ? 'true' : 'false');
	  });

	  // Tapping a real destination dismisses the panel. Submenu hash links are
	  // excluded — their own handler closes the panel and then scrolls, and running
	  // both would race over the same state.
	  $menu.on('click', 'a[href]:not([href="#"]):not(.sub-menu a)', function() {
	    if (isMobileNav()) { closeMenu(); }
	  });

	  // Items that open something in place rather than navigating. They are all
	  // href="#", which the selector above deliberately excludes, so without this
	  // the panel stayed open behind the modal they launched.
	  $menu.on('click', '#contact-link, #login-link, #register-link', function() {
	    if (isMobileNav()) { closeMenu(); }
	  });

	  $(document).on('keydown', function(e) {
	    if (e.key === 'Escape' && $menu.hasClass('active')) {
	      closeMenu();
	      $menulink.trigger('focus');
	    }
	  });

	  $(document).on('click', function(e) {
	    if (!$menu.hasClass('active')) { return; }
	    if ($(e.target).closest('#menu, .menu-link').length === 0) { closeMenu(); }
	  });

	  // Leaving mobile widths must not strand the body in a locked state.
	  $(window).on('resize', function() {
	    if (!isMobileNav() && $menu.hasClass('active')) { closeMenu(); }
	  });

	  // Attach the hero video at every width. Deferred rather than skipped: the
	  // .main-banner gradient paints immediately and the 8 MB file streams in
	  // behind it, so it never blocks first paint. Only prefers-reduced-motion
	  // opts out entirely (the CSS hides it in that case too).
	  var video = document.getElementById('bg-video');
	  if (video && video.dataset.src) {
	    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
	      video.src = video.dataset.src;
	      video.load();
	      // iOS ignores the autoplay attribute when the src is set after parse.
	      var playAttempt = video.play();
	      if (playAttempt && typeof playAttempt.catch === 'function') {
	        playAttempt.catch(function () { /* autoplay refused — gradient stands in */ });
	      }
	    }
	  }
	});


	videoPopup();


	$('.owl-carousel').owlCarousel({
	    loop:true,
	    margin:30,
	    nav:true,
	    autoplay:true,
		autoplayTimeout:5000,
		autoplayHoverPause:true,
	    responsive:{
	        0:{
	            items:1
	        },
	        550:{
	            items:2
	        },
	        750:{
	            items:3
	        },
	        1000:{
	            items:4
	        },
	        1200:{
	            items:5
	        }
	    }
	})


	$(".Modern-Slider").slick({
	    autoplay:true,
	    autoplaySpeed:10000,
	    speed:600,
	    slidesToShow:1,
	    slidesToScroll:1,
	    pauseOnHover:false,
	    dots:true,
	    pauseOnDotsHover:true,
	    cssEase:'fade',
	   // fade:true,
	    draggable:false,
	    prevArrow:'<button class="PrevArrow"></button>',
	    nextArrow:'<button class="NextArrow"></button>', 
	});


	$("div.features-post").on("click", function () {
		var $panel = $(this).find("div.content-hide");

		// Close all other content-hide sections
		$("div.content-hide").not($panel).slideUp("medium");
		$("div.features-post").not(this).removeClass("el-open");

		// Toggle the clicked one. The class drives the caret in eduleave-mobile.css.
		$panel.slideToggle("medium");
		$(this).toggleClass("el-open", $panel.is(":hidden"));
	});
	
	$(document).ready(function () {
		// About Us submenu -> open the matching feature panel and scroll to it.
		// The previous version hid '.content-section', a class that exists nowhere in
		// this markup (the panels are .content-hide), and never scrolled at all — so
		// on mobile the menu just closed and the visitor was left on the hero.
		$('.sub-menu a[href^="#"]').on('click', function (e) {
			var targetId = $(this).attr('href');
			if (targetId === '#') { return; }

			var $target = $(targetId);
			if (!$target.length) { return; }

			e.preventDefault();

			var $post = $target.closest('div.features-post');

			// Collapse any other open panel, then open this one.
			$('div.content-hide').not($target).slideUp('medium');
			$('div.features-post').not($post).removeClass('el-open');
			$target.slideDown('medium');
			$post.addClass('el-open');

			// Close the mobile panel first so the scroll target is not behind it.
			if (window.matchMedia('(max-width: 950px)').matches) {
				$('#menu').removeClass('active');
				$('.menu-link').removeClass('active').attr('aria-expanded', 'false');
				$('body').removeClass('el-nav-open');
				$('.el-submenu-toggle').attr('aria-expanded', 'false')
					.closest('.has-submenu').removeClass('el-open');
			}

			// Offset by the 80px fixed header so the card is not tucked underneath it.
			var headerOffset = $('.main-header').outerHeight() || 80;
			$('html, body').animate({
				scrollTop: Math.max(0, $post.offset().top - headerOffset - 12)
			}, 400);
		});
	});

	$(document).ready(function() {
        // Add a click event listener for the login link
        $('#login-link').on('click', function(event) {
            event.preventDefault(); // Prevent default behavior of the link
            window.location.href = '/login'; // Redirect to the login page
        });

        // Add a click event listener for the register link
        $('#register-link').on('click', function(event) {
            event.preventDefault(); // Prevent default behavior of the link
            window.location.href = '/register'; // Redirect to the register page
        });
    });
	
	$( "#tabs" ).tabs();


	(function init() {
	  function getTimeRemaining(endtime) {
	    var t = Date.parse(endtime) - Date.parse(new Date());
	    var seconds = Math.floor((t / 1000) % 60);
	    var minutes = Math.floor((t / 1000 / 60) % 60);
	    var hours = Math.floor((t / (1000 * 60 * 60)) % 24);
	    var days = Math.floor(t / (1000 * 60 * 60 * 24));
	    return {
	      'total': t,
	      'days': days,
	      'hours': hours,
	      'minutes': minutes,
	      'seconds': seconds
	    };
	  }
	  
	  function initializeClock(endtime){
	  var timeinterval = setInterval(function(){
	    var t = getTimeRemaining(endtime);
	    document.querySelector(".days > .value").innerText=t.days;
	    document.querySelector(".hours > .value").innerText=t.hours;
	    document.querySelector(".minutes > .value").innerText=t.minutes;
	    document.querySelector(".seconds > .value").innerText=t.seconds;
	    if(t.total<=0){
	      clearInterval(timeinterval);
	    }
	  },1000);
	}
	initializeClock(((new Date()).getFullYear()+1) + "/1/1")
	})()

  // Get the modal and the "Contacts" link
	var modal = document.getElementById("contactModal");
	var contactLink = document.getElementById("contact-link");
	var closeModal = document.getElementById("closeModal");

	// When the user clicks the "Contacts" link, show the modal
	contactLink.onclick = function(event) {
		event.preventDefault(); // Prevents default action (link navigation)
		modal.style.display = "block";
	}

	// When the user clicks the close button, close the modal
	closeModal.onclick = function() {
		modal.style.display = "none";
	}

	// When the user clicks outside of the modal, close it
	window.onclick = function(event) {
		if (event.target == modal) {
			modal.style.display = "none";
		}
	}

})
(jQuery);

