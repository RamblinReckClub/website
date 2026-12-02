<?php
	// The Wrapped story: one slide per stat, tapped through like Spotify Wrapped. It
	// opens over the summary page on load; js/wrapped.js runs it and css/wrapped.css
	// animates it. Slides whose stat a member does not have are left out.
	// Expects $w (with events), $year, and the w_* helpers from wrapped.php.

	// Shapes behind a slide. Each is [kind, left, top, size, colour, delay, tilt];
	// kinds are c(ircle), r(ing), q (half circle) and b (pill).
	function ws_shapes($set) {
		$sets = array(
			'a' => array(array('c', '52%', '-14%', '78cqw', 'var(--a1)', .1), array('r', '-24%', '64%', '62cqw', 'var(--a2)', .35),
			             array('c', '8%', '9%', '13cqw', 'var(--a2)', .55), array('b', '46%', '88%', '74cqw', 'var(--a3)', .2, '-16deg')),
			'b' => array(array('q', '-18%', '-4%', '70cqw', 'var(--a1)', .1, '180deg'), array('c', '70%', '74%', '52cqw', 'var(--a3)', .3),
			             array('r', '76%', '6%', '24cqw', 'var(--a2)', .5), array('b', '-30%', '90%', '80cqw', 'var(--a2)', .25, '12deg')),
			'c' => array(array('r', '58%', '-10%', '60cqw', 'var(--a1)', .1), array('c', '-20%', '78%', '56cqw', 'var(--a2)', .3),
			             array('b', '62%', '84%', '60cqw', 'var(--a3)', .45, '-28deg'), array('c', '84%', '40%', '10cqw', 'var(--a2)', .6)),
			'd' => array(array('c', '-26%', '-12%', '64cqw', 'var(--a3)', .1), array('q', '50%', '86%', '72cqw', 'var(--a1)', .3),
			             array('r', '80%', '20%', '18cqw', 'var(--a2)', .5), array('c', '6%', '82%', '12cqw', 'var(--a1)', .6)),
		);
		$h = '<div class="ws-shapes" aria-hidden="true">';
		foreach ($sets[$set] as $i => $s) {
			$h .= '<span class="ws-'.$s[0].'" style="--x:'.$s[1].';--y:'.$s[2].';--s:'.$s[3].';--c:'.$s[4].';--d:'.$s[5].';--n:'.$i.(isset($s[6]) ? ';--r:'.$s[6] : '').'"></span>';
		}
		return $h.'</div>';
	}

	// A number that counts up from zero when its slide opens.
	function ws_count($n, $delay) {
		return '<span data-to="'.(int)$n.'" data-delay="'.$delay.'">'.number_format($n).'</span>';
	}

	$name     = w_e($w['member']['firstName']);
	$me       = w_e(wrapped_initials($w['member']['firstName'], $w['member']['lastName']));
	$first    = $w['first'];
	$last     = $w['last'];
	$pals     = $w['companions'];
	$series   = $w['series'];
	$fan      = $w['topFan'];
	$cuts     = $w['deepCuts'];
	$big      = $w['biggestCrowd'];
	$bigDay   = $w['bigDay'];
	$typeMax  = max($w['types']);
	$monthMax = max($w['months']);
	$months   = array('J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D');

	// Twins and RPs in one list of pairs; a twin who is the same both semesters is one.
	$pairs = array();
	foreach ($w['twins'] as $t) {
		$who = $t['firstName'].' '.$t['lastName'];
		if (count($pairs) > 0 && $pairs[0]['who'] === $who) { $pairs[0]['label'] = 'Your twin all year'; $pairs[0]['n'] += $t['shared']; continue; }
		$pairs[] = array('label' => $t['label'].' twin', 'who' => $who, 'first' => $t['firstName'], 'last' => $t['lastName'], 'n' => $t['shared']);
	}
	if ($w['rp']) {
		$pairs[] = array('label' => 'Your RP', 'who' => $w['rp']['firstName'].' '.$w['rp']['lastName'], 'first' => $w['rp']['firstName'], 'last' => $w['rp']['lastName'], 'n' => $w['rp']['together']);
	}
	foreach (array_slice($w['rpOf'], 0, 2) as $p) {
		$pairs[] = array('label' => 'You are their RP', 'who' => $p['firstName'].' '.$p['lastName'], 'first' => $p['firstName'], 'last' => $p['lastName'], 'n' => $p['together']);
	}
	$pairs = array_slice($pairs, 0, 3);
?>
<div class="ws" id="ws" role="dialog" aria-modal="true" aria-label="Your <?php echo $year; ?> Reck Club Wrapped" data-autoplay="1" hidden>
	<button type="button" class="ws-arrow ws-prev" data-ws-prev aria-label="Previous"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
	<div class="ws-stage">
		<div class="ws-bars" aria-hidden="true"></div>
		<div class="ws-top">
			<span class="ws-brand">Reck Club Wrapped</span>
			<button type="button" class="ws-btn" data-ws-pause aria-label="Pause"><i class="fas fa-pause" aria-hidden="true"></i></button>
			<button type="button" class="ws-btn" data-ws-close aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
		</div>
		<div class="ws-slides" aria-live="polite">

			<section class="ws-slide" data-dur="5">
				<?php echo ws_shapes('a'); ?>
				<div class="ws-body ws-center">
					<p class="ws-k ws-a" style="--d:.2">Ramblin&rsquo; Reck Club</p>
					<p class="ws-mega ws-a ws-zoom" style="--d:.45"><?php echo $year; ?></p>
					<p class="ws-h ws-a" style="--d:1.1">Wrapped</p>
					<p class="ws-p ws-a" style="--d:1.7"><?php echo $name; ?>, let&rsquo;s look back at your year with the Reck.</p>
				</div>
				<p class="ws-hint ws-a" style="--d:2.6">Tap to keep going</p>
			</section>

			<section class="ws-slide ws-t-gold" data-tone="light" data-dur="6">
				<?php echo ws_shapes('b'); ?>
				<div class="ws-body">
					<p class="ws-k ws-a" style="--d:.2">Where it started</p>
					<p class="ws-h ws-a" style="--d:.4">It all began on <?php echo date('F j', strtotime($first['eventDate'])); ?></p>
					<p class="ws-p ws-a" style="--d:.8">at <?php echo w_e($first['eventName']); ?>.</p>
					<?php if ($w['events'] >= 2): ?>
						<?php if ($first['eventDate'] !== $last['eventDate']): ?>
						<div class="ws-line ws-a" style="--d:1"><i></i><b></b><i></i></div>
						<div class="ws-ends ws-a" style="--d:1"><span><?php echo date('M j', strtotime($first['eventDate'])); ?></span><span><?php echo date('M j', strtotime($last['eventDate'])); ?></span></div>
						<?php endif; ?>
						<p class="ws-p ws-a" style="--d:2.4"><?php echo w_n($w['events'] - 1, 'event'); ?> later, you closed it out at <?php echo w_e($last['eventName']); ?>.</p>
					<?php endif; ?>
				</div>
			</section>

			<section class="ws-slide" data-dur="6">
				<?php echo ws_shapes('c'); ?>
				<div class="ws-body">
					<p class="ws-k ws-a" style="--d:.2">This year you showed up</p>
					<p class="ws-mega ws-a ws-zoom" style="--d:.4"><?php echo ws_count($w['events'], .5); ?></p>
					<p class="ws-h ws-a" style="--d:.9"><?php echo ($w['events'] == 1) ? 'time' : 'times'; ?></p>
					<p class="ws-p ws-a" style="--d:1.6">
						<?php if ($w['points'] > 0): ?>
							That&rsquo;s <b class="ws-accent"><?php echo ws_count($w['points'], 1.6); ?> points</b><?php if ($w['perWeek'] >= 1): ?>, and about <?php echo (int)$w['perWeek']; ?> event<?php echo ($w['perWeek'] == 1) ? '' : 's'; ?> a week<?php endif; ?>.
						<?php elseif ($w['perWeek'] >= 1): ?>
							That&rsquo;s about <?php echo (int)$w['perWeek']; ?> event<?php echo ($w['perWeek'] == 1) ? '' : 's'; ?> a week.
						<?php else: ?>
							<?php echo ($w['events'] == 1) ? 'It was better with you there.' : 'Every one of them was better with you there.'; ?>
						<?php endif; ?>
						<?php if ($w['events'] > $w['clubAverage']): ?>The average member made it to <?php echo (int)$w['clubAverage']; ?>.<?php endif; ?>
					</p>
				</div>
			</section>

			<?php if ($w['topPercent'] <= 50): ?>
			<section class="ws-slide ws-t-tech" data-tone="light" data-dur="5">
				<?php echo ws_shapes('d'); ?>
				<div class="ws-body ws-center">
					<?php if ($w['rank'] == 1): ?>
						<p class="ws-p ws-a" style="--d:.2">That makes you</p>
						<p class="ws-mega ws-a ws-zoom" style="--d:.5">#1</p>
						<p class="ws-h2 ws-a" style="--d:1.2">in the whole club.</p>
						<p class="ws-p ws-a" style="--d:1.8">Nobody made it to more events in <?php echo $year; ?>. Not one of the other <?php echo (int)$w['clubSize'] - 1; ?>.</p>
					<?php else: ?>
						<p class="ws-p ws-a" style="--d:.2">That puts you in the</p>
						<p class="ws-mega ws-mid ws-a ws-zoom" style="--d:.5">top <?php echo ws_count($w['topPercent'], .6); ?>%</p>
						<p class="ws-h2 ws-a" style="--d:1.2">of the whole club.</p>
						<p class="ws-p ws-a" style="--d:1.8"><?php echo w_ord($w['rank']); ?> of <?php echo (int)$w['clubSize']; ?> members who checked off an event in <?php echo $year; ?>.</p>
					<?php endif; ?>
				</div>
			</section>
			<?php endif; ?>

			<?php if ($w['crossedPaths'] > 0): ?>
			<section class="ws-slide ws-t-cream" data-tone="light" data-dur="7">
				<div class="ws-body">
					<p class="ws-k ws-a" style="--d:.2">Along the way</p>
					<p class="ws-h2 ws-a" style="--d:.4">You crossed paths with</p>
					<p class="ws-mega ws-mid ws-a ws-zoom" style="--d:.6"><?php echo ws_count($w['crossedPaths'], .7); ?></p>
					<p class="ws-p ws-a" style="--d:1"><?php echo ($w['crossedPaths'] == 1) ? 'other member' : 'different people'; ?><?php echo ($w['crossedPaths'] >= ($w['clubSize'] - 1) * .9) ? ', practically the whole club' : ''; ?>.</p>
					<div class="ws-faces" aria-hidden="true">
						<?php foreach ($w['faces'] as $i => $face): ?><i class="ws-face" style="--i:<?php echo $i; ?>"><?php echo w_e($face); ?></i><?php endforeach; ?>
						<?php if ($w['crossedPaths'] > count($w['faces'])): ?><i class="ws-face more" style="--i:<?php echo count($w['faces']); ?>">+<?php echo $w['crossedPaths'] - count($w['faces']); ?></i><?php endif; ?>
					</div>
				</div>
			</section>
			<?php endif; ?>

			<?php if (count($pals) > 0): ?>
			<section class="ws-slide" data-dur="7">
				<?php echo ws_shapes('b'); ?>
				<div class="ws-body">
					<p class="ws-k ws-a" style="--d:.2">Your top people</p>
					<p class="ws-h2 ws-a" style="--d:.4"><?php echo w_e($pals[0]['firstName']); ?> was there for <?php echo (int)$pals[0]['together']; ?> of your <?php echo (int)$w['events']; ?>.</p>
					<ol class="ws-list">
						<?php foreach ($pals as $i => $pal): ?>
							<li class="ws-a ws-left<?php echo ($i === 0) ? ' lead' : ''; ?>" style="--d:<?php echo 1 + $i * .35; ?>">
								<span class="n"><?php echo $i + 1; ?></span>
								<i class="ws-av"><?php echo w_e(wrapped_initials($pal['firstName'], $pal['lastName'])); ?></i>
								<span class="t"><?php echo w_e($pal['firstName'].' '.$pal['lastName']); ?></span>
								<span class="c"><?php echo (int)$pal['together']; ?></span>
							</li>
						<?php endforeach; ?>
					</ol>
				</div>
			</section>
			<?php endif; ?>

			<?php if (count($pairs) > 0): ?>
			<section class="ws-slide ws-t-blue" data-dur="7">
				<?php echo ws_shapes('c'); ?>
				<div class="ws-body">
					<p class="ws-k ws-a" style="--d:.2"><?php echo (count($w['twins']) > 0) ? 'Your Reck Twins' : 'Your people'; ?></p>
					<p class="ws-h2 ws-a" style="--d:.4"><?php echo (count($w['twins']) > 0) ? 'The members whose year looked most like yours' : 'The pairs that matter'; ?></p>
					<div class="ws-pairs">
						<?php foreach ($pairs as $i => $p): ?>
							<div class="ws-pair ws-a" style="--d:<?php echo 1 + $i * .6; ?>">
								<span class="ws-duo" style="--d:<?php echo 1 + $i * .6; ?>"><i><?php echo $me; ?></i><i><?php echo w_e(wrapped_initials($p['first'], $p['last'])); ?></i></span>
								<span><small><?php echo w_e($p['label']); ?></small><b><?php echo w_e($p['who']); ?></b><span><?php echo w_n($p['n'], 'event'); ?> together</span></span>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
			<?php endif; ?>

			<?php if (count($series) > 0): ?>
			<section class="ws-slide" data-dur="7">
				<?php echo ws_shapes('d'); ?>
				<div class="ws-body">
					<p class="ws-k ws-a" style="--d:.2">Your top events</p>
					<p class="ws-h2 ws-a" style="--d:.4">On repeat: <?php echo w_e($series[0]['name']); ?></p>
					<ol class="ws-list">
						<?php foreach ($series as $i => $s): ?>
							<li class="ws-a ws-left<?php echo ($i === 0) ? ' lead' : ''; ?>" style="--d:<?php echo 1 + $i * .35; ?>">
								<span class="n"><?php echo $i + 1; ?></span>
								<span class="t"><?php echo w_e($s['name']); ?></span>
								<span class="c"><?php echo (int)$s['count']; ?>&times;</span>
							</li>
						<?php endforeach; ?>
					</ol>
				</div>
			</section>
			<?php endif; ?>

			<?php if ($fan): ?>
			<section class="ws-slide ws-t-coral" data-dur="6">
				<?php echo ws_shapes('a'); ?>
				<div class="ws-body ws-center">
					<p class="ws-p ws-a" style="--d:.2">Out of <?php echo (int)$fan['fans']; ?> people who went to <?php echo w_e($fan['name']); ?>,</p>
					<p class="ws-h2 ws-a" style="--d:.7">
						<?php if ($fan['rank'] == 1): ?>
							nobody went more than you<?php echo ($fan['tied'] > 0) ? ' ('.w_n($fan['tied'], 'person', 'people').' tied you)' : ''; ?>.
						<?php else: ?>
							only <?php echo w_n($fan['rank'] - 1, 'person', 'people'); ?> went more than you.
						<?php endif; ?>
					</p>
					<p class="ws-mega ws-a ws-zoom ws-accent" style="--d:1.3"><?php echo ($fan['rank'] <= 3) ? '#'.(int)$fan['rank'] : 'Top '.(int)$fan['percent'].'%'; ?></p>
					<p class="ws-h2 ws-a" style="--d:1.9"><?php echo w_e($fan['name']); ?> fan in the club</p>
					<p class="ws-p ws-a" style="--d:2.3"><?php echo (int)$fan['count']; ?> times this year.</p>
				</div>
			</section>
			<?php endif; ?>

			<section class="ws-slide ws-t-cream" data-tone="light" data-dur="7">
				<?php echo ws_shapes('b'); ?>
				<div class="ws-body">
					<p class="ws-k ws-a" style="--d:.2">Your Reck type</p>
					<p class="ws-h ws-a ws-zoom" style="--d:.4"><?php echo w_e($w['persona']); ?></p>
					<p class="ws-p ws-a" style="--d:1"><?php echo w_e($w['personaLine']); ?></p>
					<?php if (count(array_filter($w['types'])) >= 2): ?>
						<div class="ws-mix ws-a" style="--d:1.3">
							<?php $i = 0; foreach (array_filter($w['types']) as $type => $n): ?>
								<span><?php echo ucfirst($type); ?></span>
								<span><i style="--w:<?php echo max(3, round($n / $typeMax * 100)); ?>%;--d:<?php echo 1.5 + $i * .2; ?>"></i></span>
								<b><?php echo (int)$n; ?></b>
							<?php $i++; endforeach; ?>
						</div>
					<?php endif; ?>
					<?php if (count($w['traits']) > 0): ?>
						<div class="ws-chips">
							<?php foreach ($w['traits'] as $i => $trait): ?><span class="ws-chip ws-a ws-pop" style="--d:<?php echo 2.4 + $i * .3; ?>"><?php echo w_e($trait); ?></span><?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</section>

			<section class="ws-slide ws-t-gold" data-tone="light" data-dur="7">
				<?php echo ws_shapes('c'); ?>
				<div class="ws-body">
					<?php if (count($cuts) > 0): ?>
						<p class="ws-k ws-a" style="--d:.2">Small crowds, big crowds</p>
						<p class="ws-h2 ws-a" style="--d:.4">
							<?php if ($cuts[0]['headcount'] == 1): ?>
								Nobody else made it to <?php echo w_e($cuts[0]['eventName']); ?>. You did.
							<?php else: ?>
								Only <?php echo (int)$cuts[0]['headcount']; ?> people made it to <?php echo w_e($cuts[0]['eventName']); ?>. You were one of them.
							<?php endif; ?>
						</p>
						<div class="ws-crowds">
							<div class="ws-crowd small ws-a" style="--d:1">
								<div class="ws-dots" style="--d:1.1"><?php for ($i = 0; $i < min(80, $cuts[0]['headcount']); $i++): ?><i style="--i:<?php echo $i; ?>"></i><?php endfor; ?></div>
								<b><?php echo (int)$cuts[0]['headcount']; ?></b><span><?php echo date('M j', strtotime($cuts[0]['eventDate'])); ?></span>
							</div>
							<?php if ($big['headcount'] > $cuts[0]['headcount'] * 2): ?>
							<div class="ws-crowd ws-a" style="--d:1.8">
								<div class="ws-dots" style="--d:1.9"><?php for ($i = 0; $i < min(80, $big['headcount']); $i++): ?><i style="--i:<?php echo $i; ?>"></i><?php endfor; ?></div>
								<b><?php echo (int)$big['headcount']; ?></b><span><?php echo w_e($big['eventName']); ?></span>
							</div>
							<?php endif; ?>
						</div>
						<?php if ($big['headcount'] > $cuts[0]['headcount'] * 2): ?>
							<p class="ws-p ws-a" style="--d:3">&hellip;and you were one of <?php echo (int)$big['headcount']; ?> at <?php echo w_e($big['eventName']); ?>.</p>
						<?php endif; ?>
					<?php else: ?>
						<p class="ws-k ws-a" style="--d:.2">Your biggest crowd</p>
						<p class="ws-h2 ws-a" style="--d:.4">Some nights the whole club turns out.</p>
						<div class="ws-crowds ws-one">
							<div class="ws-crowd ws-a" style="--d:1">
								<div class="ws-dots" style="--d:1.1"><?php for ($i = 0; $i < min(80, $big['headcount']); $i++): ?><i style="--i:<?php echo $i; ?>"></i><?php endfor; ?></div>
								<b><?php echo (int)$big['headcount']; ?></b><span><?php echo date('F j', strtotime($big['eventDate'])); ?></span>
							</div>
						</div>
						<p class="ws-p ws-a" style="--d:2.6">You were one of <?php echo (int)$big['headcount']; ?> at <?php echo w_e($big['eventName']); ?>, part of the crowd that made it.</p>
					<?php endif; ?>
				</div>
			</section>

			<section class="ws-slide" data-dur="7">
				<?php echo ws_shapes('a'); ?>
				<div class="ws-body">
					<p class="ws-k ws-a" style="--d:.2"><?php echo ($w['streak'] >= 2) ? 'Week after week' : 'Your rhythm'; ?></p>
					<?php if ($w['streak'] >= 2): ?>
						<p class="ws-big ws-a ws-zoom" style="--d:.4"><?php echo ws_count($w['streak'], .5); ?> <span class="ws-unit">weeks in a row</span></p>
						<p class="ws-p ws-a" style="--d:.9">
							<?php echo ($w['streak'] >= 4) ? 'Not a single week off.' : 'Your longest run of the year.'; ?><?php if ($w['streakBeats'] >= 50): ?> That&rsquo;s a longer run than <?php echo (int)$w['streakBeats']; ?>% of the club.<?php endif; ?>
						</p>
					<?php else: ?>
						<p class="ws-h ws-a" style="--d:.4">You picked your moments</p>
					<?php endif; ?>
					<div class="ws-months" aria-hidden="true">
						<?php foreach ($w['months'] as $m => $n): ?><i class="<?php echo ($m === $w['peakMonth']) ? 'peak' : ''; ?>" style="--h:<?php echo ($monthMax > 0) ? round($n / $monthMax * 100) : 0; ?>%;--i:<?php echo $m; ?>"></i><?php endforeach; ?>
					</div>
					<div class="ws-mkey" aria-hidden="true"><?php foreach ($months as $letter): ?><span><?php echo $letter; ?></span><?php endforeach; ?></div>
					<p class="ws-p ws-a" style="--d:2.4"><?php echo date('F', mktime(0, 0, 0, $w['peakMonth'], 1)); ?> was your month, with <?php echo w_n($monthMax, 'event'); ?>. And <?php echo w_e($w['weekday']['name']); ?>s? <?php echo (int)$w['weekday']['events']; ?> of them.</p>
				</div>
			</section>

			<?php if ($w['busiestWeek']['events'] >= 3): ?>
			<section class="ws-slide ws-t-tech" data-tone="light" data-dur="7">
				<?php echo ws_shapes('b'); ?>
				<div class="ws-body">
					<p class="ws-k ws-a" style="--d:.2">Your busiest week</p>
					<p class="ws-h2 ws-a" style="--d:.4">The week of <?php echo date('F j', strtotime($w['busiestWeek']['monday'])); ?></p>
					<p class="ws-big ws-a ws-zoom" style="--d:.7;color:inherit"><?php echo ws_count($w['busiestWeek']['events'], .8); ?> <span class="ws-unit">events in seven days</span></p>
					<?php if (count($bigDay['names']) >= 2): ?>
						<p class="ws-h2 ws-a" style="--d:1.6;margin-top:2cqh">And your biggest day: <?php echo w_n(count($bigDay['names']), 'event'); ?> on <?php echo date('F j', strtotime($bigDay['date'])); ?></p>
						<ol class="ws-list">
							<?php foreach (array_slice($bigDay['names'], 0, 4) as $i => $eventName): ?>
								<li class="ws-a ws-left" style="--d:<?php echo 2 + $i * .3; ?>"><span class="n"><?php echo $i + 1; ?></span><span class="t"><?php echo w_e($eventName); ?></span></li>
							<?php endforeach; ?>
						</ol>
					<?php endif; ?>
				</div>
			</section>
			<?php endif; ?>

			<?php if ($w['birthday']): ?>
			<section class="ws-slide ws-t-coral" data-dur="6">
				<div class="ws-confetti" aria-hidden="true">
					<?php $colors = array('var(--tech)', '#fff', 'var(--navy)', 'var(--light)', 'var(--gold)');
					for ($i = 0; $i < 26; $i++): ?><i style="--x:<?php echo ($i * 37) % 100; ?>%;--c:<?php echo $colors[$i % 5]; ?>;--t:<?php echo 3 + ($i % 5) * .5; ?>s;--d:<?php echo ($i % 9) * .35; ?>s;--dx:<?php echo (($i % 7) - 3) * 4; ?>cqw"></i><?php endfor; ?>
				</div>
				<div class="ws-body ws-center">
					<p class="ws-cake ws-a ws-pop" style="--d:.2"><i class="fas fa-birthday-cake" aria-hidden="true"></i></p>
					<p class="ws-k ws-a" style="--d:.5"><?php echo date('F j', strtotime($w['birthday']['date'])); ?></p>
					<p class="ws-h ws-a" style="--d:.8">You spent your birthday with the Reck</p>
					<p class="ws-p ws-a" style="--d:1.5">at <?php echo w_e(implode(' and ', array_slice($w['birthday']['names'], 0, 2))); ?>.</p>
					<p class="ws-h2 ws-a" style="--d:2.2">Happy birthday, <?php echo $name; ?>.</p>
				</div>
			</section>
			<?php endif; ?>

			<?php if ($w['family'] && $w['family']['share'] >= 5): ?>
			<section class="ws-slide ws-t-cream" data-tone="light" data-dur="6">
				<?php echo ws_shapes('d'); ?>
				<div class="ws-body ws-center">
					<p class="ws-k ws-a" style="--d:.2">Family matters</p>
					<div class="ws-ring ws-a" style="--d:.4">
						<svg viewBox="0 0 120 120" aria-hidden="true"><circle class="bg" cx="60" cy="60" r="52" pathLength="100"/><circle class="fg" cx="60" cy="60" r="52" pathLength="100" style="stroke-dashoffset:<?php echo 100 - min(100, (int)$w['family']['share']); ?>"/></svg>
						<div><span><?php echo ws_count($w['family']['share'], .7); ?>%</span></div>
					</div>
					<p class="ws-h2 ws-a" style="--d:1.4">of the points for <?php echo w_e($w['family']['name']); ?> came from you.</p>
					<?php if (w_family_line($w['family']) !== ''): ?>
						<p class="ws-p ws-a" style="--d:2"><?php echo w_e(w_family_line($w['family'])); ?></p>
					<?php endif; ?>
				</div>
			</section>
			<?php endif; ?>

			<?php if ($w['allTime']['since'] > 0 && $w['allTime']['since'] < $year): ?>
			<section class="ws-slide" data-dur="6">
				<?php echo ws_shapes('c'); ?>
				<div class="ws-body ws-center">
					<p class="ws-k ws-a" style="--d:.2">Since <?php echo (int)$w['allTime']['since']; ?></p>
					<p class="ws-mega ws-mid ws-a ws-zoom" style="--d:.4"><?php echo ws_count($w['allTime']['events'], .5); ?></p>
					<p class="ws-h2 ws-a" style="--d:1">events, all-time.</p>
					<?php if ($w['allTime']['lastYear'] > 0): ?>
						<?php $change = (int)round(($w['events'] - $w['allTime']['lastYear']) / $w['allTime']['lastYear'] * 100); ?>
						<p class="ws-p ws-a" style="--d:1.6">
							<?php if ($change > 0): ?>That&rsquo;s <?php echo $change; ?>% more this year than in <?php echo $year - 1; ?>.<?php elseif ($change < 0): ?><?php echo (int)$w['allTime']['lastYear']; ?> in <?php echo $year - 1; ?>, <?php echo (int)$w['events']; ?> in <?php echo $year; ?>.<?php else: ?>Exactly as many as in <?php echo $year - 1; ?>.<?php endif; ?>
						</p>
					<?php endif; ?>
				</div>
			</section>
			<?php endif; ?>

			<section class="ws-slide" data-dur="0">
				<?php echo ws_shapes('d'); ?>
				<div class="ws-body">
					<p class="ws-k ws-a" style="--d:.1">Reck Club Wrapped <?php echo $year; ?></p>
					<p class="ws-h ws-a" style="--d:.3"><?php echo w_e($w['member']['firstName'].' '.$w['member']['lastName']); ?></p>
					<div class="ws-sum">
						<?php if (count($pals) > 0): ?>
							<div class="ws-a" style="--d:.6">
								<h3>Top people</h3>
								<ol><?php foreach ($pals as $pal): ?><li><?php echo w_e($pal['firstName'].' '.$pal['lastName']); ?></li><?php endforeach; ?></ol>
							</div>
						<?php endif; ?>
						<div class="ws-a" style="--d:.8">
							<?php if (count($series) > 0): ?>
								<h3>Top events</h3>
								<ol><?php foreach ($series as $s): ?><li><?php echo w_e($s['name']); ?></li><?php endforeach; ?></ol>
							<?php else: ?>
								<h3>Your events</h3>
								<ol><?php foreach ($w['firstEvents'] as $eventName): ?><li><?php echo w_e($eventName); ?></li><?php endforeach; ?></ol>
							<?php endif; ?>
						</div>
						<?php
							// Up to four numbers, none of them a zero or a one-week "streak".
							$stats = array(array('Events', number_format($w['events']), ''));
							if ($w['points'] > 0) { $stats[] = array('Points', number_format($w['points']), ''); }
							$stats[] = array('Type', w_e($w['persona']), 'word');
							if ($w['streak'] >= 2) { $stats[] = array('Longest streak', w_n($w['streak'], 'week'), ''); }
							if ($w['crossedPaths'] > 0 && count($stats) < 4) { $stats[] = array('Crossed paths', w_n($w['crossedPaths'], 'person', 'people'), ''); }
						?>
						<?php foreach ($stats as $i => $stat): ?>
							<div class="stat ws-a" style="--d:<?php echo 1 + $i * .1; ?>"><h3><?php echo $stat[0]; ?></h3><b class="<?php echo $stat[2]; ?>"><?php echo $stat[1]; ?></b></div>
						<?php endforeach; ?>
					</div>
					<div class="ws-actions ws-a" style="--d:1.6">
						<button type="button" class="again" data-ws-replay><i class="fas fa-redo" aria-hidden="true"></i> Replay</button>
						<button type="button" class="go" data-ws-close>See it all</button>
					</div>
				</div>
			</section>

		</div>
		<p class="ws-paused" aria-hidden="true">Paused</p>
	</div>
	<button type="button" class="ws-arrow ws-next" data-ws-next aria-label="Next"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
</div>
