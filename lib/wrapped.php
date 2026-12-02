<?php
// Reck Club Wrapped. One member's calendar year, worked out from attendance alone.
//
// Everything comes from AttendsEvent joined to Event, so rows whose event is gone
// (see allTimeEvents.php) drop out. Only events held through today count, and the
// year runs Jan 1 - Dec 31 rather than by semester.
//
// The numbers are never stored. The same attendance always gives the same page.
// What is stored is who may see it. Until an admin acts, only admins can. Releasing
// a year (WrappedRelease) shows every member their own; sending it to one member
// (WrappedSend) shows just them. Either way it sits on their points page for
// WRAPPED_SHOW_DAYS days and then comes down again.
// See docs/WRAPPED.md.

require_once dirname(__FILE__).'/reckTwins.php';

define('WRAPPED_COMPANIONS', 5);  // how many companions the card lists
define('WRAPPED_DEEP_CUTS', 3);   // how many of the member's smallest events it lists
define('WRAPPED_SHOW_DAYS', 5);   // how long a released or sent Wrapped stays up for members
define('WRAPPED_SERIES', 5);      // how many of the member's top events the list shows
define('WRAPPED_FACES', 48);      // how many faces the crossed-paths slide shows

// Every year an admin has released, newest first: year => array(releasedAt, expiresAt,
// active, firstName, lastName). A release stays up for WRAPPED_SHOW_DAYS days. Empty
// if the table has not been created yet, so the nav never breaks a page.
function wrapped_released($db) {
	static $released = null;
	if ($released !== null) { return $released; }
	$released = array();
	try {
		$q = $db->query("
			SELECT r.year, r.releasedAt, m.firstName, m.lastName,
			       r.releasedAt + INTERVAL ".(int)WRAPPED_SHOW_DAYS." DAY AS expiresAt,
			       (r.releasedAt + INTERVAL ".(int)WRAPPED_SHOW_DAYS." DAY > NOW()) AS active
			FROM WrappedRelease r
			LEFT JOIN Member m ON m.memberID = r.releasedBy
			ORDER BY r.year DESC");
		while ($row = $q->fetch(PDO::FETCH_ASSOC)) { $released[(int)$row['year']] = $row; }
	} catch (PDOException $e) {}
	return $released;
}

// One member's years that an admin has sent to them and that are still inside the
// WRAPPED_SHOW_DAYS window, newest first: year => array(year, sentAt, expiresAt).
function wrapped_sent($db, $memberID) {
	static $cache = array();
	$memberID = (int)$memberID;
	if (isset($cache[$memberID])) { return $cache[$memberID]; }
	$sent = array();
	try {
		$q = $db->prepare("
			SELECT year, sentAt, sentAt + INTERVAL ".(int)WRAPPED_SHOW_DAYS." DAY AS expiresAt
			FROM WrappedSend
			WHERE memberID = :m AND sentAt + INTERVAL ".(int)WRAPPED_SHOW_DAYS." DAY > NOW()
			ORDER BY year DESC");
		$q->execute(array('m' => $memberID));
		while ($row = $q->fetch(PDO::FETCH_ASSOC)) { $sent[(int)$row['year']] = $row; }
	} catch (PDOException $e) {}
	return $cache[$memberID] = $sent;
}

// What a member may open right now, newest first: year => when it comes down. That is
// every release still inside its window, plus anything sent to them that is too.
function wrapped_visible($db, $memberID) {
	$until = array();
	foreach (wrapped_released($db) as $year => $row) {
		if ($row['active']) { $until[$year] = $row['expiresAt']; }
	}
	foreach (wrapped_sent($db, $memberID) as $year => $row) {
		if (!isset($until[$year]) || $row['expiresAt'] > $until[$year]) { $until[$year] = $row['expiresAt']; }
	}
	krsort($until);
	return $until;
}

// Admins always get in. Everyone else only for a year they are allowed to open.
function wrapped_guard($db, $isAdmin, $memberID, $to = 'points.php') {
	if ($isAdmin == 1 || count(wrapped_visible($db, $memberID)) > 0) { return; }
	header('Location: '.$to);
	exit;
}

// Show a year to every member, or take it back. Releasing again restarts the clock.
function wrapped_release($db, $year, $byMemberID) {
	$q = $db->prepare("REPLACE INTO WrappedRelease (year, releasedAt, releasedBy) VALUES (:y, NOW(), :m)");
	$q->execute(array('y' => (int)$year, 'm' => (int)$byMemberID));
}
function wrapped_unrelease($db, $year) {
	$q = $db->prepare("DELETE FROM WrappedRelease WHERE year = :y");
	$q->execute(array('y' => (int)$year));
}

// Send one member their year, or take it back. Sending again restarts the clock.
function wrapped_send($db, $memberID, $year, $byMemberID) {
	$q = $db->prepare("REPLACE INTO WrappedSend (memberID, year, sentAt, sentBy) VALUES (:m, :y, NOW(), :b)");
	$q->execute(array('m' => (int)$memberID, 'y' => (int)$year, 'b' => (int)$byMemberID));
}
function wrapped_unsend($db, $memberID, $year) {
	$q = $db->prepare("DELETE FROM WrappedSend WHERE memberID = :m AND year = :y");
	$q->execute(array('m' => (int)$memberID, 'y' => (int)$year));
}

// For the admin bar: when a member was last sent a year, whether or not it has run out.
function wrapped_send_status($db, $memberID, $year) {
	try {
		$q = $db->prepare("
			SELECT sentAt, sentAt + INTERVAL ".(int)WRAPPED_SHOW_DAYS." DAY AS expiresAt,
			       (sentAt + INTERVAL ".(int)WRAPPED_SHOW_DAYS." DAY > NOW()) AS active
			FROM WrappedSend WHERE memberID = :m AND year = :y");
		$q->execute(array('m' => (int)$memberID, 'y' => (int)$year));
		$row = $q->fetch(PDO::FETCH_ASSOC);
		return $row ? $row : null;
	} catch (PDOException $e) { return null; }
}

// Years that have events held, newest first, for the year picker.
function wrapped_years($db) {
	$q = $db->query("
		SELECT DISTINCT dateYear
		FROM Event
		WHERE STR_TO_DATE(CONCAT(dateMonth,'/',dateDay,'/',dateYear),'%m/%d/%Y') <= CURDATE()
		ORDER BY dateYear DESC");
	return array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
}

// Sports a member can be "a regular" at. Matched on name within sports and mandatory
// events, skipping intramurals - see the keyword AND type note in CLAUDE.md.
function wrapped_sports() {
	return array('football', 'basketball', 'volleyball', 'baseball', 'softball', 'hockey',
	             'soccer', 'tennis', 'lacrosse', 'swim', 'golf', 'track');
}

// The headline and line for the mix card, by the type the member went to most. Each
// of those makes a big claim ("Never misses a meeting"), so it needs the numbers
// behind it; a lighter year gets a warm name that is still true.
function wrapped_persona($type, $n, $events) {
	if ($n < 5) {
		if ($events >= 6) { return array('A bit of everything', 'You did not pick a lane, and the club is better for it.'); }
		return array('Special guest', 'When you showed up, it was an occasion, and the club was glad to see you.');
	}
	return match ($type) {
		'social'    => array('Social butterfly', 'If there was a hangout, you were probably already there. '.$n.' socials this year.'),
		'sports'    => array('Sideline regular', 'Rain, cold, extra innings - you were in the stands. '.$n.' games this year.'),
		'work'      => array('First to volunteer', 'When something needed doing, your hand went up. '.$n.' work events this year.'),
		'mandatory' => array('Never misses a meeting', 'Nobody ever had to ask where you were. '.$n.' mandatory events this year.'),
		default     => array('A bit of everything', 'You did not pick a lane, and the club is better for it.'),
	};
}

// The sign-off, by where the member finished in the club.
function wrapped_thanks($topPercent) {
	if ($topPercent <= 10) { return 'You were one of the most present people in the whole club this year.'; }
	if ($topPercent <= 50) { return 'The Reck runs on people who show up the way you did.'; }
	return 'Every event you made it to was better with you there.';
}

// Recurring events, so "Baseball vs. Cal Game 2" and "GT Baseball vs. UAB" both count as
// Baseball. First match wins, so order matters: IM before flag folding and the sports,
// flag folding before volleyball, PMS and tailgates before football. The third value
// says whether it can be one of the member's top events - meetings are everyone's top
// event, so they are left out of that list.
function wrapped_series_rules() {
	return array(
		array('/\bIM\b/',                                          'Intramurals',              true),
		array('/\bflag\b/i',                                       'Flag folding',             true),
		array('/\bPMS\b/',                                         'PMS',                      true),
		array('/general meeting|\bGBM\b|^\d{1,2}\/\d{1,2} meeting$/i', 'General meetings',     false),
		array('/tailgate/i',                                       'Tailgates',                true),
		array('/info session/i',                                   'Info sessions',            true),
		array('/trad(ition)?\S* presentation/i',                   'Traditions presentations', true),
		array('/bookmobile/i',                                     'Bookmobile',               true),
		array('/\bGTIF\b/i',                                       'GTIF',                     true),
		array('/reck washing/i',                                   'Reck washing',             true),
		array('/button making/i',                                  'Button making',            true),
		array('/\bwaho\b|waffle house/i',                          'Waffle House runs',        true),
		array('/\brockys?\b/i',                                    "Rocky's",                  true),
		array('/headshot|photos|\bpics\b/i',                       'Photos with the Reck',     true),
		array('/ride day|random ride|ride out/i',                  'Ride days',                true),
		array('/reck watching/i',                                  'Reck watching',            true),
		array('/\bFCR\b/',                                         'FCR',                      true),
		array('/wednesday market/i',                               'Wednesday Market',         true),
		array('/tabling/i',                                        'Tabling',                  true),
		array('/trivia/i',                                         'Trivia nights',            true),
		array('/pickle ?ball/i',                                   'Pickleball',               true),
		array('/watch ?party/i',                                   'Watch parties',            true),
		array('/football/i',                                       'Football',                 true),
		array('/baseball/i',                                       'Baseball',                 true),
		array('/softball/i',                                       'Softball',                 true),
		array('/basketball|\b[MW]BB\b|women.s bb/i',               'Basketball',               true),
		array('/volley ?ball/i',                                   'Volleyball',               true),
		array('/hockey/i',                                         'Hockey',                   true),
		array('/lacrosse|\blax\b/i',                               'Lacrosse',                 true),
		array('/tennis/i',                                         'Tennis',                   true),
		array('/\btrack\b/i',                                      'Track',                    true),
		array('/soccer/i',                                         'Soccer',                   true),
		array('/reckeoke/i',                                       'Reckeoke',                 true),
		array('/retreat/i',                                        'Retreats',                 true),
		array('/fam(ily)? hang|points? (gang|fam)|gang hang/i',    'Family hangs',             true),
		array('/garage hang|open garage/i',                        'Garage hangs',             true),
	);
}

// Which series an event belongs to: array(label, can be a top event). Anything no rule
// catches is grouped by its name with dates, "Game 2", "Day 1" and the like stripped.
function wrapped_series($eventName) {
	static $cache = array();
	if (isset($cache[$eventName])) { return $cache[$eventName]; }
	foreach (wrapped_series_rules() as $rule) {
		if (preg_match($rule[0], $eventName)) { return $cache[$eventName] = array($rule[1], $rule[2]); }
	}
	$label = preg_replace('/\(bonus\)|\b\d{1,2}\/\d{1,2}(\/\d{2,4})?\b/i', '', $eventName);
	$label = preg_replace('/\s+(game|day|part)\s+\S+$|\s+\d+$/i', '', trim($label));
	$label = trim(preg_replace('/\s+/', ' ', rtrim(trim($label), '!?.:-')));
	return $cache[$eventName] = array(($label !== '') ? $label : trim($eventName), true);
}

// Every member's name, family and status, for the stats that look past the member.
function wrapped_members($db) {
	static $members = null;
	if ($members !== null) { return $members; }
	$members = array();
	$q = $db->query("SELECT memberID, TRIM(firstName) AS firstName, TRIM(lastName) AS lastName, status, memFamilyID, reckerPair FROM Member");
	while ($row = $q->fetch(PDO::FETCH_ASSOC)) { $members[(int)$row['memberID']] = $row; }
	return $members;
}

// Two initials, safe for names that start with an accented letter.
function wrapped_initials($firstName, $lastName) {
	$cut = function_exists('mb_substr') ? 'mb_substr' : 'substr';
	return strtoupper($cut((string)$firstName, 0, 1).$cut((string)$lastName, 0, 1));
}

// The member's Reck Twin for each semester of the year, from lib/reckTwins.php, as of
// the end of that semester (or today, for the one still running).
function wrapped_twins($db, $memberID, $year) {
	$out = array();
	foreach (array(array('Spring', 1, $year.'-07-31'), array('Fall', 8, $year.'-12-31')) as $sem) {
		$asOf = min(date('Y-m-d'), $sem[2]);
		if ($asOf < $year.'-'.sprintf('%02d', $sem[1]).'-01') { continue; }
		$pairs = reck_twin_pairs($db, $asOf);
		if (!$pairs['semester'] || $pairs['semester']['year'] != $year || $pairs['semester']['from'] != $sem[1]) { continue; }
		if (!isset($pairs['twins'][$memberID])) { continue; }
		$out[] = array('label' => $sem[0], 'twinID' => $pairs['twins'][$memberID]['twinID'], 'shared' => $pairs['twins'][$memberID]['shared']);
	}
	return $out;
}

// Up to three short traits for the type slide. Each is read off the numbers and only
// given where it sets the member apart from the rest of the club.
function wrapped_traits($w) {
	$traits = array();
	if ($w['topFan'] && $w['topFan']['rank'] == 1) { $traits[] = '#1 '.$w['topFan']['name'].' fan'; }
	if ($w['firstYear'] && $w['topPercent'] <= 25) { $traits[] = 'Breakout rookie'; }
	if ($w['streak'] >= 8 && $w['streakBeats'] >= 80) { $traits[] = 'Never misses a week'; }
	if ($w['clubCrowd'] > 0 && $w['avgCrowd'] <= $w['clubCrowd'] * 0.85) { $traits[] = 'Small-crowd lover'; }
	if ($w['clubCrowd'] > 0 && $w['avgCrowd'] >= $w['clubCrowd'] * 1.15) { $traits[] = 'Big-event energy'; }
	if ($w['weekendShare'] >= 40) { $traits[] = 'Weekend warrior'; }
	if ($w['bonus'] >= 2 && $w['bonusPercent'] <= 15) { $traits[] = 'Bonus hunter'; }
	return array_slice($traits, 0, 3);
}

// Everything the page shows for one member and year, or 'events' => 0 if they have none.
function wrapped_for($db, $memberID, $year) {
	$memberID = (int)$memberID;
	$year = (int)$year;

	$q = $db->prepare("
		SELECT m.memberID, TRIM(m.firstName) AS firstName, TRIM(m.lastName) AS lastName, m.status, m.joinYear, m.memFamilyID, m.birthday, m.reckerPair, f.familyName
		FROM Member m
		LEFT JOIN Family f ON f.familyID = m.memFamilyID
		WHERE m.memberID = :m");
	$q->execute(array('m' => $memberID));
	$member = $q->fetch(PDO::FETCH_ASSOC);
	if (!$member) { return null; }

	$out = array('member' => $member, 'year' => $year, 'events' => 0);

	$q = $db->prepare("
		SELECT eventID, TRIM(eventName) AS eventName, type, pointValue, isBonus,
		       STR_TO_DATE(CONCAT(dateMonth,'/',dateDay,'/',dateYear),'%m/%d/%Y') AS eventDate
		FROM Event
		WHERE dateYear = :y
		  AND STR_TO_DATE(CONCAT(dateMonth,'/',dateDay,'/',dateYear),'%m/%d/%Y') <= CURDATE()
		ORDER BY eventDate, eventID");
	$q->execute(array('y' => $year));
	$events = array();
	while ($row = $q->fetch(PDO::FETCH_ASSOC)) {
		$row['pointValue'] = (int)$row['pointValue'];
		$row['monday'] = date('Y-m-d', strtotime('monday this week', strtotime($row['eventDate'])));
		$events[(int)$row['eventID']] = $row;
	}

	$q = $db->prepare("
		SELECT DISTINCT a.memberID, a.eventID
		FROM AttendsEvent a
		JOIN Event e ON e.eventID = a.eventID
		WHERE a.memberID IS NOT NULL
		  AND e.dateYear = :y
		  AND STR_TO_DATE(CONCAT(e.dateMonth,'/',e.dateDay,'/',e.dateYear),'%m/%d/%Y') <= CURDATE()");
	$q->execute(array('y' => $year));
	$attendees = array();  // eventID => memberIDs
	$counts = array();     // memberID => events
	$points = array();     // memberID => points
	$weeksOf = array();    // memberID => Monday => true
	$bonusOf = array();    // memberID => bonus events
	while ($row = $q->fetch(PDO::FETCH_ASSOC)) {
		$m = (int)$row['memberID'];
		$e = (int)$row['eventID'];
		$attendees[$e][] = $m;
		$counts[$m] = isset($counts[$m]) ? $counts[$m] + 1 : 1;
		$points[$m] = (isset($points[$m]) ? $points[$m] : 0) + $events[$e]['pointValue'];
		$weeksOf[$m][$events[$e]['monday']] = true;
		if ($events[$e]['isBonus']) { $bonusOf[$m] = isset($bonusOf[$m]) ? $bonusOf[$m] + 1 : 1; }
	}
	if (!isset($counts[$memberID])) { return $out; }

	// The member's own events, in date order.
	$mine = array();
	foreach ($events as $e => $event) {
		if (isset($attendees[$e]) && in_array($memberID, $attendees[$e], true)) {
			$event['headcount'] = count($attendees[$e]);
			$mine[$e] = $event;
		}
	}

	$out['events'] = $counts[$memberID];
	$out['points'] = $points[$memberID];
	$out['first']  = reset($mine);
	$out['last']   = end($mine);
	$out['firstEvents'] = array_slice(array_column($mine, 'eventName'), 0, 5);
	$span = (strtotime($out['last']['eventDate']) - strtotime($out['first']['eventDate'])) / 86400;
	$out['perWeek'] = ($span >= 28) ? (int)round($counts[$memberID] / ($span / 7)) : 0;
	$out['firstYear'] = ((int)$member['joinYear'] === $year);

	// Where they stand among everyone with attendance this year.
	$rank = 1;
	foreach ($counts as $n) {
		if ($n > $counts[$memberID]) { $rank++; }
	}
	$out['rank'] = $rank;
	$out['clubSize'] = count($counts);
	$out['clubAverage'] = (int)round(array_sum($counts) / count($counts));
	$out['topPercent'] = max(1, (int)ceil($rank / count($counts) * 100));
	$out['thanks'] = wrapped_thanks($out['topPercent']);

	// The mix across the four event types.
	$types = array('mandatory' => 0, 'sports' => 0, 'social' => 0, 'work' => 0);
	$typePoints = $types;
	foreach ($mine as $event) {
		$types[$event['type']]++;
		$typePoints[$event['type']] += $event['pointValue'];
	}
	arsort($types);
	arsort($typePoints);
	$out['types'] = $types;
	list($out['persona'], $out['personaLine']) = wrapped_persona(key($types), current($types), $out['events']);
	$out['pointsType'] = key($typePoints);
	$out['pointsTypeTotal'] = current($typePoints);

	// Who else was there: the top few by name, how many different people in all, and
	// the faces for the crossed-paths slide, most-shared first.
	$members = wrapped_members($db);
	$together = array();
	foreach ($mine as $e => $event) {
		foreach ($attendees[$e] as $m) {
			if ($m !== $memberID) { $together[$m] = isset($together[$m]) ? $together[$m] + 1 : 1; }
		}
	}
	arsort($together);
	$out['companions'] = array();
	$out['faces'] = array();
	foreach ($together as $m => $n) {
		if (!isset($members[$m])) { continue; }
		if (count($out['companions']) < WRAPPED_COMPANIONS) {
			$out['companions'][] = array(
				'firstName' => $members[$m]['firstName'],
				'lastName'  => $members[$m]['lastName'],
				'together'  => $n,
			);
		}
		if (count($out['faces']) < WRAPPED_FACES) {
			$out['faces'][] = wrapped_initials($members[$m]['firstName'], $members[$m]['lastName']);
		}
	}
	$out['crossedPaths'] = count($together);

	// Their RP, and anyone whose RP they are, with the events they shared this year.
	$out['rp'] = null;
	$rpID = (int)$member['reckerPair'];
	if ($rpID > 0 && isset($members[$rpID]) && isset($together[$rpID])) {
		$out['rp'] = array(
			'firstName' => $members[$rpID]['firstName'],
			'lastName'  => $members[$rpID]['lastName'],
			'together'  => isset($together[$rpID]) ? $together[$rpID] : 0,
		);
	}
	$out['rpOf'] = array();
	foreach ($members as $m => $row) {
		if ((int)$row['reckerPair'] === $memberID && isset($together[$m])) {
			$out['rpOf'][] = array('firstName' => $row['firstName'], 'lastName' => $row['lastName'], 'together' => $together[$m]);
		}
	}
	usort($out['rpOf'], function ($x, $y) { return $y['together'] - $x['together']; });

	// Their Reck Twin each semester.
	$out['twins'] = array();
	foreach (wrapped_twins($db, $memberID, $year) as $twin) {
		if (!isset($members[$twin['twinID']])) { continue; }
		$out['twins'][] = array(
			'label'     => $twin['label'].' '.$year,
			'firstName' => $members[$twin['twinID']]['firstName'],
			'lastName'  => $members[$twin['twinID']]['lastName'],
			'shared'    => $twin['shared'],
		);
	}

	// Recurring events: the member's top ones, like a top songs list, and the one where
	// they finished highest among everyone who went - the club's biggest fan of it.
	$seriesOf = array();  // eventID => series
	$listed = array();    // series => can be a top event
	$fans = array();      // series => memberID => events
	foreach ($attendees as $e => $people) {
		list($label, $canList) = wrapped_series($events[$e]['eventName']);
		$seriesOf[$e] = $label;
		$listed[$label] = $canList;
		foreach ($people as $m) {
			$fans[$label][$m] = isset($fans[$label][$m]) ? $fans[$label][$m] + 1 : 1;
		}
	}
	$mySeries = array();
	foreach ($mine as $e => $event) {
		$mySeries[$seriesOf[$e]] = isset($mySeries[$seriesOf[$e]]) ? $mySeries[$seriesOf[$e]] + 1 : 1;
	}
	arsort($mySeries);
	$out['series'] = array();
	$out['topFan'] = null;
	foreach ($mySeries as $label => $n) {
		if ($n < 2 || !$listed[$label]) { continue; }
		if (count($out['series']) < WRAPPED_SERIES) { $out['series'][] = array('name' => $label, 'count' => $n); }
		if ($n < 4) { continue; }

		// A fan title only means something if few people share it.
		$fanRank = 1;
		$tied = 0;
		foreach ($fans[$label] as $m => $c) {
			if ($c > $n) { $fanRank++; } elseif ($c == $n && $m !== $memberID) { $tied++; }
		}
		$fanCount = count($fans[$label]);
		$percent = max(1, (int)ceil($fanRank / $fanCount * 100));
		if ($tied > 2 || ($fanRank > 3 && $percent > 10)) { continue; }
		$best = $out['topFan'];
		if ($best === null || $fanRank < $best['rank'] || ($fanRank == $best['rank'] && $tied < $best['tied'])) {
			$out['topFan'] = array('name' => $label, 'count' => $n, 'rank' => $fanRank, 'tied' => $tied, 'fans' => $fanCount, 'percent' => $percent);
		}
	}

	// Crowds: the biggest one they were part of, and the size of a typical event for
	// them against the club as a whole.
	// Meetings are always the biggest crowd, so they only count if there is nothing else.
	// The club figure is the crowd the average check-off was part of, so a photo shoot
	// with one person in it does not drag it down.
	$big = null;
	$heads = 0;
	foreach ($mine as $e => $event) {
		$better = ($big === null) || ($listed[$seriesOf[$e]] && !$listed[$seriesOf[$big['eventID']]])
		       || ($listed[$seriesOf[$e]] === $listed[$seriesOf[$big['eventID']]] && $event['headcount'] > $big['headcount']);
		if ($better) { $big = $event; }
		$heads += $event['headcount'];
	}
	$out['biggestCrowd'] = $big;
	$out['avgCrowd'] = (int)round($heads / count($mine));
	$squares = 0;
	foreach ($attendees as $people) { $squares += count($people) * count($people); }
	$out['clubCrowd'] = (int)round($squares / array_sum($counts));

	// Bonus events, and where that puts them in the club.
	$out['bonus'] = isset($bonusOf[$memberID]) ? $bonusOf[$memberID] : 0;
	$bonusRank = 1;
	foreach ($bonusOf as $n) {
		if ($n > $out['bonus']) { $bonusRank++; }
	}
	$out['bonusPercent'] = max(1, (int)ceil($bonusRank / count($counts) * 100));

	// Deep cuts: the smallest events they made it to, counting only ones that really were
	// small - at most half the usual crowd, or ten people. Someone whose year was all big
	// events gets none, and their big crowd is celebrated instead.
	$smallCrowd = max(10, (int)round($out['clubCrowd'] / 2));
	$small = array_filter($mine, function ($event) use ($smallCrowd) { return $event['headcount'] <= $smallCrowd; });
	uasort($small, function ($x, $y) {
		if ($x['headcount'] != $y['headcount']) { return $x['headcount'] - $y['headcount']; }
		return strcmp($x['eventDate'], $y['eventDate']);
	});
	$out['deepCuts'] = array_slice(array_values($small), 0, WRAPPED_DEEP_CUTS);

	// The sport they turned up to most.
	$sports = array();
	foreach ($mine as $event) {
		if ($event['type'] !== 'sports' && $event['type'] !== 'mandatory') { continue; }
		if (preg_match('/\bIM\b/i', $event['eventName'])) { continue; }
		foreach (wrapped_sports() as $sport) {
			if (stripos($event['eventName'], $sport) !== false) {
				$sports[$sport] = isset($sports[$sport]) ? $sports[$sport] + 1 : 1;
				break;
			}
		}
	}
	arsort($sports);
	$out['sport'] = (count($sports) > 0) ? array('name' => key($sports), 'games' => current($sports)) : null;

	// Rhythm: events a month, the weekday they favour, their fullest day, and the
	// longest run of Monday-to-Sunday weeks with at least one event.
	$months = array_fill(1, 12, 0);
	$weekdays = array();
	$days = array();
	$weeks = array();  // Monday => events that week, in date order
	$weekend = 0;
	foreach ($mine as $event) {
		$time = strtotime($event['eventDate']);
		$months[(int)date('n', $time)]++;
		$weekday = date('l', $time);
		$weekdays[$weekday] = isset($weekdays[$weekday]) ? $weekdays[$weekday] + 1 : 1;
		$days[$event['eventDate']][] = $event['eventName'];
		$monday = date('Y-m-d', strtotime('monday this week', $time));
		$weeks[$monday] = isset($weeks[$monday]) ? $weeks[$monday] + 1 : 1;
		if (date('N', $time) >= 6) { $weekend++; }
	}
	$out['weekendShare'] = (int)round($weekend / count($mine) * 100);
	$busiest = $weeks;
	arsort($busiest);
	$out['busiestWeek'] = array('monday' => key($busiest), 'events' => current($busiest));
	$out['months'] = $months;
	$out['peakMonth'] = array_search(max($months), $months);
	arsort($weekdays);
	$out['weekday'] = array('name' => key($weekdays), 'events' => current($weekdays));

	$bigDay = null;
	foreach ($days as $date => $names) {
		if ($bigDay === null || count($names) > count($days[$bigDay])) { $bigDay = $date; }
	}
	$out['bigDay'] = array('date' => $bigDay, 'names' => $days[$bigDay]);

	// What they were doing on their birthday, if it was a Reck Club day.
	$out['birthday'] = null;
	if (!empty($member['birthday']) && $member['birthday'] !== '0000-00-00') {
		$md = date('m-d', strtotime($member['birthday']));
		foreach ($days as $date => $names) {
			if (date('m-d', strtotime($date)) === $md) { $out['birthday'] = array('date' => $date, 'names' => $names); }
		}
	}

	$streak = 0;
	$run = 0;
	$last = null;
	foreach (array_keys($weeks) as $monday) {
		$run = ($last !== null && strtotime($last.' +7 days') === strtotime($monday)) ? $run + 1 : 1;
		$streak = max($streak, $run);
		$last = $monday;
	}
	$out['streak'] = $streak;

	// How that streak compares: the share of the club whose longest run was shorter.
	$shorter = 0;
	foreach ($weeksOf as $memberWeeks) {
		ksort($memberWeeks);
		$best = 0;
		$run = 0;
		$last = null;
		foreach (array_keys($memberWeeks) as $monday) {
			$run = ($last !== null && strtotime($last.' +7 days') === strtotime($monday)) ? $run + 1 : 1;
			$best = max($best, $run);
			$last = $monday;
		}
		if ($best < $streak) { $shorter++; }
	}
	$out['streakBeats'] = (int)floor($shorter / count($weeksOf) * 100);

	// Their place in their family, counting the members familyPoints counts.
	$out['family'] = null;
	if ($member['memFamilyID'] !== null) {
		$q = $db->prepare("SELECT memberID FROM Member WHERE memFamilyID = :f AND (status != 'alumni' OR memberID = :m)");
		$q->execute(array('f' => $member['memFamilyID'], 'm' => $memberID));
		$familyRank = 1;
		$familyPoints = 0;
		$familySize = 0;
		foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $m) {
			$p = isset($points[(int)$m]) ? $points[(int)$m] : 0;
			$familySize++;
			$familyPoints += $p;
			if ($p > $points[$memberID]) { $familyRank++; }
		}
		// And where the family finished among all of them this year.
		$totals = array();
		foreach ($db->query("SELECT familyID FROM Family")->fetchAll(PDO::FETCH_COLUMN) as $f) { $totals[(int)$f] = 0; }
		foreach ($members as $m => $row) {
			if ($row['memFamilyID'] === null || $row['status'] === 'alumni' || !isset($points[$m])) { continue; }
			$f = (int)$row['memFamilyID'];
			$totals[$f] = (isset($totals[$f]) ? $totals[$f] : 0) + $points[$m];
		}
		$ours = isset($totals[(int)$member['memFamilyID']]) ? $totals[(int)$member['memFamilyID']] : 0;
		$standing = 1;
		foreach ($totals as $total) {
			if ($total > $ours) { $standing++; }
		}

		$out['family'] = array(
			'name'     => $member['familyName'],
			'rank'     => $familyRank,
			'size'     => $familySize,
			'share'    => ($familyPoints > 0) ? (int)round($points[$memberID] / $familyPoints * 100) : 0,
			'standing' => $standing,
			'families' => count($totals),
		);
	}

	// All-time, through the end of this year, and the year before for comparison.
	$q = $db->prepare("
		SELECT COUNT(DISTINCT a.eventID) AS events, MIN(e.dateYear) AS since,
		       COUNT(DISTINCT CASE WHEN e.dateYear = :prev THEN a.eventID END) AS lastYear
		FROM AttendsEvent a
		JOIN Event e ON e.eventID = a.eventID
		WHERE a.memberID = :m AND e.dateYear <= :y
		  AND STR_TO_DATE(CONCAT(e.dateMonth,'/',e.dateDay,'/',e.dateYear),'%m/%d/%Y') <= CURDATE()");
	$q->execute(array('prev' => $year - 1, 'm' => $memberID, 'y' => $year));
	$row = $q->fetch(PDO::FETCH_ASSOC);
	$out['allTime'] = array('events' => (int)$row['events'], 'since' => (int)$row['since'], 'lastYear' => (int)$row['lastYear']);

	$out['traits'] = wrapped_traits($out);

	return $out;
}
