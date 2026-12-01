<?php
/**
 * Reading tools on article pages (2026-12-01, owner: «توی صفحه مقالات ابزارهایی که صفحه مطالعه رو براشون شخصی‌سازی
 * بکنه و هر ابزاری که برای خواندن یه مقاله نیازه»). Loaded by one require line in functions.php.
 *
 * A gold «Aa» button in the corner opens a panel (side sheet on desktop, bottom sheet on phones) after the 21st.dev
 * «Settings Panel» (aadixc0de) and «Theme Tabs» (designali-in) ideas — searched, no code retrieved:
 *   text size (slider + steps), line spacing, text width, typeface (site / plain), alignment, page colour (dark / paper /
 *   light / black), focus mode (hides the menus, sidebars and everything after the text), table of contents (from the
 *   article's own headings), listening (browser speech, shown only where the browser has a Persian voice), reset.
 * Also: «N دقیقه مانده» beside the button while reading, and «ادامه از جایی که ماندید» for visitors (members already get
 * this from their account). Choices live in this browser only (localStorage `tgRead`, place per article `tgReadAt`)
 * and are applied by a tiny head script before the page paints, so nothing jumps.
 */

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_singular( 'post' ) ) {
			return;
		}
		$uri = get_template_directory_uri();
		wp_enqueue_style( 'tg-readtools', $uri . '/assets/css/read-tools.css', array( 'tg-wp' ), TG_VERSION );
		wp_enqueue_script( 'tg-readtools', $uri . '/assets/js/read-tools.js', array(), TG_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script(
			'tg-readtools',
			'TG_RT',
			array(
				'post'   => (string) get_the_ID(),
				'member' => is_user_logged_in() ? '1' : '0',
			)
		);
	},
	30
);

// choices applied before paint (only on articles)
add_action(
	'wp_head',
	function () {
		if ( ! is_singular( 'post' ) ) {
			return;
		}
		?>
<script>(function(){try{var s=JSON.parse(localStorage.getItem('tgRead')||'{}'),h=document.documentElement;if(s.fs)h.style.setProperty('--rt-fs',s.fs);if(s.lh)h.dataset.rtLh=s.lh;if(s.w)h.dataset.rtW=s.w;if(s.font)h.dataset.rtFont=s.font;if(s.al)h.dataset.rtAl=s.al;if(s.th)h.dataset.rtTh=s.th;if(s.focus)h.classList.add('rt-focus');h.classList.add('rt-on');}catch(e){}})();</script>
		<?php
	},
	2
);
