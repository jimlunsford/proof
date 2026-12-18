<?php
/**
 * Build Activity, on page one of the Projects page template, since 2.8.0.
 *
 * A graph of the GitHub contributions GitHub counts for one user, one square
 * per day; three counts for the month: two from the public repositories the
 * project cards link as their Source, and the days of the month the graph
 * shows with a contribution; and each of those repositories' newest merged
 * pull request or published release.
 *
 * WordPress cron fetches the data from GitHub's GraphQL API twice a day and
 * saves it in the proof_build_activity option, which is not autoloaded. A
 * page load only reads that saved copy. It never calls GitHub.
 *
 * The token is the PROOF_GITHUB_TOKEN constant in wp-config.php: a
 * fine-grained GitHub token with read-only access to public repositories. It
 * goes only to api.github.com, in the request's Authorization header. It is
 * never saved, printed, logged or sent to the browser.
 *
 * Each request asks GitHub only for the user's contribution calendar and the
 * public repositories the project cards link as their Source. A repository
 * GitHub reports as private, or doesn't return, is dropped before anything is
 * saved. A failed fetch keeps the last good data and its date, and logs the
 * failure without the token.
 *
 * The block shows only when a GitHub username is saved in the Customizer, the
 * token is defined and there is saved data for that username. Otherwise it
 * prints nothing, and nothing errors.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The time zone Build Activity's days, months and Updated date are in:
 * Indianapolis, Jim's. Its canonical name is America/Indiana/Indianapolis;
 * the older alias, America/Indianapolis, is missing from some servers' time
 * zone data. If even the canonical name were missing, the site's time zone
 * would be used, so the page never errors.
 *
 * @return DateTimeZone
 */
function proof_get_build_activity_timezone() {
	try {
		return new DateTimeZone( 'America/Indiana/Indianapolis' );
	} catch ( Exception $error ) {
		return wp_timezone();
	}
}

/**
 * A GitHub username, or an empty string. GitHub usernames are letters, digits
 * and single hyphens, at most 39 characters, and don't start or end with a
 * hyphen. The Customizer passes the setting as a second argument, which is
 * not used.
 *
 * @param mixed $value Saved value.
 * @return string
 */
function proof_sanitize_github_username_input( $value ) {
	$value = is_string( $value ) ? trim( $value ) : '';

	return 1 === preg_match( '/^[A-Za-z0-9](?:[A-Za-z0-9]|-(?=[A-Za-z0-9])){0,38}$/', $value ) ? $value : '';
}

/**
 * A calendar date as YYYY-MM-DD, or an empty string.
 *
 * @param mixed $value Saved value.
 * @return string
 */
function proof_sanitize_date_input( $value ) {
	$value = is_string( $value ) ? trim( $value ) : '';

	if ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
		return '';
	}

	return $value;
}

/**
 * The GitHub username saved in the Customizer. Empty, the default, turns
 * Build Activity off.
 *
 * @return string
 */
function proof_get_build_activity_username() {
	return proof_sanitize_github_username_input( get_theme_mod( 'proof_build_activity_username', '' ) );
}

/**
 * The start date saved in the Customizer, as YYYY-MM-DD. Empty, the default,
 * means the last 12 months.
 *
 * @return string
 */
function proof_get_build_activity_start_date() {
	return proof_sanitize_date_input( get_theme_mod( 'proof_build_activity_start_date', '' ) );
}

/**
 * The PROOF_GITHUB_TOKEN constant, or an empty string when it isn't defined
 * or isn't a token. Only the fetch reads it, to send it to GitHub.
 *
 * @return string
 */
function proof_get_build_activity_token() {
	if ( ! defined( 'PROOF_GITHUB_TOKEN' ) ) {
		return '';
	}

	$token = constant( 'PROOF_GITHUB_TOKEN' );
	$token = is_string( $token ) ? trim( $token ) : '';

	return 1 === preg_match( '/^[A-Za-z0-9_]+$/', $token ) ? $token : '';
}

/**
 * Whether Build Activity is on: a username saved and the token defined.
 *
 * @return bool
 */
function proof_build_activity_is_enabled() {
	return '' !== proof_get_build_activity_username() && '' !== proof_get_build_activity_token();
}

/**
 * The GitHub repository a project card links as its Source, as owner/name,
 * or an empty string. That is the card's source URL when it is on
 * github.com, or else the card's URL when it is on github.com and the card
 * has no source URL and no saved link label: the link
 * proof_get_project_card_links() labels "Source".
 *
 * @param array $card Project card.
 * @return string
 */
function proof_get_project_card_github_repo( $card ) {
	$field = function( $key ) use ( $card ) {
		return isset( $card[ $key ] ) ? trim( (string) $card[ $key ] ) : '';
	};
	$url   = $field( 'source_url' );

	if ( '' === $url && '' === $field( 'link_label' ) ) {
		$url = $field( 'url' );
	}

	if ( '' === $url || ! proof_is_github_url( $url ) ) {
		return '';
	}

	$parts = explode( '/', trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' ) );

	if ( count( $parts ) < 2 ) {
		return '';
	}

	$owner = $parts[0];
	$name  = preg_replace( '/\.git$/i', '', $parts[1] );

	if ( 1 !== preg_match( '/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,38})$/', $owner ) || 1 !== preg_match( '/^[A-Za-z0-9._-]{1,100}$/', $name ) || in_array( $name, array( '.', '..' ), true ) ) {
		return '';
	}

	return $owner . '/' . $name;
}

/**
 * The project cards Build Activity covers: each card the Projects page shows
 * that has a GitHub Source link, in the cards' order, keyed by card.
 *
 * @return array[] Each with card and repo (owner/name).
 */
function proof_get_build_activity_projects() {
	$projects = array();

	foreach ( proof_get_visible_project_cards() as $key => $card ) {
		$repo = proof_get_project_card_github_repo( $card );

		if ( '' !== $repo ) {
			$projects[ $key ] = array(
				'card' => $card,
				'repo' => $repo,
			);
		}
	}

	return $projects;
}

/**
 * The days a fetch covers, in the Build Activity time zone: from the saved
 * start date, or 12 months back, to today. A start date more than five years
 * back starts five years back, and one after today starts today.
 *
 * @param DateTimeImmutable $now The time of the fetch.
 * @return array The first day and today, each at midnight, then 'start' when
 *               the first day comes from the saved start date, or 'year' for
 *               the last 12 months.
 */
function proof_get_build_activity_range( DateTimeImmutable $now ) {
	$today    = $now->setTimezone( proof_get_build_activity_timezone() )->setTime( 0, 0 );
	$start    = proof_get_build_activity_start_date();
	$first    = '' === $start ? $today->modify( '-1 year' )->modify( '+1 day' ) : new DateTimeImmutable( $start, $today->getTimezone() );
	$earliest = $today->modify( '-5 years' )->modify( '+1 day' );

	if ( $first < $earliest ) {
		$first = $earliest;
	}

	if ( $first > $today ) {
		$first = $today;
	}

	return array( $first, $today, '' === $start ? 'year' : 'start' );
}

/**
 * The spans the contribution calendar is asked for in, since GitHub answers
 * for at most a year at a time: from the first day, 365 days each, the last
 * ending now.
 *
 * @param DateTimeImmutable $first First day, at midnight.
 * @param DateTimeImmutable $now   The time of the fetch.
 * @return DateTimeImmutable[][] Each span's start and end.
 */
function proof_get_build_activity_windows( DateTimeImmutable $first, DateTimeImmutable $now ) {
	$now     = $now->setTimezone( proof_get_build_activity_timezone() );
	$today   = $now->setTime( 0, 0 );
	$windows = array();

	for ( $from = $first; $from <= $today; $from = $last->modify( '+1 day' ) ) {
		$last = $from->modify( '+364 days' );

		if ( $last >= $today ) {
			$windows[] = array( $from, $now );
			break;
		}

		$windows[] = array( $from, $last->setTime( 23, 59, 59 ) );
	}

	return $windows;
}

/**
 * The GraphQL request: the user's contribution calendar, span by span; and
 * for each repository, its default branch's commits since the start of the
 * month, its newest merged pull requests and releases, and a search count of
 * its pull requests merged since the start of the month. Nothing else.
 *
 * @param string            $login Username.
 * @param DateTimeImmutable $first First day, at midnight.
 * @param DateTimeImmutable $now   The time of the fetch.
 * @param string[]          $repos Repositories, as owner/name.
 * @return array The query and its variables.
 */
function proof_build_activity_request( $login, DateTimeImmutable $first, DateTimeImmutable $now, array $repos ) {
	$definitions = array( '$login: String!' );
	$variables   = array( 'login' => $login );
	$calendar    = '';

	foreach ( proof_get_build_activity_windows( $first, $now ) as $index => $window ) {
		$definitions[]               = '$from' . $index . ': DateTime!';
		$definitions[]               = '$to' . $index . ': DateTime!';
		$variables[ 'from' . $index ] = $window[0]->format( 'c' );
		$variables[ 'to' . $index ]   = $window[1]->format( 'c' );
		$calendar                   .= ' c' . $index . ': contributionsCollection(from: $from' . $index . ', to: $to' . $index . ') { contributionCalendar { weeks { contributionDays { date contributionCount contributionLevel } } } }';
	}

	$month    = $now->setTimezone( proof_get_build_activity_timezone() )->setTime( 0, 0 )->modify( 'first day of this month' )->format( 'c' );
	$projects = '';

	if ( $repos ) {
		$definitions[]      = '$since: GitTimestamp!';
		$variables['since'] = $month;
	}

	foreach ( array_values( $repos ) as $index => $repo ) {
		list( $owner, $name ) = explode( '/', $repo, 2 );

		$definitions[]                 = '$owner' . $index . ': String!';
		$definitions[]                 = '$name' . $index . ': String!';
		$definitions[]                 = '$merged' . $index . ': String!';
		$variables[ 'owner' . $index ]  = $owner;
		$variables[ 'name' . $index ]   = $name;
		$variables[ 'merged' . $index ] = 'repo:' . $repo . ' is:pr is:merged merged:>=' . $month;
		$projects                      .= ' r' . $index . ': repository(owner: $owner' . $index . ', name: $name' . $index . ') { nameWithOwner isPrivate defaultBranchRef { target { ... on Commit { history(since: $since) { totalCount } } } } pullRequests(states: MERGED, first: 20, orderBy: {field: UPDATED_AT, direction: DESC}) { nodes { title mergedAt } } releases(first: 10, orderBy: {field: CREATED_AT, direction: DESC}) { nodes { name tagName isDraft publishedAt } } }';
		$projects                      .= ' m' . $index . ': search(type: ISSUE, query: $merged' . $index . ', first: 1) { issueCount }';
	}

	return array(
		'query'     => 'query ProofBuildActivity(' . implode( ', ', $definitions ) . ') { user(login: $login) { login' . $calendar . ' }' . $projects . ' }',
		'variables' => $variables,
	);
}

/**
 * GitHub's contribution levels, as Build Activity's levels 0 to 4.
 *
 * @return int[]
 */
function proof_get_build_activity_levels() {
	return array(
		'NONE'            => 0,
		'FIRST_QUARTILE'  => 1,
		'SECOND_QUARTILE' => 2,
		'THIRD_QUARTILE'  => 3,
		'FOURTH_QUARTILE' => 4,
	);
}

/**
 * A GitHub timestamp's day in the Build Activity time zone, or an empty
 * string.
 *
 * @param mixed $timestamp ISO 8601 timestamp, as GitHub sends it.
 * @return string YYYY-MM-DD.
 */
function proof_build_activity_day( $timestamp ) {
	if ( ! is_string( $timestamp ) || 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:\d{2})$/', $timestamp ) ) {
		return '';
	}

	try {
		return ( new DateTimeImmutable( $timestamp ) )->setTimezone( proof_get_build_activity_timezone() )->format( 'Y-m-d' );
	} catch ( Exception $error ) {
		return '';
	}
}

/**
 * A title as written on GitHub, on one line, or an empty string.
 *
 * @param mixed $title Title.
 * @return string
 */
function proof_build_activity_title( $title ) {
	if ( ! is_string( $title ) ) {
		return '';
	}

	$title = preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', $title );

	return is_string( $title ) ? trim( $title ) : '';
}

/**
 * A repository's newest shipped work: its newest merged pull request or its
 * newest published release, whichever is newer. Drafts are not published.
 *
 * @param array $repository The repository, as GitHub sent it.
 * @return array|null Title, date (YYYY-MM-DD) and type (pull_request or release).
 */
function proof_build_activity_latest_shipped( array $repository ) {
	$latest    = null;
	$candidate = function( $title, $timestamp, $type ) use ( &$latest ) {
		$title = proof_build_activity_title( $title );
		$day   = proof_build_activity_day( $timestamp );

		if ( '' === $title || '' === $day ) {
			return;
		}

		$time = strtotime( $timestamp );

		if ( null === $latest || $time > $latest['time'] ) {
			$latest = array(
				'time'  => $time,
				'title' => $title,
				'date'  => $day,
				'type'  => $type,
			);
		}
	};

	$pulls = isset( $repository['pullRequests']['nodes'] ) && is_array( $repository['pullRequests']['nodes'] ) ? $repository['pullRequests']['nodes'] : array();

	foreach ( $pulls as $pull ) {
		if ( is_array( $pull ) && isset( $pull['title'], $pull['mergedAt'] ) ) {
			$candidate( $pull['title'], $pull['mergedAt'], 'pull_request' );
		}
	}

	$releases = isset( $repository['releases']['nodes'] ) && is_array( $repository['releases']['nodes'] ) ? $repository['releases']['nodes'] : array();

	foreach ( $releases as $release ) {
		if ( ! is_array( $release ) || ! isset( $release['isDraft'], $release['publishedAt'] ) || false !== $release['isDraft'] ) {
			continue;
		}

		$name = proof_build_activity_title( isset( $release['name'] ) ? $release['name'] : '' );
		$candidate( '' !== $name ? $name : ( isset( $release['tagName'] ) ? $release['tagName'] : '' ), $release['publishedAt'], 'release' );
	}

	if ( null === $latest ) {
		return null;
	}

	unset( $latest['time'] );

	return $latest;
}

/**
 * The kinds of the errors in a GraphQL answer, for the log. Only their types
 * are named: a message can quote what was asked for.
 *
 * @param mixed $body The decoded answer.
 * @return string
 */
function proof_build_activity_error_types( $body ) {
	if ( ! is_array( $body ) || empty( $body['errors'] ) || ! is_array( $body['errors'] ) ) {
		return '';
	}

	$types = array();

	foreach ( $body['errors'] as $error ) {
		$type    = is_array( $error ) && isset( $error['type'] ) && is_string( $error['type'] ) && 1 === preg_match( '/^[A-Z_]{1,40}$/', $error['type'] ) ? $error['type'] : 'UNKNOWN';
		$types[] = $type;
	}

	return ' GraphQL errors: ' . implode( ', ', array_unique( $types ) ) . '.';
}

/**
 * Build Activity's data from GitHub's answer, or the reason there is none.
 * Everything is checked, and only what the block shows is kept: each day's
 * count and level, the month's three counts, and each public repository's
 * newest shipped work. A repository GitHub reports as private, or doesn't
 * return, is dropped, and counts for nothing.
 *
 * @param array|WP_Error    $response The answer, as wp_remote_post() returns it.
 * @param string            $login    Username asked for.
 * @param DateTimeImmutable $first    First day asked for.
 * @param DateTimeImmutable $now      The time of the fetch.
 * @param string[]          $repos    Repositories asked for, as owner/name.
 * @param string            $range    'start' when the first day is the saved
 *                                    start date, or 'year' for the last 12
 *                                    months, as proof_get_build_activity_range()
 *                                    says.
 * @return array|WP_Error
 */
function proof_build_activity_parse( $response, $login, DateTimeImmutable $first, DateTimeImmutable $now, array $repos, $range ) {
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'proof_build_activity_request', 'The request failed: ' . $response->get_error_code() . ', ' . $response->get_error_message() );
	}

	$status = (int) wp_remote_retrieve_response_code( $response );

	if ( 200 !== $status ) {
		return new WP_Error( 'proof_build_activity_http', 'GitHub answered HTTP ' . $status . '.' );
	}

	$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	$data = is_array( $body ) && isset( $body['data'] ) && is_array( $body['data'] ) ? $body['data'] : null;
	$user = $data && isset( $data['user'] ) && is_array( $data['user'] ) ? $data['user'] : null;

	if ( ! $user || ! isset( $user['login'] ) || ! is_string( $user['login'] ) || 0 !== strcasecmp( $user['login'], $login ) || '' === proof_sanitize_github_username_input( $user['login'] ) ) {
		return new WP_Error( 'proof_build_activity_user', 'GitHub sent no contribution calendar for the user.' . proof_build_activity_error_types( $body ) );
	}

	$levels = proof_get_build_activity_levels();
	$days   = array();

	foreach ( array_keys( proof_get_build_activity_windows( $first, $now ) ) as $index ) {
		$weeks = isset( $user[ 'c' . $index ]['contributionCalendar']['weeks'] ) && is_array( $user[ 'c' . $index ]['contributionCalendar']['weeks'] ) ? $user[ 'c' . $index ]['contributionCalendar']['weeks'] : null;

		if ( null === $weeks ) {
			return new WP_Error( 'proof_build_activity_calendar', 'GitHub sent an incomplete contribution calendar.' . proof_build_activity_error_types( $body ) );
		}

		foreach ( $weeks as $week ) {
			$week_days = is_array( $week ) && isset( $week['contributionDays'] ) && is_array( $week['contributionDays'] ) ? $week['contributionDays'] : array();

			foreach ( $week_days as $day ) {
				if ( ! is_array( $day ) || ! isset( $day['date'], $day['contributionCount'], $day['contributionLevel'] ) || ! is_string( $day['date'] ) || '' === proof_sanitize_date_input( $day['date'] )
					|| ! is_int( $day['contributionCount'] ) || $day['contributionCount'] < 0 || ! is_string( $day['contributionLevel'] ) || ! isset( $levels[ $day['contributionLevel'] ] ) ) {
					return new WP_Error( 'proof_build_activity_calendar', 'GitHub sent a day the block cannot read.' );
				}

				$days[ $day['date'] ] = array( $day['contributionCount'], $levels[ $day['contributionLevel'] ] );
			}
		}
	}

	// One entry for each day from the first, until GitHub has no more. The
	// graph ends there: today, or yesterday if GitHub hasn't started today.
	// Any other missing day fails the fetch.
	$zone  = proof_get_build_activity_timezone();
	$today = $now->setTimezone( $zone )->setTime( 0, 0 );
	$list  = array();

	for ( $day = $first; $day <= $today && isset( $days[ $day->format( 'Y-m-d' ) ] ); $day = $day->modify( '+1 day' ) ) {
		$list[] = $days[ $day->format( 'Y-m-d' ) ];
	}

	if ( ! $list || $day < $today ) {
		return new WP_Error( 'proof_build_activity_calendar', 'GitHub\'s contribution calendar is missing days.' );
	}

	$month = array(
		'key'     => $today->format( 'Y-m' ),
		'commits' => 0,
		'merged'  => 0,
	);
	$saved = array();

	foreach ( array_values( $repos ) as $index => $repo ) {
		$repository = isset( $data[ 'r' . $index ] ) && is_array( $data[ 'r' . $index ] ) ? $data[ 'r' . $index ] : null;

		// Not returned, not public, or not the repository asked for: dropped.
		if ( ! $repository || ! array_key_exists( 'isPrivate', $repository ) || false !== $repository['isPrivate'] || ! isset( $repository['nameWithOwner'] ) || ! is_string( $repository['nameWithOwner'] ) || 0 !== strcasecmp( $repository['nameWithOwner'], $repo ) ) {
			continue;
		}

		$merged  = isset( $data[ 'm' . $index ]['issueCount'] ) ? $data[ 'm' . $index ]['issueCount'] : null;
		$commits = isset( $repository['defaultBranchRef'] ) ? ( isset( $repository['defaultBranchRef']['target']['history']['totalCount'] ) ? $repository['defaultBranchRef']['target']['history']['totalCount'] : null ) : 0;

		if ( ! is_int( $merged ) || $merged < 0 || ! is_int( $commits ) || $commits < 0 ) {
			return new WP_Error( 'proof_build_activity_counts', 'GitHub sent no count for a project.' . proof_build_activity_error_types( $body ) );
		}

		$month['commits'] += $commits;
		$month['merged']  += $merged;
		$saved[ strtolower( $repo ) ] = array( 'shipped' => proof_build_activity_latest_shipped( $repository ) );
	}

	return array(
		'version' => 1,
		'login'   => $user['login'],
		'fetched' => $now->setTimezone( $zone )->format( 'Y-m-d' ),
		'start'   => $first->format( 'Y-m-d' ),
		'range'   => 'year' === $range ? 'year' : 'start',
		'days'    => $list,
		'month'   => $month,
		'repos'   => $saved,
	);
}

/**
 * Fetch Build Activity's data from GitHub and save it. WordPress cron runs
 * this twice a day. With Build Activity off it does nothing. A failed fetch
 * keeps the last good data and logs why, without the token.
 *
 * @param DateTimeImmutable|null $now The time of the fetch: now, unless a
 *                                    test gives one. Cron gives none.
 * @return bool Whether new data was saved.
 */
function proof_build_activity_fetch( $now = null ) {
	$login = proof_get_build_activity_username();
	$token = proof_get_build_activity_token();

	if ( '' === $login || '' === $token ) {
		return false;
	}

	$now   = $now instanceof DateTimeImmutable ? $now->setTimezone( proof_get_build_activity_timezone() ) : new DateTimeImmutable( 'now', proof_get_build_activity_timezone() );
	$repos = array();

	list( $first, , $range ) = proof_get_build_activity_range( $now );

	// Each repository once, as the first card that links it spells it.
	foreach ( proof_get_build_activity_projects() as $project ) {
		$key = strtolower( $project['repo'] );

		if ( ! isset( $repos[ $key ] ) ) {
			$repos[ $key ] = $project['repo'];
		}
	}

	$repos    = array_values( $repos );
	$response = wp_remote_post(
		'https://api.github.com/graphql',
		array(
			'timeout'             => 20,
			'redirection'         => 0,
			'limit_response_size' => 1048576,
			'headers'             => array(
				'Authorization' => 'bearer ' . $token,
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
				'User-Agent'    => 'Proof WordPress Theme',
			),
			'body'                => wp_json_encode( proof_build_activity_request( $login, $first, $now, $repos ) ),
		)
	);
	$data     = proof_build_activity_parse( $response, $login, $first, $now, $repos, $range );

	if ( is_wp_error( $data ) ) {
		// The reason never holds the token, even if an error message quotes it.
		$reason = str_replace( $token, '[token]', $data->get_error_message() );
		update_option(
			'proof_build_activity_status',
			array(
				'checked' => $now->format( 'Y-m-d' ),
				'result'  => $data->get_error_code(),
			),
			false
		);
		error_log( 'Proof Build Activity: the GitHub fetch failed, so the last good data stays. ' . $reason );

		return false;
	}

	update_option( 'proof_build_activity', $data, false );
	update_option(
		'proof_build_activity_status',
		array(
			'checked' => $now->format( 'Y-m-d' ),
			'result'  => 'saved',
		),
		false
	);

	return true;
}
add_action( 'proof_build_activity_fetch', 'proof_build_activity_fetch', 10, 0 );

/**
 * Keep the fetch on WordPress cron's twice-daily schedule while Build
 * Activity is on, and off it while it is off.
 */
function proof_build_activity_schedule() {
	$next = wp_next_scheduled( 'proof_build_activity_fetch' );

	if ( proof_build_activity_is_enabled() ) {
		if ( ! $next ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'twicedaily', 'proof_build_activity_fetch' );
		}
	} elseif ( $next ) {
		wp_clear_scheduled_hook( 'proof_build_activity_fetch' );
	}
}
add_action( 'init', 'proof_build_activity_schedule' );

/**
 * After the Customizer saves, fetch again soon, so a new username or start
 * date shows without waiting for the schedule.
 */
function proof_build_activity_fetch_soon() {
	if ( proof_build_activity_is_enabled() ) {
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'proof_build_activity_fetch' );
	}
}
add_action( 'customize_save_after', 'proof_build_activity_fetch_soon' );

/**
 * Take the fetch off the schedule when the site switches to another theme.
 */
function proof_build_activity_unschedule() {
	wp_clear_scheduled_hook( 'proof_build_activity_fetch' );
}
add_action( 'switch_theme', 'proof_build_activity_unschedule' );

/**
 * Whether saved data has the shape the block reads. Anything else is treated
 * as no data.
 *
 * @param mixed $data Saved data.
 * @return bool
 */
function proof_build_activity_is_valid( $data ) {
	if ( ! is_array( $data ) || 1 !== ( isset( $data['version'] ) ? $data['version'] : null ) || ! isset( $data['login'], $data['fetched'], $data['start'], $data['range'], $data['days'], $data['month'], $data['repos'] ) ) {
		return false;
	}

	if ( '' === proof_sanitize_github_username_input( $data['login'] ) || '' === proof_sanitize_date_input( $data['fetched'] ) || '' === proof_sanitize_date_input( $data['start'] ) || ! in_array( $data['range'], array( 'start', 'year' ), true ) || ! is_array( $data['days'] ) || ! $data['days'] || ! is_array( $data['repos'] ) ) {
		return false;
	}

	foreach ( $data['days'] as $index => $day ) {
		if ( ! is_int( $index ) || ! is_array( $day ) || 2 !== count( $day ) || ! isset( $day[0], $day[1] ) || ! is_int( $day[0] ) || $day[0] < 0 || ! in_array( $day[1], array( 0, 1, 2, 3, 4 ), true ) ) {
			return false;
		}
	}

	$month = $data['month'];

	if ( ! is_array( $month ) || ! isset( $month['key'], $month['commits'], $month['merged'] ) || 1 !== preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', (string) $month['key'] ) ) {
		return false;
	}

	foreach ( array( 'commits', 'merged' ) as $count ) {
		if ( ! is_int( $month[ $count ] ) || $month[ $count ] < 0 ) {
			return false;
		}
	}

	foreach ( $data['repos'] as $repo => $saved ) {
		$shipped = is_array( $saved ) && array_key_exists( 'shipped', $saved ) ? $saved['shipped'] : false;

		if ( ! is_string( $repo ) || false === $shipped || ( null !== $shipped && ( ! is_array( $shipped ) || ! isset( $shipped['title'], $shipped['date'] ) || ! is_string( $shipped['title'] ) || '' === $shipped['title'] || '' === proof_sanitize_date_input( $shipped['date'] ) ) ) ) {
			return false;
		}
	}

	return true;
}

/**
 * The saved data the block shows, or null: with Build Activity off, with no
 * saved data, or with data saved for another username.
 *
 * @return array|null
 */
function proof_get_build_activity() {
	$login = proof_get_build_activity_username();

	if ( '' === $login || '' === proof_get_build_activity_token() ) {
		return null;
	}

	$data = get_option( 'proof_build_activity' );

	return proof_build_activity_is_valid( $data ) && 0 === strcasecmp( $data['login'], $login ) ? $data : null;
}

/**
 * A YYYY-MM-DD date in a wp_date() format, in the Build Activity time zone.
 *
 * @param string $date   Date.
 * @param string $format Format.
 * @return string
 */
function proof_build_activity_format_date( $date, $format ) {
	$zone = proof_get_build_activity_timezone();

	return wp_date( $format, ( new DateTimeImmutable( $date, $zone ) )->getTimestamp(), $zone );
}

/**
 * A day's count as text: "No contributions", "1 contribution", "23
 * contributions".
 *
 * @param int $count Count.
 * @return string
 */
function proof_build_activity_count_text( $count ) {
	if ( 0 === $count ) {
		return __( 'No contributions', 'proof' );
	}

	/* translators: %s: number of contributions. */
	return sprintf( _n( '%s contribution', '%s contributions', $count, 'proof' ), number_format_i18n( $count ) );
}

/**
 * Everything the Build Activity block prints, worked out from the saved data,
 * or null when it prints nothing.
 *
 * @return array|null
 */
function proof_get_build_activity_view() {
	$data = proof_get_build_activity();

	if ( null === $data ) {
		return null;
	}

	$zone    = proof_get_build_activity_timezone();
	$first   = new DateTimeImmutable( $data['start'], $zone );
	$offset  = (int) $first->format( 'w' );
	$days    = array();
	$months  = array();
	$last    = -2;
	$pending = null;
	$total   = 0;
	$active  = 0;
	$busiest = null;
	// Active Days: the days of the month of the fetch the graph shows with at
	// least one contribution, counted here so the number always matches the
	// graph.
	$month_days = 0;
	$month_key  = $data['month']['key'] . '-';

	foreach ( $data['days'] as $index => $day ) {
		$date   = $first->modify( '+' . $index . ' days' );
		$key    = $date->format( 'Y-m-d' );
		$column = intdiv( $offset + $index, 7 );
		$text   = sprintf(
			/* translators: 1: a date, 2: the number of contributions on that day. */
			__( '%1$s: %2$s', 'proof' ),
			proof_build_activity_format_date( $key, 'l, F j, Y' ),
			proof_build_activity_count_text( $day[0] )
		);

		// A month's name sits over the week its first day is in, and the
		// first month's over the first week. Two names need a week between
		// them: a month whose first week is too close to the last name moves
		// to its next week with room, and is left out if it has none.
		if ( 0 === $index || '01' === $date->format( 'd' ) ) {
			$pending = $key;
		}

		if ( null !== $pending && $column - $last >= 2 ) {
			$months[ $column ] = proof_build_activity_format_date( $pending, 'M' );
			$last              = $column;
			$pending           = null;
		}

		$days[] = array(
			'date'  => $key,
			'level' => $day[1],
			'text'  => $text,
		);

		$total      += $day[0];
		$active     += $day[0] > 0 ? 1 : 0;
		$month_days += $day[0] > 0 && 0 === strpos( $key, $month_key ) ? 1 : 0;

		if ( $day[0] > 0 && ( null === $busiest || $day[0] > $busiest[1] ) ) {
			$busiest = array( $key, $day[0] );
		}
	}

	$end     = end( $days )['date'];
	$weeks   = intdiv( $offset + count( $days ) - 1, 7 ) + 1;
	$summary = sprintf(
		/* translators: 1: number of contributions, 2: first date, 3: last date. */
		_n( '%1$s contribution from %2$s to %3$s.', '%1$s contributions from %2$s to %3$s.', $total, 'proof' ),
		number_format_i18n( $total ),
		proof_build_activity_format_date( $data['start'], 'F j, Y' ),
		proof_build_activity_format_date( $end, 'F j, Y' )
	) . ' ' . sprintf(
		/* translators: 1: number of days with a contribution, 2: number of days. */
		_n( '%1$s of %2$s day had at least one.', '%1$s of %2$s days had at least one.', count( $days ), 'proof' ),
		number_format_i18n( $active ),
		number_format_i18n( count( $days ) )
	);

	if ( $busiest ) {
		$summary .= ' ' . sprintf(
			/* translators: 1: a date, 2: the number of contributions on that day. */
			__( 'The busiest day was %1$s, with %2$s.', 'proof' ),
			proof_build_activity_format_date( $busiest[0], 'F j, Y' ),
			proof_build_activity_count_text( $busiest[1] )
		);
	}

	$month_name = proof_build_activity_format_date( $data['month']['key'] . '-01', 'F' );
	$counts     = array(
		array(
			'number' => $data['month']['commits'],
			/* translators: %s: a month's name. */
			'label'  => sprintf( __( 'Project Commits in %s', 'proof' ), $month_name ),
		),
		array(
			'number' => $data['month']['merged'],
			/* translators: %s: a month's name. */
			'label'  => sprintf( __( 'Project Pull Requests Merged in %s', 'proof' ), $month_name ),
		),
		array(
			'number' => $month_days,
			/* translators: %s: a month's name. */
			'label'  => sprintf( __( 'Active Days in %s', 'proof' ), $month_name ),
		),
	);
	$rows       = array();
	$year       = substr( $data['fetched'], 0, 4 );

	foreach ( proof_get_build_activity_projects() as $project ) {
		$repo = strtolower( $project['repo'] );

		if ( ! isset( $data['repos'][ $repo ] ) ) {
			continue;
		}

		$shipped = $data['repos'][ $repo ]['shipped'];
		$title   = isset( $project['card']['title'] ) ? trim( (string) $project['card']['title'] ) : '';
		$rows[]  = array(
			'project'      => '' !== $title ? $title : $project['repo'],
			'shipped'      => $shipped ? $shipped['title'] : __( 'No merged pull request or release yet.', 'proof' ),
			'date'         => $shipped ? $shipped['date'] : '',
			'date_text'    => $shipped ? proof_build_activity_format_date( $shipped['date'], substr( $shipped['date'], 0, 4 ) === $year ? 'M j' : 'M j, Y' ) : '',
			'notes_url'    => proof_get_project_card_notes_url( $project['card'] ),
			'notes_name'   => proof_get_project_card_link_name( __( 'Build Notes', 'proof' ), $title ),
		);
	}

	// With no start date saved, the graph is the last 12 months.
	if ( 'year' === $data['range'] ) {
		$description = __( 'Each square is one day of the last 12 months. Darker means more GitHub contributions that day.', 'proof' );
	} else {
		/* translators: %s: the first date the graph shows. */
		$description = sprintf( __( 'Each square is one day since %s. Darker means more GitHub contributions that day.', 'proof' ), proof_build_activity_format_date( $data['start'], 'F j, Y' ) );
	}

	return array(
		'description' => $description,
		'summary'     => $summary,
		'offset'      => $offset,
		'weeks'       => $weeks,
		'months'      => $months,
		'days'        => $days,
		'counts'      => $counts,
		'rows'        => $rows,
		/* translators: %s: the date the data was fetched. */
		'updated'     => sprintf( __( 'Updated %s.', 'proof' ), proof_build_activity_format_date( $data['fetched'], 'F j, Y' ) ),
		'profile_url' => 'https://github.com/' . $data['login'],
	);
}
