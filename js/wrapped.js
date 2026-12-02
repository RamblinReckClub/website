// Reck Club Wrapped story (partials/wrappedStory.php). Plays the slides in order like
// Spotify Wrapped: each runs for its data-dur seconds, shown by the bars at the top.
// Tap the right of the card (or press the right arrow) for the next slide, the left
// for the previous one; hold anywhere, or press space, to pause. Swiping works too,
// and swiping down or pressing Escape closes it.
(function () {
	var root = document.getElementById('ws');
	if (!root) { return; }

	var stage  = root.querySelector('.ws-stage');
	var slides = Array.prototype.slice.call(root.querySelectorAll('.ws-slide'));
	var bars   = root.querySelector('.ws-bars');
	var pauseButton = root.querySelector('[data-ws-pause]');
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	var index = -1;
	var pausedByButton = false, holding = false, holdTimer = null, press = null, swallowClickUntil = 0;
	var lastFocus = null;

	slides.forEach(function (slide) {
		var seg = document.createElement('i');
		seg.appendChild(document.createElement('b'));
		bars.appendChild(seg);
		slide.setAttribute('aria-hidden', 'true');
	});
	var segs = Array.prototype.slice.call(bars.children);
	segs.forEach(function (seg) {
		seg.firstChild.addEventListener('animationend', function () { show(index + 1); });
	});

	function isPaused() { return pausedByButton || holding || document.hidden; }

	function syncPause() {
		root.classList.toggle('paused', isPaused());
		pauseButton.innerHTML = pausedByButton ? '<i class="fas fa-play" aria-hidden="true"></i>' : '<i class="fas fa-pause" aria-hidden="true"></i>';
		pauseButton.setAttribute('aria-label', pausedByButton ? 'Play' : 'Pause');
	}

	function format(n) { return n.toLocaleString('en-US'); }

	// Numbers count up from zero, starting with their line and holding while paused.
	function countUp(slide) {
		Array.prototype.forEach.call(slide.querySelectorAll('[data-to]'), function (el) {
			var to = parseInt(el.getAttribute('data-to'), 10) || 0;
			var token = {};
			el.wsToken = token;
			if (reduceMotion) { el.textContent = format(to); return; }
			var delay = (parseFloat(el.getAttribute('data-delay')) || 0) * 1000;
			var start = null, last = null;
			el.textContent = format(0);
			requestAnimationFrame(function tick(now) {
				if (el.wsToken !== token) { return; }
				if (start === null) { start = now + delay; }
				if (last !== null && isPaused()) { start += now - last; }
				last = now;
				var t = Math.min(1, Math.max(0, (now - start) / 1400));
				el.textContent = format(Math.round(to * (1 - Math.pow(1 - t, 3))));
				if (t < 1) { requestAnimationFrame(tick); }
			});
		});
	}

	function show(n) {
		if (n >= slides.length) { return; }
		if (n < 0) { n = 0; }
		if (index >= 0) {
			slides[index].classList.remove('on');
			slides[index].setAttribute('aria-hidden', 'true');
		}
		index = n;
		var slide = slides[n];
		void slide.offsetWidth;  // so its animations play again on a revisit
		slide.classList.add('on');
		slide.removeAttribute('aria-hidden');
		stage.setAttribute('data-tone', slide.getAttribute('data-tone') || 'dark');

		var dur = parseFloat(slide.getAttribute('data-dur')) || 0;
		segs.forEach(function (seg, i) { seg.className = (i < n || (i === n && dur === 0)) ? 'done' : ''; });
		if (dur > 0) {
			void segs[n].offsetWidth;
			segs[n].firstChild.style.animationDuration = dur + 's';
			segs[n].className = 'now';
		}
		countUp(slide);
	}

	function open() {
		lastFocus = document.activeElement;
		root.hidden = false;
		document.documentElement.classList.add('ws-open');
		pausedByButton = false;
		syncPause();
		show(0);
		root.querySelector('[data-ws-close]').focus();
	}

	function close() {
		if (index >= 0) { slides[index].classList.remove('on'); }
		index = -1;
		root.hidden = true;
		document.documentElement.classList.remove('ws-open');
		if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
	}

	// Taps, holds and swipes on the card, with a finger or a mouse. A press longer than
	// a moment is a hold: paused until let go. A drag is a swipe: sideways moves between
	// slides, down closes the story, like stories on a phone.
	stage.addEventListener('pointerdown', function (e) {
		if (e.button > 0 || e.target.closest('button, a')) { press = null; return; }
		press = { x: e.clientX, y: e.clientY, held: false };
		try { stage.setPointerCapture(e.pointerId); } catch (err) {}
		clearTimeout(holdTimer);
		holdTimer = setTimeout(function () { if (press) { press.held = true; holding = true; syncPause(); } }, 250);
	});
	function release(e, act) {
		clearTimeout(holdTimer);
		var p = press;
		press = null;
		if (!p) { return; }
		if (p.held) { holding = false; syncPause(); }
		if (!act) { return; }
		var dx = e.clientX - p.x, dy = e.clientY - p.y;
		if (dy > 80 && dy > Math.abs(dx)) { close(); return; }
		if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) { show(index + (dx < 0 ? 1 : -1)); }
		else if (p.held || Math.abs(dx) > 12 || Math.abs(dy) > 12) { return; }
		else {
			var box = stage.getBoundingClientRect();
			show(index + ((e.clientX - box.left < box.width * .3) ? -1 : 1));
		}
		// A phone follows a tap with a click on whatever is now under the finger, which
		// can be a button on the slide that just appeared. That click is swallowed.
		swallowClickUntil = Date.now() + 700;
	}
	stage.addEventListener('pointerup', function (e) { release(e, true); });
	stage.addEventListener('pointercancel', function (e) { release(e, false); });
	stage.addEventListener('contextmenu', function (e) { e.preventDefault(); });
	root.addEventListener('click', function (e) {
		if (Date.now() < swallowClickUntil && e.target.closest('.ws-slides')) { e.preventDefault(); e.stopPropagation(); }
		swallowClickUntil = 0;
	}, true);

	pauseButton.addEventListener('click', function () { pausedByButton = !pausedByButton; syncPause(); });
	root.querySelector('[data-ws-prev]').addEventListener('click', function () { show(index - 1); });
	root.querySelector('[data-ws-next]').addEventListener('click', function () { show(index + 1); });
	Array.prototype.forEach.call(root.querySelectorAll('[data-ws-close]'), function (b) { b.addEventListener('click', close); });
	Array.prototype.forEach.call(root.querySelectorAll('[data-ws-replay]'), function (b) { b.addEventListener('click', function () { show(0); }); });
	Array.prototype.forEach.call(document.querySelectorAll('[data-ws-open]'), function (b) { b.addEventListener('click', open); });

	document.addEventListener('keydown', function (e) {
		if (root.hidden) { return; }
		if (e.key === 'ArrowRight') { e.preventDefault(); show(index + 1); }
		else if (e.key === 'ArrowLeft') { e.preventDefault(); show(index - 1); }
		else if (e.key === 'Escape') { e.preventDefault(); close(); }
		else if (e.key === ' ' && !e.target.closest('button')) { e.preventDefault(); pausedByButton = !pausedByButton; syncPause(); }
		else if (e.key === 'Tab') {
			// Keep focus inside the story while it is open.
			var focusable = Array.prototype.filter.call(root.querySelectorAll('button'), function (b) { return b.offsetParent !== null; });
			var firstButton = focusable[0], lastButton = focusable[focusable.length - 1];
			if (e.shiftKey && document.activeElement === firstButton) { e.preventDefault(); lastButton.focus(); }
			else if (!e.shiftKey && document.activeElement === lastButton) { e.preventDefault(); firstButton.focus(); }
		}
	});
	document.addEventListener('visibilitychange', syncPause);

	if (root.getAttribute('data-autoplay') === '1') { open(); }
})();
