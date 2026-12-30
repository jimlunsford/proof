<?php
// Loaded only by the fresh local Playground browser runner.
if ('cli' !== PHP_SAPI || !defined('ABSPATH')) { exit(1); }
if ('local' !== wp_get_environment_type() || !defined('PROOF_DISPOSABLE_TEST_SITE') || true !== PROOF_DISPOSABLE_TEST_SITE) { throw new RuntimeException('Disposable local test site required'); }
wp_mkdir_p(WPMU_PLUGIN_DIR);
file_put_contents(WPMU_PLUGIN_DIR.'/proof-disposable-header.php', '<?php add_action("send_headers", function(){ header("X-Proof-Disposable-Test-Site: 1"); });');
if (!in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['127.0.0.1', 'localhost'], true)) { throw new RuntimeException('Loopback fixture required'); }
if (get_posts(['post_type'=>'any', 'post_status'=>array_keys(get_post_stati()), 'numberposts'=>1])) { throw new RuntimeException('Empty disposable database required'); }
$stack = defined('PROOF_TEST_STACK') ? PROOF_TEST_STACK : 'current';
$wordpressVersions = ['current' => '7.1.4', 'legacy' => '7.1.3'];
if (!isset($wordpressVersions[$stack]) || 'proof' !== get_stylesheet() || $wordpressVersions[$stack] !== $GLOBALS['wp_version']) { throw new RuntimeException('Pinned WordPress and active Proof required'); }
// switch_theme() changes the active theme but does not load its functions in
// this same bootstrap request. Subsequent HTTP requests load them normally.
require_once get_template_directory().'/functions.php';
// Match the established site-title configuration; all article content stays synthetic.
update_option('blogname','Jim Lunsford');
$GLOBALS['wp_rewrite']->set_permalink_structure('/%postname%/');
update_option('blog_public',1);
// Synthetic form markup and plugin-like CSS (a later per-form rule included)
// stand in for Fluent Forms and Noptin, which this fixture does not install.
file_put_contents(WPMU_PLUGIN_DIR.'/proof-disposable-forms.php', <<<'PHP'
<?php
add_shortcode('proof_fixture_forms', function () {
	return '<div class="fluentform ff-default fluentform_wrapper_1"><form class="frm-fluent-form fluent_form_1" action="#" method="post">'
		.'<div class="ff-el-group"><label for="ff-name">Name</label><input type="text" id="ff-name" class="ff-el-form-control" name="names"></div>'
		.'<div class="ff-el-group"><label for="ff-email">Email</label><input type="email" id="ff-email" class="ff-el-form-control" name="email"></div>'
		.'<div class="ff_submit_btn_wrapper"><button type="submit" class="ff-btn ff-btn-submit">Send</button></div></form></div>'
		.'<form class="noptin-optin-form" action="#" method="post"><label for="noptin-email">Newsletter email</label>'
		.'<input type="email" id="noptin-email" class="noptin-form-field__email" name="noptin_email"><button type="submit" class="noptin-form-submit">Subscribe</button></form>';
});
add_action('wp_head', function () {
	echo '<style id="proof-fixture-plugin-css">.ff-default .ff-el-form-control{border:1px solid var(--fluentform-border-color,#dadbdd)}'
		.'form.fluent_form_1 .ff-btn-submit:not(.ff_btn_no_style){background-color:#1a7efb;color:#ffffff}'
		.'.noptin-optin-form .noptin-form-field__email{border:1px solid #c3c4c7}</style>';
}, 100);
PHP
);
// 2.1.0: a cookie chooses the fixture's flat primary menu instead of the nested
// default, or hides the homepage masthead through the real theme-mod filter.
// WordPress saves the menu locations once, on the first request after the theme
// switch; that save must keep the default whatever cookie the request carries.
file_put_contents(WPMU_PLUGIN_DIR.'/proof-disposable-menus.php', <<<'PHP'
<?php
add_filter('theme_mod_nav_menu_locations', function ($locations) {
	if (doing_action('after_switch_theme')) {
		return $locations;
	}
	$menu = isset($_COOKIE['proof_fixture_menu']) ? wp_get_nav_menu_object('acceptance-'.sanitize_key($_COOKIE['proof_fixture_menu'])) : false;
	if ($menu) {
		$locations = (array) $locations;
		$locations['primary'] = $menu->term_id;
	}
	return $locations;
});
add_filter('theme_mod_proof_identity_hide_front_nav', function ($hidden) {
	return isset($_COOKIE['proof_fixture_hide_front_nav']) ? true : $hidden;
});
// 2.2.0: proof_fixture_no_projects reads every project card as hidden (since
// 2.5.0 the fifth too), and proof_fixture_no_posts empties the homepage's
// secondary queries for posts, so each Build / Write column can be checked
// alone and the section without either.
foreach (['bonumark_stream', 'carceris', 'bonumark', 'capsarium', 'fifth'] as $key) {
	add_filter('theme_mod_proof_project_'.$key.'_enabled', function ($enabled) {
		return isset($_COOKIE['proof_fixture_no_projects']) ? false : $enabled;
	});
}
// 2.5.0: proof_fixture_fifth_first fills in the fifth project card, with a
// status line, both URLs and a notes tag with published posts, and saves it
// at position 1, so it leads Projects and What I'm Building. Without it, the
// fifth slot is empty and no card has a position, as on the live site.
foreach (['enabled'=>true, 'title'=>'Fixture Fifth Project', 'description'=>'A synthetic fifth project, filled in and moved to position 1, so it leads Projects and the homepage.', 'link_label'=>'', 'url'=>'https://fifth.example/', 'source_url'=>'https://github.com/proof-fixture/fifth-project', 'notes_tag'=>'fixture-fifth-notes', 'status'=>'v0.1.0 · December 2026', 'position'=>1] as $field => $value) {
	add_filter('theme_mod_proof_project_fifth_'.$field, function ($saved) use ($value) {
		return isset($_COOKIE['proof_fixture_fifth_first']) ? $value : $saved;
	});
}
add_filter('posts_pre_query', function ($posts, $query) {
	return isset($_COOKIE['proof_fixture_no_posts']) && is_front_page() && !$query->is_main_query() && 'post' === $query->get('post_type') ? [] : $posts;
}, 10, 2);
PHP
);
// 2.2.0: the homepage hero buttons as saved on the live site, and four synthetic
// project cards under the persistent keys, whose saved projects differ from the
// key names as they do on the live site: a card URL and a source URL, a GitHub
// card URL alone, no URLs, and a saved link label with a source URL.
set_theme_mod('proof_identity_primary_button_label','See What I Build');
set_theme_mod('proof_identity_primary_button_url',home_url('/projects/'));
set_theme_mod('proof_identity_secondary_button_label','Read What I Write');
set_theme_mod('proof_identity_secondary_button_url',home_url('/the-work/'));
// 2.7.0: the theme ships no copy for the Website Repair and Upkeep section and
// prints it only with a saved heading. Neutral copy is saved, so the homepage
// shows the section and its 2.1.0 layout is still checked, and so Projects is
// checked to print none of it (2.9.3).
set_theme_mod('proof_open_to_work_heading','Website Repair and Upkeep');
set_theme_mod('proof_open_to_work_first_paragraph','First fixture paragraph, saved for the browser checks.');
set_theme_mod('proof_open_to_work_second_paragraph','Second fixture paragraph.');
$project_cards=[
 'bonumark_stream'=>['Fixture Web Application','A synthetic web application card whose description runs past the homepage limit, so the homepage must trim it to about twenty-five words while the Projects page keeps every word of it intact.','','https://webapp.example/','https://github.com/proof-fixture/web-application'],
 'carceris'=>['Fixture Browser Game','A synthetic browser game whose only URL is its GitHub repository.','','https://github.com/proof-fixture/browser-game',''],
 'bonumark'=>['Fixture Recovery Notes','A synthetic project without any URLs, so it shows no link row.','','',''],
 'capsarium'=>['Fixture WordPress Plugin','A synthetic WordPress plugin with a saved link label and a source URL.','Plugin page','https://plugin.example/','https://github.com/proof-fixture/wordpress-plugin'],
];
foreach ($project_cards as $key=>[$title,$description,$label,$url,$source]) {
 foreach (['enabled'=>true,'title'=>$title,'description'=>$description,'link_label'=>$label,'url'=>$url,'source_url'=>$source] as $field=>$value) {
  set_theme_mod('proof_project_'.$key.'_'.$field,$value);
 }
}
// Contact form styles must follow the Contact address, not page ID 9 (Contact's
// ID on the live site). Give ID 9 to a different page that carries the same forms.
$forms = ['post_type'=>'page','post_status'=>'publish','post_content'=>'[proof_fixture_forms]'];
$decoy = wp_insert_post($forms + ['import_id'=>9,'post_title'=>'Form ID fixture','post_name'=>'form-id-fixture']);
if (9 !== (int) $decoy) { throw new RuntimeException('Page ID 9 must be free for the form ID fixture'); }
wp_insert_post($forms + ['post_title'=>'Contact','post_name'=>'contact-jim-lunsford']);
wp_insert_post($forms + ['post_title'=>'Newsletter fixture','post_name'=>'newsletter-fixture']);
$projects = wp_insert_term('Projects','category',['slug'=>'projects']);
$law = wp_insert_term('Law Enforcement & Corrections','category',['slug'=>'law-enforcement-corrections']);
$pages=[];
foreach (['Projects'=>'projects','Books'=>'books','The PERIOD Code'=>'period-code','How to Rebuild Yourself'=>'how-to-rebuild-yourself','The Discipline Loop'=>'discipline-loop','The Disciplined Operator'=>'disciplined-operator','About'=>'about','Work With Jim'=>'work-with-jim'] as $title=>$slug) {
 $pages[$slug]=wp_insert_post(['post_type'=>'page','post_title'=>$title,'post_name'=>$slug,'post_status'=>'publish','post_content'=>'<p>Disposable acceptance fixture.</p>']);
}
update_post_meta($pages['projects'],'_wp_page_template','page-projects.php');
// The Work at its public address, using the default template as the live page does.
$pages['the-work']=wp_insert_post(['post_type'=>'page','post_title'=>'The Work','post_name'=>'the-work','post_status'=>'publish','post_content'=>'']);
for($i=0;$i<14;$i++) {
 wp_insert_post(['post_title'=>'Project fixture '.($i+1),'post_name'=>'project-fixture-'.($i+1),'post_status'=>'publish','post_category'=>[$projects['term_id']],'post_date'=>gmdate('Y-m-d H:i:s',time()-($i+1)*DAY_IN_SECONDS),'post_content'=>'<!-- wp:paragraph --><p>Useful project narrative for the disposable responsive acceptance site. This writing demonstrates the original public summary presentation.</p><!-- /wp:paragraph -->']);
}
// Since 2.2.0 an hour old, so the homepage's three newest posts have distinct times.
wp_insert_post(['post_title'=>'Why I Loved the Work','post_name'=>'why-i-loved-the-work','post_status'=>'publish','post_category'=>[$law['term_id']],'post_date'=>gmdate('Y-m-d H:i:s',time()-HOUR_IN_SECONDS),'post_content'=>'<p>A synthetic law story used only in disposable acceptance.</p>']);
wp_update_term($law['term_id'],'category',['description'=>'Synthetic stories from years in law enforcement and corrections.']);
// Writing categories for The Work's Browse All Writing index, plus one empty
// category. Their posts are older than the homepage's five newest, so Latest
// Writing shows the same posts as before 2.1.0.
$writing=['Articles'=>[6,'Long-form writing that fully teaches a concept, framework, or hard-earned lesson.'],'Notes'=>[4,'Working thoughts, reflections, and observations shared for those who value clarity, awareness, and continual refinement.'],'Recovery Standards'=>[3,'Direct writing on stability, standards, self-governance, and the conditions that protect long-term recovery.'],'Discipline Dispatch'=>[3,'Direct execution-focused writing on discipline, ownership, identity, and standards.'],'Recovery Beyond AA'=>[2,'Long-form essays challenging dependency-based recovery models and arguing for ownership, discipline, and autonomy.'],'Empty fixture category'=>[0,'No published posts.']];
$day=30;
foreach ($writing as $name=>[$count,$description]) {
 $term=wp_insert_term($name,'category',['slug'=>sanitize_title($name),'description'=>$description]);
 for ($i=1;$i<=$count;$i++) {
  wp_insert_post(['post_title'=>$name.' fixture '.$i,'post_name'=>sanitize_title($name.' fixture '.$i),'post_status'=>'publish','post_category'=>[$term['term_id']],'post_date'=>gmdate('Y-m-d H:i:s',time()-($day++)*DAY_IN_SECONDS),'post_content'=>'<p>Synthetic writing used only in disposable acceptance.</p>']);
 }
}
// 2.4.0: a status line on cards one and four. Card one's Build Notes tag has
// three published Projects posts; card two's has only a draft and a scheduled
// post, so it gets no link; card three's names no tag. An ordinary tag has two
// posts. The résumé page uses page-resume.php by its slug. Tagging existing
// posts and adding unpublished ones leaves every other listing unchanged.
set_theme_mod('proof_project_bonumark_stream_status','v0.8.2 · November 2026');
set_theme_mod('proof_project_capsarium_status','Plugin directory · 1.2.0');
set_theme_mod('proof_project_bonumark_stream_notes_tag','fixture-build-notes');
set_theme_mod('proof_project_carceris_notes_tag','fixture-draft-notes');
set_theme_mod('proof_project_bonumark_notes_tag','fixture-missing-notes');
$fixture_tags=[];
foreach (['fixture-build-notes'=>'Fixture build notes','fixture-draft-notes'=>'Fixture draft notes','fixture-ordinary-tag'=>'Fixture ordinary tag'] as $slug=>$name) {
 $term=wp_insert_term($name,'post_tag',['slug'=>$slug]);
 if (is_wp_error($term)) { throw new RuntimeException($term->get_error_message()); }
 $fixture_tags[$slug]=(int) $term['term_id'];
}
foreach (['project-fixture-2'=>'fixture-build-notes','project-fixture-5'=>'fixture-build-notes','project-fixture-9'=>'fixture-build-notes','articles-fixture-1'=>'fixture-ordinary-tag','notes-fixture-2'=>'fixture-ordinary-tag'] as $path=>$slug) {
 $tagged=get_page_by_path($path,OBJECT,'post');
 if (!$tagged || is_wp_error(wp_set_post_terms($tagged->ID,[$fixture_tags[$slug]],'post_tag'))) { throw new RuntimeException('Could not tag '.$path); }
}
foreach (['draft'=>-DAY_IN_SECONDS,'future'=>DAY_IN_SECONDS] as $status=>$offset) {
 $unpublished=wp_insert_post(['post_title'=>'Unpublished build notes '.$status,'post_name'=>'unpublished-build-notes-'.$status,'post_status'=>$status,'post_date'=>gmdate('Y-m-d H:i:s',time()+$offset),'post_content'=>'<p>Synthetic, never published.</p>'],true);
 if (is_wp_error($unpublished) || $status!==get_post_status($unpublished) || is_wp_error(wp_set_post_terms($unpublished,[$fixture_tags['fixture-draft-notes']],'post_tag'))) { throw new RuntimeException('Could not add the '.$status.' notes post'); }
}
$pages['resume']=wp_insert_post(['post_type'=>'page','post_title'=>'Résumé','post_name'=>'resume','post_status'=>'publish','post_content'=>'']);
// 2.5.0: the fifth card's notes tag, on two published Projects posts. Only the
// proof_fixture_fifth_first cookie puts it on a card; without the cookie it
// is an ordinary tag that no page links to.
$fifth_notes=wp_insert_term('Fixture fifth notes','post_tag',['slug'=>'fixture-fifth-notes']);
if (is_wp_error($fifth_notes)) { throw new RuntimeException($fifth_notes->get_error_message()); }
foreach (['project-fixture-3','project-fixture-6'] as $path) {
 $tagged=get_page_by_path($path,OBJECT,'post');
 if (!$tagged || is_wp_error(wp_set_post_terms($tagged->ID,[(int) $fifth_notes['term_id']],'post_tag',true))) { throw new RuntimeException('Could not tag '.$path); }
}
// 2.8.0: the proof_fixture_build_activity cookie turns Build Activity on. It
// defines PROOF_GITHUB_TOKEN, a fixture string and not a secret, and reads
// the username and start date as saved. The data is saved once, below: what a
// fetch on December 18, 2026, at 9:30 in the morning in Indianapolis saved
// from tests/build-activity/answer.json for the four cards' repositories, the
// private one dropped, from the saved start date. A page load only reads it,
// and any request to GitHub is answered here with an error, so none leaves
// the site.
file_put_contents(WPMU_PLUGIN_DIR.'/proof-disposable-build-activity.php', <<<'PHP'
<?php
if (isset($_COOKIE['proof_fixture_build_activity']) && !defined('PROOF_GITHUB_TOKEN')) {
	define('PROOF_GITHUB_TOKEN', 'proof_fixture_token_not_a_secret');
}
foreach (['proof_build_activity_username' => 'proof-fixture', 'proof_build_activity_start_date' => '2026-08-02'] as $mod => $value) {
	add_filter('theme_mod_'.$mod, function ($saved) use ($value) {
		return isset($_COOKIE['proof_fixture_build_activity']) ? $value : $saved;
	});
}
add_filter('pre_http_request', function ($answer, $args, $url) {
	return 'api.github.com' === wp_parse_url($url, PHP_URL_HOST) ? new WP_Error('proof_fixture_offline', 'The browser fixture sends nothing to GitHub.') : $answer;
}, 10, 3);
PHP
);
$activity_zone = proof_get_build_activity_timezone();
$activity = proof_build_activity_parse(
	['headers'=>[], 'response'=>['code'=>200, 'message'=>'OK'], 'body'=>file_get_contents(get_template_directory().'/tests/build-activity/answer.json')],
	'proof-fixture', new DateTimeImmutable('2026-08-02', $activity_zone), new DateTimeImmutable('2026-12-18 09:30', $activity_zone),
	['proof-fixture/web-application', 'proof-fixture/browser-game', 'proof-fixture/wordpress-plugin', 'proof-fixture/private-repo'], 'start'
);
if (is_wp_error($activity) || ['proof-fixture/web-application', 'proof-fixture/browser-game', 'proof-fixture/wordpress-plugin'] !== array_keys($activity['repos'])) { throw new RuntimeException('Build Activity fixture data required'); }
update_option('proof_build_activity', $activity, false);
$article='<!-- wp:paragraph --><p>'.str_repeat('A useful article paragraph about building reliable publishing tools. ',12).'</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">Code and narrow screens</h2><!-- /wp:heading --><!-- wp:code --><pre class="wp-block-code"><code>'.str_repeat('A-long-code-line-with-breaks-available-',12).'</code></pre><!-- /wp:code --><!-- wp:paragraph --><p>'.str_repeat('The next practical lesson remains readable across desktop and mobile layouts. ',15).'</p><!-- /wp:paragraph -->';
// A displayed URL in prose and a separately scrollable, preformatted example.
$long_url = 'https://mcp.desktopcommander.app/mcp';
$article .= '<!-- wp:paragraph --><p>Remote endpoint: <a href="' . $long_url . '">' . $long_url . '</a>.</p><!-- /wp:paragraph -->';
$article .= '<!-- wp:html --><pre class="fixture-scroll" style="overflow:auto"><a href="#example">' . str_repeat( 'command_argument_', 12 ) . '</a></pre><!-- /wp:html -->';
$browser_article=wp_insert_post(['post_title'=>'Browser Acceptance Article','post_name'=>'browser-article','post_status'=>'publish','post_category'=>[$projects['term_id']],'post_content'=>$article]);
$book_paths = ['one'=>'period-code', 'three'=>'how-to-rebuild-yourself', 'four'=>'discipline-loop', 'two'=>'disciplined-operator'];
foreach (proof_get_identity_published_books_defaults() as $key=>$book) {
 // Synthetic covers keep the fixture offline. Optional local copies of the
 // published covers let visual review use real artwork without any live writes.
 $source = '/proof-covers/'.$book['image_id'];
 $files = glob($source.'.*');
 if ($files) {
  $bytes=file_get_contents($files[0]);
  $filename=basename($files[0]);
  $dimensions=getimagesize($files[0]);
  if (!$dimensions) throw new RuntimeException('Invalid review cover');
 } else {
  $cover=imagecreatetruecolor(400,600);
  imagefill($cover,0,0,imagecolorallocate($cover,29,38,51));
  imagestring($cover,5,25,200,$book['title'],imagecolorallocate($cover,255,255,255));
  ob_start(); imagepng($cover); $bytes=ob_get_clean(); imagedestroy($cover);
  $filename='fixture-cover-'.$key.'.png';
  $dimensions=[400,600,'mime'=>'image/png'];
 }
 $upload=wp_upload_bits($filename,null,$bytes);
 if ($upload['error']) throw new RuntimeException($upload['error']);
 $id=wp_insert_attachment(['post_title'=>$book['title'].' test cover','post_mime_type'=>$dimensions['mime'],'post_status'=>'inherit'],$upload['file']);
 wp_update_attachment_metadata($id,['width'=>$dimensions[0],'height'=>$dimensions[1],'file'=>_wp_relative_upload_path($upload['file'])]);
 set_theme_mod('proof_identity_published_books_'.$key.'_image_id',$id);
 if ('one' === $key) { set_theme_mod('proof_author_block_image_id',$id); }
 set_theme_mod('proof_identity_published_books_'.$key.'_url',home_url('/'.$book_paths[$key].'/'));
}
// Exercise actual Customizer registration, not just text matching its source.
require_once ABSPATH.WPINC.'/class-wp-customize-manager.php';
$customizer = new WP_Customize_Manager();
proof_customize_register($customizer);
$position=0;
foreach (proof_get_identity_published_books_defaults() as $key=>$book) {
 $position++;
 foreach (['title','description','url','image_id'] as $field) {
  $setting='proof_identity_published_books_'.$key.'_'.$field;
  if (!$customizer->get_setting($setting) || $customizer->get_setting($setting)->default !== $book[$field]) throw new RuntimeException('Missing or reassigned Customizer setting '.$setting);
  $control=$customizer->get_control($setting);
  if (!$control || strpos($control->label,'Book '.$position.' ') !== 0) throw new RuntimeException('Incorrect Customizer display position '.$setting);
 }
 if (!($customizer->get_control('proof_identity_published_books_'.$key.'_image_id') instanceof WP_Customize_Media_Control)) throw new RuntimeException('Media picker required');
}
if (4 !== count(proof_get_identity_published_books())) throw new RuntimeException('Four independent saved cover and destination overrides required');
// The primary menu defaults to a 23-item menu with submenus, like the live menu
// before 2.1.0. The cookie above selects the planned five-link flat menu.
$nested=wp_create_nav_menu('Acceptance nested');
$add=function ($menu,$label,$target,$parent=0) use ($pages) {
 $item=['menu-item-title'=>$label,'menu-item-status'=>'publish','menu-item-parent-id'=>$parent];
 $item+=isset($pages[$target]) ? ['menu-item-type'=>'post_type','menu-item-object'=>'page','menu-item-object-id'=>$pages[$target]] : ['menu-item-type'=>'custom','menu-item-url'=>0===strpos($target,'http') ? $target : home_url($target)];
 return wp_update_nav_menu_item($menu,0,$item);
};
$add($nested,'Home','/');
$add($nested,'Start Here','/start-here-raise-your-standards/');
$work=$add($nested,'The Work','the-work');
foreach (['Articles','Notes','Recovery Standards','Discipline Dispatch','Recovery Beyond AA','Law Enforcement & Corrections'] as $label) {
 $add($nested,$label,'/category/'.('Law Enforcement & Corrections'===$label ? 'law-enforcement-corrections' : sanitize_title($label)).'/',$work);
}
$books=$add($nested,'Books','books');
foreach (['The PERIOD Code'=>'period-code','How to Rebuild Yourself'=>'how-to-rebuild-yourself','The Discipline Loop'=>'discipline-loop','The Disciplined Operator'=>'disciplined-operator'] as $label=>$slug) {
 $add($nested,$label,$slug,$books);
}
$projects_item=$add($nested,'Projects','projects');
$add($nested,'Project Notes','/category/projects/',$projects_item);
$add($nested,'Proof Theme','https://github.com/jimlunsford/proof',$projects_item);
$about=$add($nested,'About','about');
$add($nested,'Résumé','/resume/',$about);
$add($nested,'Contact','/contact-jim-lunsford/',$about);
$add($nested,'Work With Jim','work-with-jim',$about);
$add($nested,'Subscribe','/subscribe/');
$add($nested,'Microblog','https://jimlunsford.net');
$flat=wp_create_nav_menu('Acceptance flat');
foreach (['Writing'=>'the-work','Books & Frameworks'=>'books','Projects'=>'projects','About'=>'about','Work With Jim'=>'work-with-jim'] as $label=>$slug) {
 $add($flat,$label,$slug);
}
if (23 !== count(wp_get_nav_menu_items($nested)) || 5 !== count(wp_get_nav_menu_items($flat))) { throw new RuntimeException('Fixture menus must have 23 and 5 items'); }
set_theme_mod('nav_menu_locations',['primary'=>$nested]);
flush_rewrite_rules();
if ((int) $browser_article !== (int) url_to_postid(get_permalink($browser_article))) { throw new RuntimeException('Article permalink must resolve to its fixture ID'); }
echo 'Browser fixture ready: WordPress '.$wp_version.', PHP '.PHP_VERSION.'\n';
