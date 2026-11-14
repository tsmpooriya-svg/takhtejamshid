<?php $uid = wp_unique_id( 's-' ); ?>
<form role="search" method="get" class="searchform" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $uid ); ?>">جست‌وجو</label>
	<input type="search" id="<?php echo esc_attr( $uid ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="مثلاً: پرویز دهداری، جام ۱۳۵۴، بازی‌های آسیایی">
	<button type="submit">جست‌وجو</button>
</form>
