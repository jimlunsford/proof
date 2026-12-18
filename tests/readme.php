<?php
/**
 * Offline README check, from the README pass of December 18, 2026, for every
 * change from now on. README.md is the repository's introduction on GitHub
 * and follows the project README standard. Checked here, on this tree's
 * README.md, or on FILE when one is named:
 *
 * 1. Sections: it starts with its one title, "# Proof", and an opening
 *    paragraph, then has Screenshots, What It Does, How It Was Built, Run It,
 *    Status, Documents, License and Credits, and About the Maintainer, each
 *    once and in that order.
 * 2. Title case: every heading follows the rule for labels in
 *    docs/THEME-MAINTENANCE.md (Labels): each word starts with a capital
 *    letter, except a, an, the, and, but, or, nor, at, by, for, in, of, on, to
 *    and as inside a heading. A word with a digit in it, and code, are left as
 *    they are.
 * 3. Dashes: no em dash and no en dash.
 * 4. Wording: none of the retired wording tests/default-wording.php lists,
 *    and not the retired word "proof" in lowercase, outside code and link
 *    addresses (the theme's name, Proof, is capitalized); none of the
 *    phrases Open to Work's defaults held before 2.7.0, which that file keeps
 *    as hashes; and no job-hunt phrase from the list below. Matching ignores
 *    case, markup and punctuation, and takes whole words only.
 * 5. Versions:
 *    - "Current version", under "## Status", starts with style.css's Version,
 *      and the changelog's first entry is that version;
 *    - "Live on JimLunsford.com" starts with the version of the newest
 *      changelog entry with a line saying it is live on JimLunsford.com,
 *      gives a date from that line, links the pull request that line links,
 *      and links that entry;
 *    - every changelog version from 2.0.23 on has a verification record,
 *      tests/evidence/X.Y.Z.md, and the README's line about the records names
 *      each older version that has one;
 *    - the PHP versions it names for CI are the offline job's matrix in
 *      .github/workflows/checks.yml, and the number of pinned stacks it
 *      names is the integration job's.
 * 6. Requirements: "## Run It" names the WordPress and PHP floors style.css
 *    states, and the Node.js and npm floors in
 *    tests/seo-integration/package.json.
 * 7. Links: every relative link and image names a file or folder that is
 *    here, and its anchor, if any, a heading of that Markdown file. An
 *    address on github.com/jimlunsford/proof's main branch names a path that
 *    is here.
 * 8. Alt text: every image, in Markdown or HTML, has alt text.
 * 9. Images: every image is a file in docs/images/, never a folder, a file
 *    elsewhere or another site's address, and every file in docs/images/ is
 *    shown. Images that share a row, a line or an HTML table row, each have
 *    a width, and the same one.
 * 10. Maintainer: "## About the Maintainer" lists the featured projects in
 *    their order, Proof's entry is "this project.", and its closing line
 *    links Work With Jim and the contact page.
 *
 * Then it changes this tree's README.md in one way for each check, and the
 * facts it is checked against in a few ways, and confirms the check finds
 * each change, so no check passes by finding nothing.
 *
 * php tests/readme.php [FILE]
 *
 * FILE is checked in place of README.md, its links read from the repository
 * root as README.md's are, and the changes are not made.
 */
if ( 'cli' !== PHP_SAPI ) { exit; }

if ( ! function_exists( 'mb_strtolower' ) || ! function_exists( 'token_get_all' ) ) {
	fwrite( STDERR, "The README check needs PHP's mbstring and tokenizer extensions.\n" );
	exit( 2 );
}

const PROOF_README_TITLE      = 'Proof';
const PROOF_README_REPOSITORY = 'https://github.com/jimlunsford/proof';
const PROOF_README_SECTIONS   = array( 'Screenshots', 'What It Does', 'How It Was Built', 'Run It', 'Status', 'Documents', 'License and Credits', 'About the Maintainer' );
const PROOF_README_MINOR      = array( 'a', 'an', 'the', 'and', 'but', 'or', 'nor', 'at', 'by', 'for', 'in', 'of', 'on', 'to', 'as' );
const PROOF_README_CHECKS     = array( 'Sections', 'Title case', 'Dashes', 'Wording', 'Versions', 'Requirements', 'Links', 'Alt text', 'Images', 'Maintainer' );
// Every version from this one on has a verification record.
const PROOF_README_RECORDS_FROM = '2.0.23';
// Job-hunt language, which the README never uses: it is on GitHub.
const PROOF_README_JOB_HUNT = array( 'open to work', 'open to roles', 'open to new roles', 'open to remote roles', 'looking for work', 'looking for a job', 'looking for a role', 'job search', 'job hunt', 'hire me', 'available for hire' );
// The featured projects, in the order they appear everywhere.
const PROOF_README_PROJECTS = array( 'Free Country', 'Bonumark Stream', 'Legend of the Green Dragon: Resurrection', 'Only Empowerment', 'Proof' );
const PROOF_README_WORK_WITH_JIM = 'https://jimlunsford.com/work-with-jim/';
const PROOF_README_CONTACT       = 'https://jimlunsford.com/contact-jim-lunsford/';

function proof_readme_contains( $haystack, $needle ) {
	return false !== strpos( (string) $haystack, (string) $needle );
}

function proof_readme_starts_with( $haystack, $needle ) {
	return 0 === strncmp( (string) $haystack, (string) $needle, strlen( (string) $needle ) );
}

// $text with every line of a fenced code block emptied, so line numbers stay.
function proof_readme_without_code( $text ) {
	$lines    = preg_split( '/\R/', (string) $text );
	$in_fence = false;
	foreach ( $lines as $index => $line ) {
		$fence = 1 === preg_match( '/^\s*(```|~~~)/', $line );
		if ( $fence || $in_fence ) {
			$lines[ $index ] = '';
		}
		$in_fence = $fence ? ! $in_fence : $in_fence;
	}
	return implode( "\n", $lines );
}

// The headings of $text, outside code blocks: level, text and line.
function proof_readme_headings( $text ) {
	$headings = array();
	foreach ( explode( "\n", proof_readme_without_code( $text ) ) as $index => $line ) {
		if ( 1 === preg_match( '/^(#{1,6})[ \t]+(.*?)(?:[ \t]+#+)?[ \t]*$/', $line, $match ) ) {
			$headings[] = array(
				'level' => strlen( $match[1] ),
				'text'  => $match[2],
				'line'  => $index + 1,
			);
		}
	}
	return $headings;
}

// The text under "## $name" in $text, up to the next "## " heading.
function proof_readme_section( $text, $name ) {
	if ( 1 !== preg_match( '/^## ' . preg_quote( $name, '/' ) . '[ \t]*\R(.*?)(?=^## |\z)/ms', (string) $text, $match ) ) {
		return null;
	}
	return $match[1];
}

// The anchor GitHub gives a heading.
function proof_readme_slug( $heading ) {
	$plain = preg_replace( '/!?\[([^\]]*)\]\([^)]*\)/', '$1', (string) $heading );
	$plain = preg_replace( '/<[^>]+>/', '', str_replace( array( '`', '**', '__' ), '', $plain ) );
	return str_replace( ' ', '-', preg_replace( '/[^\p{L}\p{M}\p{N}\p{Pc}\- ]/u', '', mb_strtolower( $plain, 'UTF-8' ) ) );
}

// The anchors of a Markdown file: its headings', as GitHub makes them, and
// the ids and names of its HTML anchors.
function proof_readme_anchors( $text ) {
	$anchors = array();
	$seen    = array();
	foreach ( proof_readme_headings( $text ) as $heading ) {
		$slug   = proof_readme_slug( $heading['text'] );
		$repeat = isset( $seen[ $slug ] ) ? $seen[ $slug ] : 0;
		$seen[ $slug ] = $repeat + 1;
		$anchors[ 0 === $repeat ? $slug : $slug . '-' . $repeat ] = true;
	}
	if ( preg_match_all( '/<a\s[^>]*\b(?:id|name)\s*=\s*["\']([^"\']+)["\']/i', (string) $text, $matches ) > 0 ) {
		foreach ( $matches[1] as $anchor ) {
			$anchors[ $anchor ] = true;
		}
	}
	return $anchors;
}

// $text with code spans and fenced code turned to spaces of the same length,
// so offsets and line numbers stay.
function proof_readme_without_spans( $text ) {
	return preg_replace_callback(
		'/`[^`\n]*`/',
		function ( $match ) {
			return str_repeat( ' ', strlen( $match[0] ) );
		},
		proof_readme_without_code( $text )
	);
}

// The links and images of $text, outside code: Markdown images and links,
// also inside one another, reference definitions, and HTML img and a tags.
// An HTML image's width is its width attribute; a Markdown image has none.
function proof_readme_links( $text ) {
	$text        = proof_readme_without_spans( $text );
	$line_of     = function ( $offset ) use ( $text ) {
		return substr_count( $text, "\n", 0, $offset ) + 1;
	};
	$links       = array();
	$destination = '\(\s*<?([^()\s<>]*)>?(?:\s+"[^"]*")?\s*\)';
	if ( preg_match_all( '/!\[([^\[\]]*)\]' . $destination . '/', $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) > 0 ) {
		foreach ( $matches as $match ) {
			$links[] = array( 'image' => true, 'target' => $match[2][0], 'alt' => $match[1][0], 'width' => null, 'line' => $line_of( $match[0][1] ) );
		}
	}
	// An image inside a link's text counts as its alt text.
	$link_text = preg_replace_callback(
		'/!\[([^\[\]]*)\]' . $destination . '/',
		function ( $match ) {
			return str_pad( $match[1], strlen( $match[0] ) );
		},
		$text
	);
	if ( preg_match_all( '/(?<!!)\[([^\[\]]*)\]' . $destination . '/', $link_text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) > 0 ) {
		foreach ( $matches as $match ) {
			$links[] = array( 'image' => false, 'target' => $match[2][0], 'alt' => '', 'width' => null, 'line' => $line_of( $match[0][1] ) );
		}
	}
	if ( preg_match_all( '/^[ \t]{0,3}\[[^\]]+\]:[ \t]*<?([^\s>]+)>?/m', $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) > 0 ) {
		foreach ( $matches as $match ) {
			$links[] = array( 'image' => false, 'target' => $match[1][0], 'alt' => '', 'width' => null, 'line' => $line_of( $match[0][1] ) );
		}
	}
	$attribute = function ( $tag, $name ) {
		if ( 1 !== preg_match( '/\s' . $name . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $tag, $value ) ) {
			return null;
		}
		return isset( $value[2] ) && '' !== $value[2] ? $value[2] : $value[1];
	};
	if ( preg_match_all( '/<(img|a)\b[^>]*>/i', $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) > 0 ) {
		foreach ( $matches as $match ) {
			$image  = 'img' === strtolower( $match[1][0] );
			$target = $attribute( $match[0][0], $image ? 'src' : 'href' );
			if ( $image || null !== $target ) {
				$links[] = array( 'image' => $image, 'target' => (string) $target, 'alt' => (string) $attribute( $match[0][0], 'alt' ), 'width' => $image ? $attribute( $match[0][0], 'width' ) : null, 'line' => $line_of( $match[0][1] ) );
			}
		}
	}
	usort(
		$links,
		function ( $a, $b ) {
			return $a['line'] - $b['line'];
		}
	);
	return $links;
}

// The rows images can share in $text, outside code: each HTML table row,
// whatever lines it takes, and each line outside one, with its first line.
function proof_readme_rows( $text ) {
	$text = proof_readme_without_spans( $text );
	$rows = array();
	if ( preg_match_all( '/<tr\b.*?<\/tr\s*>/is', $text, $matches, PREG_OFFSET_CAPTURE ) > 0 ) {
		foreach ( $matches[0] as $match ) {
			$rows[] = array( 'text' => $match[0], 'line' => substr_count( $text, "\n", 0, $match[1] ) + 1 );
			// Blanked to the same length, so the other offsets and lines stay.
			$text = substr_replace( $text, preg_replace( '/[^\n]/', ' ', $match[0] ), $match[1], strlen( $match[0] ) );
		}
	}
	foreach ( explode( "\n", $text ) as $index => $line ) {
		$rows[] = array( 'text' => $line, 'line' => $index + 1 );
	}
	return $rows;
}

// A text's words: markup and entities removed, lowercase, split at anything
// that is not a letter or a digit, as tests/default-wording.php reads them.
function proof_readme_words( $text ) {
	$text = html_entity_decode( strip_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', mb_strtolower( $text, 'UTF-8' ) ) );
	return '' === $text ? array() : explode( ' ', $text );
}

// The phrases of $phrases, and of $hashed (each a word count and the SHA-256
// of the words, lowercase, joined by single spaces), that $text holds, as
// whole words.
function proof_readme_phrase_hits( $text, $phrases, $hashed ) {
	$words  = proof_readme_words( $text );
	$joined = ' ' . implode( ' ', $words ) . ' ';
	$hits   = array();
	foreach ( $phrases as $phrase ) {
		$wanted = proof_readme_words( $phrase );
		if ( $wanted && proof_readme_contains( $joined, ' ' . implode( ' ', $wanted ) . ' ' ) ) {
			$hits[] = '"' . $phrase . '"';
		}
	}
	foreach ( $hashed as $label => $hash ) {
		for ( $at = 0; $at + $hash[0] <= count( $words ); $at++ ) {
			if ( hash( 'sha256', implode( ' ', array_slice( $words, $at, $hash[0] ) ) ) === $hash[1] ) {
				$hits[] = $label;
				break;
			}
		}
	}
	return $hits;
}

// "A", "A and B", or "A, B, and C".
function proof_readme_series( $items ) {
	$items = array_values( $items );
	if ( count( $items ) < 3 ) {
		return implode( ' and ', $items );
	}
	$last = array_pop( $items );
	return implode( ', ', $items ) . ', and ' . $last;
}

// The value of a single-quoted or double-quoted PHP string token.
function proof_readme_string_value( $token ) {
	$quote = $token[0];
	$inner = substr( $token, 1, -1 );
	return "'" === $quote ? str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $inner ) : stripcslashes( $inner );
}

// The retired wording and the hashed Open to Work phrases, read from
// tests/default-wording.php, which keeps them.
function proof_readme_wording_lists( $path ) {
	$lists  = array( '$retired' => null, '$hashed' => null );
	$tokens = token_get_all( (string) file_get_contents( $path ) );
	$count  = count( $tokens );
	for ( $at = 0; $at < $count; $at++ ) {
		$token = $tokens[ $at ];
		if ( ! is_array( $token ) || T_VARIABLE !== $token[0] || ! array_key_exists( $token[1], $lists ) || null !== $lists[ $token[1] ] ) {
			continue;
		}
		$next = $at + 1;
		while ( $next < $count && is_array( $tokens[ $next ] ) && T_WHITESPACE === $tokens[ $next ][0] ) {
			$next++;
		}
		if ( $next >= $count || '=' !== $tokens[ $next ] ) {
			continue;
		}
		$values = array();
		for ( $value = $next + 1; $value < $count && ';' !== $tokens[ $value ]; $value++ ) {
			if ( is_array( $tokens[ $value ] ) && T_CONSTANT_ENCAPSED_STRING === $tokens[ $value ][0] ) {
				$values[] = proof_readme_string_value( $tokens[ $value ][1] );
			} elseif ( is_array( $tokens[ $value ] ) && T_LNUMBER === $tokens[ $value ][0] ) {
				$values[] = (int) $tokens[ $value ][1];
			}
		}
		$lists[ $token[1] ] = $values;
	}
	$hashed = array();
	foreach ( array_chunk( (array) $lists['$hashed'], 3 ) as $entry ) {
		if ( 3 === count( $entry ) && is_string( $entry[0] ) && is_int( $entry[1] ) && 1 === preg_match( '/^[0-9a-f]{64}$/', (string) $entry[2] ) ) {
			$hashed[ $entry[0] ] = array( $entry[1], $entry[2] );
		}
	}
	return array( 'retired' => (array) $lists['$retired'], 'hashed' => $hashed );
}

/**
 * What the README is checked against, read from $root: style.css, the
 * changelog, the verification records, the CI workflow, the test toolchain's
 * package.json, the wording lists and the files in docs/images/. Each
 * problem reading them is listed.
 */
function proof_readme_facts( $root ) {
	$problems = array();
	$read     = function ( $relative ) use ( $root, &$problems ) {
		if ( ! is_file( $root . '/' . $relative ) ) {
			$problems[] = $relative . ' is missing.';
			return '';
		}
		return (string) file_get_contents( $root . '/' . $relative );
	};

	$style  = $read( 'style.css' );
	$header = array();
	foreach ( array( 'version' => 'Version', 'wordpress' => 'Requires at least', 'php' => 'Requires PHP' ) as $key => $field ) {
		if ( 1 === preg_match( '/^[ \t]*' . preg_quote( $field, '/' ) . ':[ \t]*([0-9]+(?:\.[0-9]+){1,2})[ \t]*$/m', $style, $match ) ) {
			$header[ $key ] = $match[1];
		} else {
			$header[ $key ] = '';
			$problems[]     = 'style.css has no "' . $field . ': X.Y" line in its header.';
		}
	}

	// The changelog's versions, newest first, and the newest one with a line
	// saying it is live on JimLunsford.com.
	$changelog = $read( 'CHANGELOG.md' );
	$versions  = array();
	$live      = null;
	if ( preg_match_all( '/^## (?:Version )?([0-9]+\.[0-9]+\.[0-9]+)[ \t]*\R(.*?)(?=^## |\z)/ms', $changelog, $entries, PREG_SET_ORDER ) > 0 ) {
		foreach ( $entries as $entry ) {
			$versions[] = $entry[1];
			if ( null === $live && preg_match( '/^- .*\blive on JimLunsford\.com\b.*$/mi', $entry[2], $line ) ) {
				preg_match( '#\[PR \#([0-9]+)\]\(' . preg_quote( PROOF_README_REPOSITORY, '#' ) . '/pull/([0-9]+)\)#', $line[0], $pull );
				preg_match_all( '/\b(?:January|February|March|April|May|June|July|August|September|October|November|December) [0-9]{1,2}, [0-9]{4}\b/', $line[0], $dates );
				$live = array(
					'version' => $entry[1],
					'heading' => trim( strtok( substr( $entry[0], 3 ), "\n" ) ),
					'line'    => $line[0],
					'pull'    => isset( $pull[1] ) && $pull[1] === $pull[2] ? $pull[1] : '',
					'dates'   => $dates[0],
				);
			}
		}
	}
	if ( ! $versions ) {
		$problems[] = 'CHANGELOG.md has no "## X.Y.Z" entry.';
	} elseif ( '' !== $header['version'] && $versions[0] !== $header['version'] ) {
		$problems[] = 'The changelog\'s first entry is ' . $versions[0] . '; style.css\'s Version is ' . $header['version'] . '.';
	}
	if ( null === $live ) {
		$problems[] = 'No changelog entry has a line saying it is live on JimLunsford.com.';
	} elseif ( '' === $live['pull'] || ! $live['dates'] ) {
		$problems[] = 'The line saying ' . $live['version'] . ' is live on JimLunsford.com links no pull request or gives no date: "' . $live['line'] . '".';
	}

	// The verification records, by version.
	$records = array();
	foreach ( (array) glob( $root . '/tests/evidence/*.md' ) as $record ) {
		if ( 1 === preg_match( '/^([0-9]+\.[0-9]+\.[0-9]+)\.md$/', basename( $record ), $match ) ) {
			$records[] = $match[1];
		}
	}
	usort( $records, 'version_compare' );

	// The CI workflow's PHP versions for the offline checks, and its stacks.
	$workflow = $read( '.github/workflows/checks.yml' );
	$matrix   = function ( $key ) use ( $workflow ) {
		if ( 1 !== preg_match( '/^[ \t]*' . $key . ':[ \t]*\[([^\]]*)\]/m', $workflow, $match ) ) {
			return array();
		}
		return array_values( array_filter( array_map( function ( $value ) {
			return trim( $value, " \t'\"" );
		}, explode( ',', $match[1] ) ), 'strlen' ) );
	};
	$php_versions = $matrix( 'php' );
	$stacks       = $matrix( 'stack' );
	if ( ! $php_versions || ! $stacks ) {
		$problems[] = '.github/workflows/checks.yml has no "php: [...]" or "stack: [...]" matrix.';
	}

	// The test toolchain's Node.js and npm floors.
	$package = json_decode( $read( 'tests/seo-integration/package.json' ), true );
	$engines = array();
	foreach ( array( 'node', 'npm' ) as $engine ) {
		$range = is_array( $package ) && isset( $package['engines'][ $engine ] ) ? (string) $package['engines'][ $engine ] : '';
		if ( 1 === preg_match( '/^>=[ \t]*([0-9]+(?:\.[0-9]+){0,2})$/', trim( $range ), $match ) ) {
			$engines[ $engine ] = $match[1];
		} else {
			$problems[] = 'tests/seo-integration/package.json has no ">=X.Y" engines.' . $engine . '.';
		}
	}

	// The files in docs/images/, each of which the README shows.
	$images = array();
	foreach ( is_dir( $root . '/docs/images' ) ? (array) scandir( $root . '/docs/images' ) : array() as $entry ) {
		if ( '.' !== substr( $entry, 0, 1 ) && is_file( $root . '/docs/images/' . $entry ) ) {
			$images[] = 'docs/images/' . $entry;
		}
	}

	$wording = proof_readme_wording_lists( $root . '/tests/default-wording.php' );
	if ( count( $wording['retired'] ) < 5 || ! $wording['hashed'] ) {
		$problems[] = 'tests/default-wording.php has no $retired list of phrases or no $hashed list of Open to Work phrases.';
	}

	return array(
		'version'      => $header['version'],
		'wordpress'    => $header['wordpress'],
		'php'          => $header['php'],
		'versions'     => $versions,
		'live'         => $live,
		'records'      => $records,
		'php_versions' => $php_versions,
		'stacks'       => count( $stacks ),
		'engines'      => $engines,
		'retired'      => $wording['retired'],
		'hashed'       => $wording['hashed'],
		'images'       => $images,
		'problems'     => $problems,
	);
}

/**
 * How $text, as README.md at $root, breaks the README standard, by check.
 * Returns each of PROOF_README_CHECKS with its problems.
 */
function proof_readme_problems( $text, $root, $facts ) {
	$problems = array_fill_keys( PROOF_README_CHECKS, array() );
	$headings = proof_readme_headings( $text );

	// 1. Sections.
	$titles = array_values( array_filter( $headings, function ( $heading ) {
		return 1 === $heading['level'];
	} ) );
	if ( 1 !== preg_match( '/\A\s*# ' . preg_quote( PROOF_README_TITLE, '/' ) . '[ \t]*\R(.*?)(?=^## |\z)/ms', proof_readme_without_code( $text ), $opening ) || 1 !== count( $titles ) ) {
		$problems['Sections'][] = 'The README does not start with its one title, "# ' . PROOF_README_TITLE . '"; it has ' . count( $titles ) . ' title(s).';
	} elseif ( '' === trim( $opening[1] ) ) {
		$problems['Sections'][] = 'There is no opening paragraph between the title and the first section.';
	}
	$sections = array();
	foreach ( $headings as $heading ) {
		if ( 2 === $heading['level'] ) {
			$sections[] = $heading['text'];
		}
	}
	$positions = array();
	foreach ( PROOF_README_SECTIONS as $name ) {
		$found = array_keys( $sections, $name, true );
		if ( 1 === count( $found ) ) {
			$positions[ $name ] = $found[0];
		} else {
			$problems['Sections'][] = 'The section "## ' . $name . '" is in the README ' . ( $found ? count( $found ) . ' times' : 'nowhere' ) . '; it belongs there once.';
		}
	}
	asort( $positions );
	if ( count( $positions ) === count( PROOF_README_SECTIONS ) && array_keys( $positions ) !== PROOF_README_SECTIONS ) {
		$problems['Sections'][] = 'The sections are out of order: ' . implode( ', ', array_keys( $positions ) ) . '. The standard\'s order is ' . implode( ', ', PROOF_README_SECTIONS ) . '.';
	}

	// 2. Title case.
	foreach ( $headings as $heading ) {
		$plain = preg_replace( array( '/!?\[([^\]]*)\]\([^)]*\)/', '/`[^`]*`/', '/<[^>]+>/' ), array( '$1', 'Code', '' ), $heading['text'] );
		$words = preg_split( '/\s+/', trim( $plain ), -1, PREG_SPLIT_NO_EMPTY );
		$last  = count( $words ) - 1;
		foreach ( $words as $position => $word ) {
			foreach ( explode( '-', trim( $word, '"\'*_()[]' ) ) as $part => $piece ) {
				if ( 1 !== preg_match( '/^\p{Ll}/u', $piece ) || 1 === preg_match( '/[0-9]/', $piece ) ) {
					continue;
				}
				$inside = ( $position > 0 || $part > 0 ) && $position < $last;
				if ( ! $inside || ! in_array( rtrim( $piece, '.,:;!?' ), PROOF_README_MINOR, true ) ) {
					$problems['Title case'][] = 'Line ' . $heading['line'] . ': "' . $heading['text'] . '" is not in title case: "' . $piece . '" starts with a small letter.';
					break 2;
				}
			}
		}
	}

	// 3. Dashes, and 4. wording. The retired word "proof" is looked for in
	// the text a reader sees: not in code or in a link's address.
	$visible = preg_replace( array( '/\]\([^)]*\)/', '/<[^>]+>/' ), array( ']', ' ' ), proof_readme_without_spans( $text ) );
	foreach ( explode( "\n", $text ) as $index => $line ) {
		$where = 'Line ' . ( $index + 1 ) . ' ';
		if ( proof_readme_contains( $line, "\u{2014}" ) || proof_readme_contains( $line, "\u{2013}" ) ) {
			$problems['Dashes'][] = $where . 'has an em dash or an en dash.';
		}
		foreach ( proof_readme_phrase_hits( $line, $facts['retired'], $facts['hashed'] ) as $hit ) {
			$problems['Wording'][] = $where . 'holds retired wording: ' . $hit . '.';
		}
		foreach ( proof_readme_phrase_hits( $line, PROOF_README_JOB_HUNT, array() ) as $hit ) {
			$problems['Wording'][] = $where . 'holds job-hunt language: ' . $hit . '. The README is on GitHub.';
		}
	}
	foreach ( explode( "\n", $visible ) as $index => $line ) {
		if ( 1 === preg_match( '/\bproof\b/', $line ) ) {
			$problems['Wording'][] = 'Line ' . ( $index + 1 ) . ' says "proof", the retired word. The theme\'s name is Proof.';
		}
	}

	// 5. Versions.
	$status       = (string) proof_readme_section( $text, 'Status' );
	$built        = (string) proof_readme_section( $text, 'How It Was Built' );
	$documents    = (string) proof_readme_section( $text, 'Documents' );
	$leads        = function ( $line, $version ) {
		return 1 === preg_match( '/^' . preg_quote( $version, '/' ) . '(?![0-9]|\.[0-9])/', $line );
	};
	$status_lines = function ( $label ) use ( $status ) {
		preg_match_all( '/^- \*\*' . preg_quote( $label, '/' ) . ':\*\* (.*)$/m', $status, $matches );
		return $matches[1];
	};
	$current = $status_lines( 'Current version' );
	if ( 1 !== count( $current ) ) {
		$problems['Versions'][] = 'The "- **Current version:**" line is under "## Status" ' . count( $current ) . ' times; it belongs there once.';
	} elseif ( '' !== $facts['version'] && ! $leads( $current[0], $facts['version'] ) ) {
		$problems['Versions'][] = 'The "Current version" line names ' . strtok( $current[0], ', ' ) . '; style.css\'s Version is ' . $facts['version'] . '.';
	}
	$live_lines = $status_lines( 'Live on JimLunsford.com' );
	$live       = $facts['live'];
	if ( 1 !== count( $live_lines ) ) {
		$problems['Versions'][] = 'The "- **Live on JimLunsford.com:**" line is under "## Status" ' . count( $live_lines ) . ' times; it belongs there once.';
	} elseif ( null !== $live ) {
		$line = $live_lines[0];
		if ( ! $leads( $line, $live['version'] ) ) {
			$problems['Versions'][] = 'The "Live on JimLunsford.com" line starts with ' . strtok( $line, ', ' ) . '; the newest changelog entry live on JimLunsford.com is ' . $live['version'] . '.';
		}
		preg_match_all( '/\b(?:January|February|March|April|May|June|July|August|September|October|November|December) [0-9]{1,2}, [0-9]{4}\b/', $line, $dates );
		if ( ! $dates[0] || array_diff( $dates[0], $live['dates'] ) ) {
			$problems['Versions'][] = 'The "Live on JimLunsford.com" line gives ' . ( $dates[0] ? implode( ', ', $dates[0] ) : 'no date' ) . '; the changelog\'s line for ' . $live['version'] . ' gives ' . implode( ', ', $live['dates'] ) . '.';
		}
		preg_match_all( '#' . preg_quote( PROOF_README_REPOSITORY, '#' ) . '/pull/([0-9]+)\b#', $line, $pulls );
		if ( '' !== $live['pull'] && $pulls[1] !== array( $live['pull'] ) ) {
			$problems['Versions'][] = 'The "Live on JimLunsford.com" line links ' . ( $pulls[1] ? 'pull request #' . implode( ', #', $pulls[1] ) : 'no pull request' ) . '; the changelog\'s line for ' . $live['version'] . ' links #' . $live['pull'] . '.';
		}
		if ( ! proof_readme_contains( $line, '(CHANGELOG.md#' . proof_readme_slug( $live['heading'] ) . ')' ) ) {
			$problems['Versions'][] = 'The "Live on JimLunsford.com" line does not link ' . $live['version'] . '\'s changelog entry, CHANGELOG.md#' . proof_readme_slug( $live['heading'] ) . '.';
		}
	}
	foreach ( $facts['versions'] as $version ) {
		if ( version_compare( $version, PROOF_README_RECORDS_FROM, '>=' ) && ! in_array( $version, $facts['records'], true ) ) {
			$problems['Versions'][] = $version . ' is in the changelog with no verification record, tests/evidence/' . $version . '.md.';
		}
	}
	$older = array_values( array_filter( $facts['records'], function ( $version ) {
		return version_compare( $version, PROOF_README_RECORDS_FROM, '<' );
	} ) );
	if ( 1 !== preg_match( '#^- \[[^\]]*\]\(tests/evidence/\):.*$#m', $documents, $records_line ) ) {
		$problems['Versions'][] = '"## Documents" has no line linking the verification records, tests/evidence/.';
	} else {
		preg_match_all( '/(?<![0-9.])([0-9]+\.[0-9]+\.[0-9]+)(?![0-9]|\.[0-9])/', $records_line[0], $named );
		$named_older = array_values( array_filter( array_unique( $named[1] ), function ( $version ) {
			return version_compare( $version, PROOF_README_RECORDS_FROM, '<' );
		} ) );
		usort( $named_older, 'version_compare' );
		if ( ! in_array( PROOF_README_RECORDS_FROM, $named[1], true ) || $named_older !== $older ) {
			$problems['Versions'][] = 'The verification records line names ' . ( $named[1] ? implode( ', ', $named[1] ) : 'no version' ) . '; the records are of each version from ' . PROOF_README_RECORDS_FROM . ' on, and of ' . proof_readme_series( $older ) . '.';
		}
	}
	if ( $facts['php_versions'] && ! proof_readme_contains( $built, 'PHP ' . proof_readme_series( $facts['php_versions'] ) ) ) {
		$problems['Versions'][] = '"## How It Was Built" does not say "PHP ' . proof_readme_series( $facts['php_versions'] ) . '", the offline checks\' PHP versions in .github/workflows/checks.yml.';
	}
	$numbers = array( 1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four', 5 => 'five', 6 => 'six' );
	if ( $facts['stacks'] > 0 && ( ! isset( $numbers[ $facts['stacks'] ] ) || ! proof_readme_contains( $built, $numbers[ $facts['stacks'] ] . ' pinned WordPress' ) ) ) {
		$problems['Versions'][] = '"## How It Was Built" does not say "' . ( isset( $numbers[ $facts['stacks'] ] ) ? $numbers[ $facts['stacks'] ] : $facts['stacks'] ) . ' pinned WordPress", for the integration job\'s ' . $facts['stacks'] . ' stacks in .github/workflows/checks.yml.';
	}

	// 6. Requirements.
	$run_it = (string) proof_readme_section( $text, 'Run It' );
	$floors = array(
		'WordPress' => array( $facts['wordpress'], 'style.css\'s "Requires at least"' ),
		'PHP'       => array( $facts['php'], 'style.css\'s "Requires PHP"' ),
		'Node.js'   => array( isset( $facts['engines']['node'] ) ? $facts['engines']['node'] : '', 'the engines in tests/seo-integration/package.json' ),
		'npm'       => array( isset( $facts['engines']['npm'] ) ? $facts['engines']['npm'] : '', 'the engines in tests/seo-integration/package.json' ),
	);
	foreach ( $floors as $name => $floor ) {
		if ( '' !== $floor[0] && ! proof_readme_contains( $run_it, $name . ' ' . $floor[0] . ' or newer' ) ) {
			$problems['Requirements'][] = '"## Run It" does not say "' . $name . ' ' . $floor[0] . ' or newer", the floor in ' . $floor[1] . '.';
		}
	}

	// 7. Links, and 8. alt text.
	$anchors    = array( '' => proof_readme_anchors( $text ) );
	$anchors_of = function ( $relative ) use ( &$anchors, $root ) {
		if ( ! isset( $anchors[ $relative ] ) ) {
			$anchors[ $relative ] = proof_readme_anchors( (string) file_get_contents( $root . '/' . $relative ) );
		}
		return $anchors[ $relative ];
	};
	$check_anchor = function ( $relative, $anchor, $where ) use ( &$problems, $anchors_of ) {
		$anchor = rawurldecode( $anchor );
		if ( '' !== $anchor && ( '' === $relative || '.md' === strtolower( substr( $relative, -3 ) ) ) && ! isset( $anchors_of( $relative )[ $anchor ] ) ) {
			$problems['Links'][] = $where . 'the anchor #' . $anchor . ' names no heading of ' . ( '' === $relative ? 'the README' : $relative ) . '.';
		}
	};
	foreach ( proof_readme_links( $text ) as $link ) {
		$where  = 'Line ' . $link['line'] . ': ';
		$target = $link['target'];
		if ( $link['image'] && '' === trim( html_entity_decode( $link['alt'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) {
			$problems['Alt text'][] = $where . 'the image ' . ( '' === $target ? 'with no address' : $target ) . ' has no alt text.';
		}
		$parts   = explode( '#', $target, 2 );
		$address = $parts[0];
		$anchor  = isset( $parts[1] ) ? $parts[1] : '';
		if ( '' === $address && '' === $anchor ) {
			$problems['Links'][] = $where . 'a link or image has no address.';
		} elseif ( '' === $address ) {
			$check_anchor( '', $anchor, $where );
		} elseif ( 1 === preg_match( '/^[a-z][a-z0-9+.-]*:/i', $address ) ) {
			if ( 1 === preg_match( '#^' . preg_quote( PROOF_README_REPOSITORY, '#' ) . '/(?:blob|tree)/main/([^?]+)$#', $address, $match ) ) {
				$relative = rtrim( rawurldecode( $match[1] ), '/' );
				if ( proof_readme_contains( '/' . $relative . '/', '/../' ) || proof_readme_contains( '/' . $relative . '/', '/./' ) || ! file_exists( $root . '/' . $relative ) ) {
					$problems['Links'][] = $where . $address . ' names ' . $relative . ', which is not in the repository.';
				} else {
					$check_anchor( $relative, $anchor, $where );
				}
			}
		} else {
			$relative = rawurldecode( strtok( $address, '?' ) );
			$path     = rtrim( preg_replace( '#(?:^|(?<=/))\./#', '', $relative ), '/' );
			if ( proof_readme_starts_with( $relative, '/' ) || '' === $path || proof_readme_contains( '/' . $path . '/', '/../' ) || ! file_exists( $root . '/' . $path ) ) {
				$problems['Links'][] = $where . $target . ' names a ' . ( $link['image'] ? 'file' : 'file or folder' ) . ' that is not in the repository.';
				continue;
			}
			$check_anchor( $path, $anchor, $where );
		}
	}

	// 9. Images. A missing file is the Links check's to report.
	$shown = array();
	foreach ( proof_readme_links( $text ) as $link ) {
		if ( ! $link['image'] ) {
			continue;
		}
		$where   = 'Line ' . $link['line'] . ': the image ' . $link['target'];
		$address = explode( '#', $link['target'], 2 )[0];
		$path    = preg_replace( '#(?:^|(?<=/))\./#', '', rawurldecode( (string) strtok( $address, '?' ) ) );
		if ( 1 === preg_match( '/^[a-z][a-z0-9+.-]*:/i', $address ) ) {
			$problems['Images'][] = $where . ' is not a file in docs/images/.';
		} elseif ( '' !== $path && ! proof_readme_starts_with( $path, '/' ) && ! proof_readme_contains( '/' . $path . '/', '/../' ) && file_exists( $root . '/' . $path ) ) {
			if ( is_file( $root . '/' . $path ) && 'docs/images' === dirname( $path ) ) {
				$shown[] = $path;
			} else {
				$problems['Images'][] = $where . ' is not a file in docs/images/.';
			}
		}
	}
	foreach ( array_diff( $facts['images'], $shown ) as $unshown ) {
		$problems['Images'][] = $unshown . ' is in docs/images/ but not in the README. Show it or remove it.';
	}
	foreach ( proof_readme_rows( $text ) as $row ) {
		$images = array_values( array_filter( proof_readme_links( $row['text'] ), function ( $link ) {
			return $link['image'];
		} ) );
		if ( count( $images ) < 2 ) {
			continue;
		}
		$widths = array();
		foreach ( $images as $image ) {
			if ( null === $image['width'] || '' === trim( $image['width'] ) ) {
				$problems['Images'][] = 'Line ' . $row['line'] . ': the image ' . $image['target'] . ' shares a row with other images and has no width.';
			} else {
				$widths[] = trim( $image['width'] );
			}
		}
		if ( count( array_unique( $widths ) ) > 1 ) {
			$problems['Images'][] = 'Line ' . $row['line'] . ': the images in one row have different widths: ' . implode( ', ', $widths ) . '.';
		}
	}

	// 10. Maintainer.
	$maintainer = (string) proof_readme_section( $text, 'About the Maintainer' );
	preg_match_all( '/^- \*\*(?:\[([^\]]+)\]\([^)]*\)|([^*\[]+?)):\*\*/m', $maintainer, $entries, PREG_SET_ORDER );
	$listed = array();
	foreach ( $entries as $entry ) {
		$listed[] = '' !== $entry[1] ? $entry[1] : $entry[2];
	}
	if ( $listed !== PROOF_README_PROJECTS ) {
		$problems['Maintainer'][] = 'The featured projects are ' . ( $listed ? implode( ', ', $listed ) : 'not listed' ) . '; they are ' . implode( ', ', PROOF_README_PROJECTS ) . ', in that order.';
	}
	if ( 1 !== preg_match( '/^- \*\*' . preg_quote( PROOF_README_TITLE, '/' ) . ':\*\* this project\.$/m', $maintainer ) ) {
		$problems['Maintainer'][] = 'Proof\'s entry is not "- **' . PROOF_README_TITLE . ':** this project."';
	}
	if ( 1 !== preg_match( '/^Work with Jim: .*\(' . preg_quote( PROOF_README_WORK_WITH_JIM, '/' ) . '\).*\(' . preg_quote( PROOF_README_CONTACT, '/' ) . '\).*$/m', $maintainer ) ) {
		$problems['Maintainer'][] = 'The closing line does not start "Work with Jim:" and link ' . PROOF_README_WORK_WITH_JIM . ' and ' . PROOF_README_CONTACT . '.';
	}

	return $problems;
}

$root   = dirname( __DIR__ );
$file   = isset( $argv[1] ) ? $argv[1] : '';
$name   = '' !== $file ? $file : 'README.md';
$readme = is_file( '' !== $file ? $file : $root . '/README.md' ) ? (string) file_get_contents( '' !== $file ? $file : $root . '/README.md' ) : null;
if ( null === $readme ) {
	fwrite( STDERR, 'Cannot read ' . $name . ".\n" );
	exit( 2 );
}

$checks = 0;
$failed = array();
function check( $condition, $message, $details = array() ) {
	global $checks, $failed;
	$checks++;
	if ( ! $condition ) {
		$failed[] = $message . ( $details ? "\n      " . implode( "\n      ", $details ) : '' );
	}
}

$facts = proof_readme_facts( $root );
check( ! $facts['problems'], 'style.css, CHANGELOG.md, tests/evidence/, .github/workflows/checks.yml, tests/seo-integration/package.json and tests/default-wording.php give the facts the README is checked against', $facts['problems'] );

$found = proof_readme_problems( $readme, $root, $facts );
foreach ( $found as $name_of_check => $problems ) {
	check( ! $problems, $name . ': ' . $name_of_check, $problems );
}

// Each check finds a change that breaks it. Each change is made to the
// README's own text, so a change that finds nothing to change fails too.
$caught = 0;
if ( '' === $file && ! array_merge( ...array_values( $found ) ) ) {
	// $from is a pattern when it starts with / or #, else plain text.
	$change  = function ( $from, $to ) use ( $readme ) {
		$count   = 0;
		$changed = in_array( substr( $from, 0, 1 ), array( '/', '#' ), true ) ? preg_replace( $from, $to, $readme, -1, $count ) : str_replace( $from, $to, $readme, $count );
		return $count > 0 ? $changed : null;
	};
	$append  = function ( $line ) use ( $readme ) {
		return rtrim( $readme ) . "\n\n" . $line . "\n";
	};
	$version = preg_quote( $facts['version'], '/' );
	$live    = null !== $facts['live'] ? $facts['live'] : array( 'version' => '', 'pull' => '', 'heading' => '' );
	$older   = '0.0.1';
	foreach ( $facts['versions'] as $candidate ) {
		if ( version_compare( $candidate, $live['version'], '<' ) ) {
			$older = $candidate;
			break;
		}
	}
	$records_older = array_values( array_filter( $facts['records'], function ( $record ) {
		return version_compare( $record, PROOF_README_RECORDS_FROM, '<' );
	} ) );
	$controls = array(
		array( 'Sections', 'a second title', $append( '# Another Title' ), 'does not start with its one title' ),
		array( 'Sections', 'no opening paragraph', $change( '/\A(# Proof\R)(?:.*?\R)+?(?=## )/', "\$1\n" ), 'There is no opening paragraph' ),
		array( 'Sections', 'a section left out', $change( "\n## Documents\n", "\n" ), 'The section "## Documents" is in the README nowhere' ),
		array( 'Sections', 'a section twice', $append( '## Status' ), 'The section "## Status" is in the README 2 times' ),
		array( 'Sections', 'two sections swapped', proof_readme_contains( $readme, "\n## Run It\n" ) && proof_readme_contains( $readme, "\n## Status\n" ) ? strtr( $readme, array( "\n## Run It\n" => "\n## Status\n", "\n## Status\n" => "\n## Run It\n" ) ) : null, 'The sections are out of order' ),
		array( 'Title case', 'a heading in sentence case', $append( '### What it does well' ), '"it" starts with a small letter' ),
		array( 'Title case', 'a small word that starts a heading', $append( '### the Theme' ), '"the" starts with a small letter' ),
		array( 'Title case', 'a small word that ends a heading', $append( '### Where It Comes from' ), '"from" starts with a small letter' ),
		array( 'Title case', 'a hyphenated word in sentence case', $append( '### Self-hosted Sites' ), '"hosted" starts with a small letter' ),
		array( 'Dashes', 'an em dash', $append( "An em dash \u{2014} here." ), 'has an em dash or an en dash' ),
		array( 'Dashes', 'an en dash', $append( "Pages 1\u{2013}2." ), 'has an em dash or an en dash' ),
		array( 'Wording', 'retired wording', $append( 'It is WordPress software.' ), 'holds retired wording: "WordPress software"' ),
		array( 'Wording', 'retired wording in other case and markup', $append( 'A **Publishing&nbsp;System**, built here.' ), 'holds retired wording: "publishing system"' ),
		array( 'Wording', 'the retired word "proof"', $append( 'Here is the proof.' ), 'says "proof", the retired word' ),
		array( 'Wording', 'job-hunt language', $append( 'Jim is open to work.' ), 'holds job-hunt language: "open to work"' ),
		array( 'Wording', 'job-hunt language across a line\'s markup', $append( 'He is **looking** for _work_ now.' ), 'holds job-hunt language: "looking for work"' ),
		array( 'Versions', 'another current version', $change( '/^(- \*\*Current version:\*\* )' . $version . '\b/m', '${1}0.0.1' ), 'The "Current version" line names 0.0.1' ),
		array( 'Versions', 'no current version line', $change( '/^- \*\*Current version:\*\* .*\R/m', '' ), 'The "- **Current version:**" line is under "## Status" 0 times' ),
		array( 'Versions', 'an older live version', $change( '/^(- \*\*Live on JimLunsford\.com:\*\* )' . preg_quote( $live['version'], '/' ) . '\b/m', '${1}' . $older ), 'the newest changelog entry live on JimLunsford.com is ' . $live['version'] ),
		array( 'Versions', 'another live date', $change( '/^(- \*\*Live on JimLunsford\.com:\*\* .*?)\b[A-Z][a-z]+ [0-9]{1,2}, [0-9]{4}\b/m', '${1}January 1, 2020' ), 'The "Live on JimLunsford.com" line gives January 1, 2020' ),
		array( 'Versions', 'another pull request', $change( '#^(- \*\*Live on JimLunsford\.com:\*\* .*/pull/)' . preg_quote( $live['pull'], '#' ) . '\b#m', '${1}1' ), 'links pull request #1' ),
		array( 'Versions', 'another changelog entry', $change( '/^(- \*\*Live on JimLunsford\.com:\*\* .*\(CHANGELOG\.md#)' . preg_quote( proof_readme_slug( $live['heading'] ), '/' ) . '\)/m', '${1}' . proof_readme_slug( $older ) . ')' ), 'does not link ' . $live['version'] . '\'s changelog entry' ),
		array( 'Versions', 'no live line', $change( '/^- \*\*Live on JimLunsford\.com:\*\* .*\R/m', '' ), 'The "- **Live on JimLunsford.com:**" line is under "## Status" 0 times' ),
		array( 'Versions', 'an older verification record left out', $records_older ? $change( '/^(- \[[^\]]*\]\(tests\/evidence\/\):.*?)\b' . preg_quote( $records_older[0], '/' ) . '\b/m', '${1}0.0.1' ) : null, 'The verification records line names' ),
		array( 'Versions', 'other PHP versions for CI', $change( 'PHP ' . proof_readme_series( $facts['php_versions'] ), 'PHP 5.6' ), 'the offline checks\' PHP versions' ),
		array( 'Versions', 'another number of stacks', $change( '/\b[a-z]+ pinned WordPress\b/', 'nine pinned WordPress' ), 'pinned WordPress", for the integration job\'s' ),
		array( 'Requirements', 'another WordPress floor', $change( '/\bWordPress [0-9.]+ or newer/', 'WordPress 1.0 or newer' ), 'does not say "WordPress ' . $facts['wordpress'] . ' or newer"' ),
		array( 'Requirements', 'another PHP floor', $change( '/\bPHP [0-9.]+ or newer/', 'PHP 5.6 or newer' ), 'does not say "PHP ' . $facts['php'] . ' or newer"' ),
		array( 'Requirements', 'another Node.js floor', $change( '/\bNode\.js [0-9.]+ or newer/', 'Node.js 1.0 or newer' ), 'does not say "Node.js' ),
		array( 'Requirements', 'another npm floor', $change( '/\bnpm [0-9.]+ or newer/', 'npm 1.0 or newer' ), 'does not say "npm' ),
		array( 'Links', 'a link to a missing file', $append( '[Nowhere](docs/NOWHERE.md)' ), 'docs/NOWHERE.md names a file or folder that is not in the repository' ),
		array( 'Links', 'a link from the site root', $append( '[Changelog](/CHANGELOG.md)' ), '/CHANGELOG.md names a file or folder that is not in the repository' ),
		array( 'Links', 'a link to a missing heading', $append( '[Nowhere](docs/THEME-MAINTENANCE.md#no-such-heading)' ), 'the anchor #no-such-heading names no heading of docs/THEME-MAINTENANCE.md' ),
		array( 'Links', 'a link to a missing heading of the README', $append( '[Nowhere](#no-such-heading)' ), 'the anchor #no-such-heading names no heading of the README' ),
		array( 'Links', 'a link to a missing changelog entry', $append( '[Nowhere](CHANGELOG.md#999)' ), 'the anchor #999 names no heading of CHANGELOG.md' ),
		array( 'Links', 'a GitHub address of a missing path', $append( '[Nowhere](' . PROOF_README_REPOSITORY . '/blob/main/docs/NOWHERE.md)' ), 'names docs/NOWHERE.md, which is not in the repository' ),
		array( 'Links', 'a missing image', $append( '![A screenshot](docs/images/nowhere.png)' ), 'docs/images/nowhere.png names a file that is not in the repository' ),
		array( 'Alt text', 'an image without alt text', $append( '![](docs/images/article-phone.png)' ), 'has no alt text' ),
		array( 'Alt text', 'an image without alt text inside a link', $append( '[![ ](docs/images/article-phone.png)](docs/THEME-MAINTENANCE.md)' ), 'has no alt text' ),
		array( 'Alt text', 'an HTML image without alt text', $append( '<img src="docs/images/article-phone.png" width="240">' ), 'has no alt text' ),
		array( 'Alt text', 'an HTML image with empty alt text', $append( '<img src="docs/images/article-phone.png" alt="">' ), 'has no alt text' ),
		array( 'Images', 'an image outside docs/images', $append( '![The theme preview](screenshot.png)' ), 'the image screenshot.png is not a file in docs/images/' ),
		array( 'Images', 'an image from another site', $append( '![A screenshot](https://jimlunsford.com/wp-content/themes/proof/screenshot.png)' ), 'the image https://jimlunsford.com/wp-content/themes/proof/screenshot.png is not a file in docs/images/' ),
		array( 'Images', 'an image that names a folder', $append( '![A screenshot](docs/images/)' ), 'the image docs/images/ is not a file in docs/images/' ),
		array( 'Images', 'images on one line at different widths', $append( '<img src="docs/images/home-phone.png" alt="A phone" width="240"> <img src="docs/images/article-phone.png" alt="A phone" width="200">' ), 'the images in one row have different widths: 240, 200' ),
		array( 'Images', 'an HTML table row at different widths', $append( "<table>\n<tr>\n<td><img src=\"docs/images/home-phone.png\" alt=\"A phone\" width=\"240\"></td>\n<td><img src=\"docs/images/article-phone.png\" alt=\"A phone\" width=\"200\"></td>\n</tr>\n</table>" ), 'the images in one row have different widths: 240, 200' ),
		array( 'Images', 'an image in a row without a width', $append( '| ![A phone](docs/images/home-phone.png) | <img src="docs/images/article-phone.png" alt="A phone" width="240"> |' ), 'the image docs/images/home-phone.png shares a row with other images and has no width' ),
		array( 'Maintainer', 'two projects out of order', 1 === preg_match( '/^(- \*\*\[Free Country\].*)\R(- \*\*\[Bonumark Stream\].*)$/m', $readme ) ? preg_replace( '/^(- \*\*\[Free Country\].*)\R(- \*\*\[Bonumark Stream\].*)$/m', "\$2\n\$1", $readme ) : null, 'they are Free Country, Bonumark Stream' ),
		array( 'Maintainer', 'a project left out', $change( '/^- \*\*\[Only Empowerment\].*\R/m', '' ), 'they are Free Country, Bonumark Stream' ),
		array( 'Maintainer', 'Proof\'s entry with a description', $change( '- **Proof:** this project.', '- **Proof:** this project, a theme.' ), 'Proof\'s entry is not' ),
		array( 'Maintainer', 'no Work With Jim link', $change( '(' . PROOF_README_WORK_WITH_JIM . ')', '(https://jimlunsford.com/)' ), 'The closing line does not start "Work with Jim:"' ),
	);

	// Allowed: small words inside a heading, and code and versions in one.
	$allowed = $append( "### Notes on the Theme\n\n### Upgrading to 2.9.0 With `tests/readme.php`" );
	check( ! array_merge( ...array_values( proof_readme_problems( $allowed, $root, $facts ) ) ), 'The README check allows small words inside a heading, and a version or code in one' );

	// Whether the problems $check_name finds in $changed, read with $changed_facts,
	// include one that says $expected.
	$catches = function ( $label, $check_name, $changed, $changed_facts, $expected ) use ( $root, &$caught ) {
		if ( null === $changed ) {
			check( false, 'The README check finds ' . $label . ' (' . $check_name . ')', array( 'The text this change makes is not in the README.' ) );
			return;
		}
		$problems = proof_readme_problems( $changed, $root, $changed_facts )[ $check_name ];
		$hits     = array_filter( $problems, function ( $problem ) use ( $expected ) {
			return proof_readme_contains( $problem, $expected );
		} );
		check( (bool) $hits, 'The README check finds ' . $label . ' (' . $check_name . ')', $problems ? $problems : array( 'It found nothing.' ) );
		$caught += $hits ? 1 : 0;
	};
	foreach ( $controls as $control ) {
		list( $check_name, $label, $changed, $expected ) = $control;
		$catches( $label, $check_name, $changed, $facts, $expected );
	}

	// Changes to the facts the README is checked against, not to its text.
	$changed_facts             = $facts;
	$changed_facts['versions'] = array_merge( array( '9.9.9' ), $facts['versions'] );
	$catches( 'a changelog version without a verification record', 'Versions', $readme, $changed_facts, '9.9.9 is in the changelog with no verification record' );
	$changed_facts            = $facts;
	$changed_facts['records'] = array_merge( array( '1.0.0' ), $facts['records'] );
	$catches( 'an older verification record the README does not name', 'Versions', $readme, $changed_facts, 'and of 1.0.0, ' );
	$changed_facts            = $facts;
	$changed_facts['version'] = '9.9.9';
	$catches( 'a new version in style.css', 'Versions', $readme, $changed_facts, 'style.css\'s Version is 9.9.9' );
	$changed_facts         = $facts;
	$changed_facts['live'] = array_merge( $facts['live'], array( 'version' => '9.9.9', 'heading' => '9.9.9', 'pull' => '99' ) );
	$catches( 'a newer version live on JimLunsford.com', 'Versions', $readme, $changed_facts, 'the newest changelog entry live on JimLunsford.com is 9.9.9' );
	$changed_facts                 = $facts;
	$changed_facts['php_versions'] = array( '8.3', '8.4', '8.5' );
	$catches( 'new PHP versions for CI', 'Versions', $readme, $changed_facts, 'does not say "PHP 8.3, 8.4, and 8.5"' );
	$changed_facts            = $facts;
	$changed_facts['engines'] = array( 'node' => '26.1', 'npm' => $facts['engines']['npm'] );
	$catches( 'a new Node.js floor', 'Requirements', $readme, $changed_facts, 'does not say "Node.js 26.1 or newer"' );
	$changed_facts           = $facts;
	$changed_facts['images'] = array_merge( $facts['images'], array( 'docs/images/leftover.png' ) );
	$catches( 'an image in docs/images that the README does not show', 'Images', $readme, $changed_facts, 'docs/images/leftover.png is in docs/images/ but not in the README' );
	$changed_facts           = $facts;
	$changed_facts['hashed'] = array( 'A hashed phrase' => array( 2, hash( 'sha256', 'run it' ) ) );
	$catches( 'a phrase kept only as its hash, as tests/default-wording.php keeps the Open to Work phrases', 'Wording', $readme, $changed_facts, 'holds retired wording: A hashed phrase' );
}

if ( $failed ) {
	foreach ( $failed as $message ) { echo 'FAIL: ' . $message . "\n"; }
	echo 'FAILED: ' . count( $failed ) . ' of ' . $checks . " README checks.\n";
	exit( 1 );
}
echo 'PASS: ' . $checks . ' README checks: ' . $name . ' against style.css ' . $facts['version'] . ', live ' . $facts['live']['version'] . ' (PR #' . $facts['live']['pull'] . ')'
	. ( '' === $file ? ', and ' . $caught . ' changes, each caught by its check' : '' ) . ".\n";
