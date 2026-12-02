# Reck Club Wrapped

A member's calendar year, two ways: a story that plays like Spotify Wrapped, one
animated slide at a time, and a page of cards underneath it. The story opens over the
page when it loads; "Play your Wrapped" plays it again.

| File | Role |
|---|---|
| `lib/wrapped.php` | Works everything out, plus who may see it and `wrapped_guard()` |
| `wrapped.php` | The page, and the admin controls at the top of it |
| `updateWrapped.php` | Release, send, and take back. Admins only |
| `partials/wrappedBanner.php` | The "your year is ready" banner on `points.php` |
| `partials/wrappedStory.php` | The story's slides. A slide whose stat a member lacks is left out |
| `js/wrapped.js` | Plays the story: timing, progress bars, taps, swipes, keys, pause |
| `css/wrapped.css` | Both the cards and the story, with every animation |

## The story

Each slide runs for its `data-dur` seconds, shown by the bars at the top. Tap or click
the right of the card for the next slide and the left for the previous one, swipe
sideways, or use the arrow keys. Hold, or press space, to pause; swipe down or press
Escape to close. With reduced motion turned on, slides fade in and nothing moves.

On a computer the story is a 9:16 card. On a phone held upright it fills the screen.
Its sizes are in `--u`, which keeps a slide inside the largest 9:16 box that fits, so
the same slide works on a tall phone, a short one with Safari's toolbars, and the card.
Before adding to a slide, check it still fits a 9:16 screen: that is the tightest.

## Never mean

Everyone gets a Wrapped, including someone who made it to two events, so it only ever
celebrates. Nothing says where someone came last, and a stat shows only when it is
something to be proud of:

- The club rank and "top X%" show in the top half only; #1 says #1.
- Family: the slide needs 5% of the family's points; a place in the family, and the
  family's place among all of them, show in the top half only.
- No zeros: no "0 points", no empty event types, no one-week streak.
- The big personas ("Never misses a meeting") need 5 events of that type behind them.
  Below that it is "A bit of everything", or "Special guest" for a very light year.
- "Deep cuts" are only events that really were small (half the usual crowd, or ten
  people). Someone who only went to big events gets their biggest crowd instead.
- Busiest week needs 3 events in it; recurring "top events" need 2 of each.

To check a change, look at the members at the top, middle and bottom of the year, and
at someone with a single event.

## Who can see it

Until an admin does something, only `isAdmin` can open `wrapped.php`, and the link sits
in the Admin menu. An admin can look at any member and any year.

There are two ways to put it in front of members, both from the bar at the top of
`wrapped.php`:

- **Release to everyone** - every member gets their own page for that year.
- **Send to one member** - only the member being viewed gets theirs.

Either way the member sees a banner at the top of their points page (where login lands)
and a Wrapped tab, for `WRAPPED_SHOW_DAYS` days - 5. After that both disappear and the
page is admin-only again. **Release again** / **Send again** restarts the 5 days;
**Take it back** ends it early. A member only ever sees their own page.

## The two tables

The numbers are never stored; only who may see them. Create these on the server before
using the buttons (without them the page still works for admins, and the buttons report
that the tables are missing):

```sql
CREATE TABLE WrappedRelease (
	year       SMALLINT NOT NULL PRIMARY KEY,
	releasedAt DATETIME NOT NULL,
	releasedBy INT NULL
);

CREATE TABLE WrappedSend (
	memberID INT NOT NULL,
	year     SMALLINT NOT NULL,
	sentAt   DATETIME NOT NULL,
	sentBy   INT NULL,
	PRIMARY KEY (memberID, year)
);
```

Neither is one of the tables `backupDatabasex.php` and `revertDatabasex.php` handle, so
a revert leaves them alone.

## Changing the wording

The headline for the mix card and the sign-off are picked by rule in
`wrapped_persona()` and `wrapped_thanks()`, the traits by `wrapped_traits()`, and the
recurring events by the patterns in `wrapped_series_rules()`. Everything else is written
in `wrapped.php` or `partials/wrappedStory.php`, next to the card or slide it belongs to.
