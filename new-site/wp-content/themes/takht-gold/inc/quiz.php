<?php
/**
 * «این کیست؟ — معمای هفته» (2026-11-27): a weekly photo quiz on the home page.
 *
 * Pool: people whose own biography is in the archive (the articles inc/today.json marks as «birth»: the date follows
 * «تولد» in their text, and the article's title is the person's name) and the names of «افسانه‌ها»; the photo is the
 * article's lead photo. One question a week (ISO week): the answer and three other names of the pool, in an order fixed
 * for the week, so every visitor gets the same question. Answers stay in the visitor's browser only (localStorage
 * `tgQuiz`). Owner can leave a person out with the filter `tg_quiz_skip` (post IDs). Script: assets/js/plus.js.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** [ { post, name, img } ] — cached a day. */
function tg_quiz_pool() {
	$key  = 'tg_quiz_pool_v1_' . (int) wp_count_posts()->publish;
	$pool = get_transient( $key );
	if ( false === $pool ) {
		$pool = array();
		$seen = array();
		$data = json_decode( (string) @file_get_contents( __DIR__ . '/today.json' ), true ); // phpcs:ignore
		$jids = array();
		foreach ( (array) $data as $k => $list ) {
			if ( '_' !== $k[0] ) {
				foreach ( $list as $x ) {
					if ( 'birth' === ( $x['kind'] ?? '' ) ) {
						$jids[] = (int) $x['jid'];
					}
				}
			}
		}
		$map = function_exists( 'tg_today_posts_map' ) ? tg_today_posts_map( array_values( array_unique( $jids ) ) ) : array();
		$add = function ( $post, $name ) use ( &$pool, &$seen ) {
			$name = trim( preg_replace( '/\s*\(.*$/u', '', $name ) );
			$img  = tg_image( $post );
			if ( '' === $name || ! $img || isset( $seen[ $name ] ) ) {
				return;
			}
			$seen[ $name ] = true;
			$pool[]        = array( 'post' => (int) $post, 'name' => $name, 'img' => $img );
		};
		foreach ( $map as $post ) {
			$add( $post, get_the_title( $post ) );
		}
		foreach ( tg_legends() as $l ) {
			$add( $l['id'], $l['name'] );
		}
		set_transient( $key, $pool, DAY_IN_SECONDS );
	}
	$skip = (array) apply_filters( 'tg_quiz_skip', array() );
	return array_values( array_filter( $pool, fn( $p ) => ! in_array( $p['post'], $skip, true ) ) );
}

/** This week's question: { week, answer: {post,name,img}, options: [names] } or null. */
function tg_quiz_week() {
	$pool = tg_quiz_pool();
	if ( count( $pool ) < 4 ) {
		return null;
	}
	$week = gmdate( 'oW', current_time( 'timestamp' ) ); // phpcs:ignore
	$seed = crc32( 'takht-quiz-' . $week );
	$ans  = $pool[ $seed % count( $pool ) ];
	$rest = array_values( array_filter( $pool, fn( $p ) => $p['post'] !== $ans['post'] ) );
	usort( $rest, fn( $a, $b ) => crc32( $week . $a['name'] ) <=> crc32( $week . $b['name'] ) );
	$opts = array_merge( array( $ans['name'] ), array_column( array_slice( $rest, 0, 3 ), 'name' ) );
	usort( $opts, fn( $a, $b ) => crc32( $seed . $a ) <=> crc32( $seed . $b ) );
	return array( 'week' => $week, 'answer' => $ans, 'options' => $opts );
}

/** Home section (front-page.php, after «افسانه‌ها»). */
function tg_quiz_section() {
	$q = tg_quiz_week();
	if ( ! $q ) {
		return '';
	}
	$a = $q['answer'];
	ob_start();
	?>
	<section class="section quiz" id="quiz" aria-labelledby="quizTitle">
		<div class="quiz-box reveal" data-quiz="<?php echo esc_attr( $q['week'] ); ?>" data-answer="<?php echo esc_attr( base64_encode( $a['name'] ) ); ?>">
			<figure class="quiz-photo"><img <?php echo function_exists( 'tg_img_attrs' ) ? tg_img_attrs( $a['img'], '(max-width:700px) 90vw, 420px', array( 480, 800 ) ) : 'src="' . esc_url( $a['img'] ) . '"'; // phpcs:ignore ?> alt="عکس معمای این هفته" loading="lazy" decoding="async"><span class="quiz-q" aria-hidden="true">؟</span></figure>
			<div class="quiz-body">
				<span class="kicker">معمای هفته</span>
				<h2 class="quiz-title" id="quizTitle">این کیست؟</h2>
				<p class="quiz-sub">چهرهٔ این هفته از میان قهرمانان ورزش ایران در آرشیو؛ هر هفته یک عکس تازه.</p>
				<div class="quiz-opts" role="group" aria-label="گزینه‌ها">
					<?php foreach ( $q['options'] as $o ) : ?><button type="button" class="quiz-opt" data-name="<?php echo esc_attr( base64_encode( $o ) ); ?>"><?php echo esc_html( $o ); ?></button><?php endforeach; ?>
				</div>
				<p class="quiz-result" role="status" hidden></p>
				<a class="btn btn-gold quiz-more" href="<?php echo esc_url( get_permalink( $a['post'] ) ); ?>" hidden>زندگی‌نامه را بخوانید <?php echo tg_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
				<p class="quiz-score" hidden></p>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
