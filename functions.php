<?php
/**
 * 二〇二六 · 冬日雪境 (Twenty Twenty-Five Child Theme for haoyu.love)
 *
 * Full Site Editing child theme with automatic system Light/Dark switching,
 * winter aurora & frost-glass aesthetics, interactive snowfall, and custom FSE blocks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HW_WINTER_VERSION', '1.0.26' );

/**
 * Early anti-FOUC script in <head> so system Light/Dark mode (or saved manual preference)
 * applies before the first paint. Marked data-cfasync="false" for Cloudflare Rocket Loader.
 */
function hw_winter_head_theme_script() {
	?>
	<script data-cfasync="false">
	(function() {
		try {
			var pref = localStorage.getItem('hw-theme-pref') || 'auto';
			var root = document.documentElement;
			root.dataset.themePref = pref;
			if (pref === 'dark' || pref === 'light') {
				root.dataset.theme = pref;
			} else {
				var mq = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)');
				root.dataset.theme = (mq && mq.matches) ? 'dark' : 'light';
			}
			var snow = localStorage.getItem('hw-snow');
			root.dataset.snow = (snow === 'off') ? 'off' : 'on';
			var toc = localStorage.getItem('hw-toc');
			root.dataset.toc = (toc === 'closed') ? 'closed' : 'open';
		} catch (e) {}
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'hw_winter_head_theme_script', 1 );

/**
 * Enqueue parent & child stylesheets and interactive winter script.
 */
function hw_winter_enqueue_assets() {
	wp_enqueue_style(
		'twentytwentyfive-parent-style',
		get_template_directory_uri() . '/style.css',
		array(),
		wp_get_theme( 'twentytwentyfive' )->get( 'Version' )
	);

	wp_enqueue_style(
		'twentytwentyfive-winter-style',
		get_stylesheet_uri(),
		array( 'twentytwentyfive-parent-style' ),
		HW_WINTER_VERSION
	);

	wp_enqueue_script(
		'twentytwentyfive-winter-js',
		get_stylesheet_directory_uri() . '/assets/js/winter.js',
		array(),
		HW_WINTER_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'hw_winter_enqueue_assets' );

/**
 * Prevent Cloudflare Rocket Loader from deferring/aborting winter.js.
 */
function hw_winter_script_loader_tag( $tag, $handle ) {
	if ( 'twentytwentyfive-winter-js' === $handle && false === strpos( $tag, 'data-cfasync' ) ) {
		return str_replace( '<script ', '<script data-cfasync="false" ', $tag );
	}
	return $tag;
}
add_filter( 'script_loader_tag', 'hw_winter_script_loader_tag', 10, 2 );

/**
 * Ensure the Site Editor & Block Editor render the winter child theme styles.
 */
function hw_winter_editor_styles() {
	add_editor_style( 'style.css' );
}
add_action( 'after_setup_theme', 'hw_winter_editor_styles' );

/**
 * Add winter canvas + aurora backdrop + reading progress bar to the front end.
 */
function hw_winter_body_open_atmosphere() {
	?>
	<div class="hw-atmosphere" aria-hidden="true">
		<div class="hw-aurora hw-aurora-1"></div>
		<div class="hw-aurora hw-aurora-2"></div>
		<div class="hw-aurora hw-aurora-3"></div>
	</div>
	<canvas id="hw-snow-canvas" class="hw-snow-canvas" aria-hidden="true"></canvas>
	<?php if ( is_singular( 'post' ) ) : ?>
		<div class="hw-read-progress" aria-hidden="true"><span class="hw-read-progress-bar"></span></div>
	<?php endif; ?>
	<?php
}
add_action( 'wp_body_open', 'hw_winter_body_open_atmosphere' );

/**
 * Add floating back-to-top frost button in footer.
 */
function hw_winter_footer_back_to_top() {
	?>
	<button type="button" class="hw-back-to-top" id="hw-back-to-top" aria-label="返回顶部" title="返回顶部">
		<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
			<path d="M12 19V5"></path>
			<path d="m5 12 7-7 7 7"></path>
		</svg>
	</button>
	<?php
}
add_action( 'wp_footer', 'hw_winter_footer_back_to_top' );

/**
 * Register dynamic Gutenberg blocks, custom block styles, and winter block patterns.
 */
function hw_winter_register_blocks_and_patterns() {
	// 1. Dynamic Block: Winter Header Controls (System/Light/Dark Switcher + Snowfall Toggle)
	register_block_type(
		'haoyu-winter/controls',
		array(
			'api_version'     => 3,
			'title'           => '冬日控制栏（明暗主题 / 雪花）',
			'category'        => 'widgets',
			'render_callback' => 'hw_winter_render_controls_block',
		)
	);

	// 2. Dynamic Block: Reading Meta (CJK + Latin word count & estimated reading time)
	register_block_type(
		'haoyu-winter/reading-meta',
		array(
			'api_version'     => 3,
			'title'           => '冬日阅读时长统计',
			'category'        => 'theme',
			'render_callback' => 'hw_winter_render_reading_meta_block',
		)
	);

	// 3. Dynamic Block: Winter Season Badge / Status
	register_block_type(
		'haoyu-winter/season-badge',
		array(
			'api_version'     => 3,
			'title'           => '冬日节气徽章',
			'category'        => 'theme',
			'render_callback' => 'hw_winter_render_season_badge_block',
		)
	);

	// 4. Dynamic Block: Article Table of Contents (H1-H3 when > 3 headings)
	register_block_type(
		'haoyu-winter/article-toc',
		array(
			'api_version'     => 3,
			'title'           => '冬日文章目录（三级标题）',
			'category'        => 'theme',
			'render_callback' => 'hw_winter_render_article_toc_block',
		)
	);

	// 4. Custom Block Styles
	if ( function_exists( 'register_block_style' ) ) {
		register_block_style(
			'core/group',
			array(
				'name'  => 'frost-card',
				'label' => '冰霜玻璃卡片',
			)
		);
		register_block_style(
			'core/group',
			array(
				'name'  => 'aurora-panel',
				'label' => '极光渐变面板',
			)
		);
		register_block_style(
			'core/quote',
			array(
				'name'  => 'frost-quote',
				'label' => '冬日冰晶引用',
			)
		);
		register_block_style(
			'core/image',
			array(
				'name'  => 'polaroid-frost',
				'label' => '雪景相框',
			)
		);
	}

	// 5. Custom Block Pattern Category & Patterns
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category(
			'haoyu-winter',
			array( 'label' => '冬日雪境' )
		);
	}

	if ( function_exists( 'register_block_pattern' ) ) {
		register_block_pattern(
			'twentytwentyfive-winter/winter-hero',
			array(
				'title'      => '冬日雪境 · 首页横幅',
				'categories' => array( 'haoyu-winter', 'featured' ),
				'content'    => '<!-- wp:group {"align":"wide","className":"hw-hero is-style-aurora-panel","layout":{"type":"constrained","contentSize":"920px"}} -->
<div class="wp-block-group alignwide hw-hero is-style-aurora-panel">
	<!-- wp:site-title {"level":1,"className":"hw-hero-title"} /-->
	<!-- wp:site-tagline {"className":"hw-hero-tagline"} /-->
	<!-- wp:group {"className":"hw-hero-tools","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
	<div class="wp-block-group hw-hero-tools">
		<!-- wp:categories {"showHierarchy":false,"showPostCounts":false,"className":"hw-category-pills"} /-->
		<!-- wp:search {"label":"搜索文章","showLabel":false,"placeholder":"搜点雪天的记录…","buttonText":"搜索","buttonPosition":"button-inside","buttonUseIcon":true,"className":"hw-hero-search"} /-->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->',
			)
		);

		register_block_pattern(
			'twentytwentyfive-winter/frost-callout',
			array(
				'title'      => '冰霜玻璃提示卡',
				'categories' => array( 'haoyu-winter' ),
				'content'    => '<!-- wp:group {"className":"is-style-frost-card hw-callout","layout":{"type":"constrained"}} -->
<div class="wp-block-group is-style-frost-card hw-callout">
	<!-- wp:paragraph {"className":"hw-callout-title"} -->
	<p class="hw-callout-title">❄️ 冬日小记</p>
	<!-- /wp:paragraph -->
	<!-- wp:paragraph -->
	<p>在这里写下一段值得珍藏的想法、代码小贴士，或者旅途中的一个瞬间。</p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->',
			)
		);

		register_block_pattern(
			'twentytwentyfive-winter/winter-divider',
			array(
				'title'      => '雪花星芒分割线',
				'categories' => array( 'haoyu-winter' ),
				'content'    => '<!-- wp:group {"className":"hw-winter-divider","layout":{"type":"flex","justifyContent":"center","verticalAlignment":"center"}} -->
<div class="wp-block-group hw-winter-divider" aria-hidden="true">
	<!-- wp:paragraph --><p>❄︎ ✦ ❄︎</p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->',
			)
		);
	}
}
add_action( 'init', 'hw_winter_register_blocks_and_patterns' );

/**
 * Render callback for haoyu-winter/controls.
 */
function hw_winter_render_controls_block() {
	ob_start();
	?>
	<div class="hw-controls" role="group" aria-label="主题与雪花控制">
		<button type="button" class="hw-ctrl-btn" id="hw-snow-toggle" aria-pressed="true" title="开关飘雪效果">
			<svg class="hw-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<line x1="12" y1="2" x2="12" y2="22"></line>
				<line x1="2" y1="12" x2="22" y2="12"></line>
				<line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
				<line x1="19.07" y1="4.93" x2="4.93" y2="19.07"></line>
			</svg>
			<span class="hw-ctrl-label">飘雪</span>
		</button>
		<button type="button" class="hw-ctrl-btn" id="hw-theme-toggle" title="切换显示模式（跟随系统 / 晴雪 / 雪夜）">
			<span class="hw-theme-icon-slot" aria-hidden="true">
				<svg class="hw-icon hw-icon-auto" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
					<circle cx="12" cy="12" r="9"></circle>
					<path d="M12 3a9 9 0 0 0 0 18z" fill="currentColor"></path>
				</svg>
				<svg class="hw-icon hw-icon-light" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
					<circle cx="12" cy="12" r="4"></circle>
					<path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
				</svg>
				<svg class="hw-icon hw-icon-dark" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
					<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
				</svg>
			</span>
			<span class="hw-ctrl-label" id="hw-theme-label">系统</span>
		</button>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Render callback for haoyu-winter/reading-meta.
 */
function hw_winter_render_reading_meta_block() {
	$post = get_post();
	if ( ! $post ) {
		return '';
	}
	$content = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	// Count CJK characters + Latin words
	preg_match_all( '/[\x{4e00}-\x{9fff}]/u', $content, $cjk_matches );
	$cjk_count   = count( $cjk_matches[0] );
	$latin_text  = preg_replace( '/[\x{4e00}-\x{9fff}]/u', ' ', $content );
	$latin_count = str_word_count( $latin_text );
	$total_words = $cjk_count + $latin_count;
	$minutes     = max( 1, (int) ceil( ( $cjk_count / 360 ) + ( $latin_count / 220 ) ) );

	return sprintf(
		'<span class="hw-reading-meta" title="约 %d 字">约 %d 字 · 预计阅读 %d 分钟</span>',
		$total_words,
		$total_words,
		$minutes
	);
}

/**
 * Render callback for haoyu-winter/season-badge.
 */
function hw_winter_render_season_badge_block() {
	$count_posts = wp_count_posts();
	$published   = isset( $count_posts->publish ) ? (int) $count_posts->publish : 0;
	$year        = wp_date( 'Y' );
	return sprintf(
		'<div class="hw-season-badge"><span class="hw-season-dot" aria-hidden="true"></span><span>WINTER %s · 凛冬雪境</span><span class="hw-season-sep" aria-hidden="true">·</span><span>已记录 %d 篇</span></div>',
		esc_html( $year ),
		$published
	);
}

/**
 * Enhance multi-page post pagination (<!--nextpage-->) with a frosted winter bar
 * featuring Prev/Next pills, numbered buttons, and current page indicator.
 */
function hw_winter_enhance_link_pages( $output ) {
	global $page, $numpages, $multipage;

	if ( empty( $output ) || empty( $multipage ) || (int) $numpages < 2 ) {
		return $output;
	}

	$current = max( 1, (int) $page );
	$total   = (int) $numpages;

	$html  = '<nav class="hw-post-pages" aria-label="文章分页">';
	$html .= sprintf(
		'<div class="hw-post-pages-meta"><span class="hw-post-pages-label">分页阅读</span><span class="hw-post-pages-count">第 %d / %d 页</span></div>',
		$current,
		$total
	);
	$html .= '<div class="hw-post-pages-controls">';

	// Previous page button
	if ( $current > 1 ) {
		$prev_link = _wp_link_page( $current - 1 );
		$prev_link = str_replace( 'class="post-page-numbers', 'class="post-page-numbers hw-page-btn hw-page-prev', $prev_link );
		$html     .= $prev_link . '← 上一页</a>';
	} else {
		$html .= '<span class="hw-page-btn hw-page-prev is-disabled" aria-disabled="true">← 上一页</span>';
	}

	// Page number pills
	$html .= '<div class="hw-post-pages-nums">';
	for ( $i = 1; $i <= $total; $i++ ) {
		if ( $i === $current ) {
			$html .= sprintf( '<span class="hw-page-num is-current" aria-current="page">%d</span>', $i );
		} else {
			$num_link = _wp_link_page( $i );
			$num_link = str_replace( 'class="post-page-numbers', 'class="post-page-numbers hw-page-num', $num_link );
			$html    .= $num_link . $i . '</a>';
		}
	}
	$html .= '</div>';

	// Next page button
	if ( $current < $total ) {
		$next_link = _wp_link_page( $current + 1 );
		$next_link = str_replace( 'class="post-page-numbers', 'class="post-page-numbers hw-page-btn hw-page-next', $next_link );
		$html     .= $next_link . '下一页 →</a>';
	} else {
		$html .= '<span class="hw-page-btn hw-page-next is-disabled" aria-disabled="true">下一页 →</span>';
	}

	$html .= '</div></nav>';

	return $html;
}
add_filter( 'wp_link_pages', 'hw_winter_enhance_link_pages', 20 );

/**
 * Customize comment form fields:
 * - Remove the Website (url) field.
 * - Place Author and Email above the Comment textarea.
 */
function hw_winter_customize_comment_fields( $fields ) {
	unset( $fields['url'] );

	if ( isset( $fields['author'] ) && false === strpos( $fields['author'], 'placeholder=' ) ) {
		$fields['author'] = str_replace( '<input ', '<input placeholder="显示名称 *" ', $fields['author'] );
	}
	if ( isset( $fields['email'] ) && false === strpos( $fields['email'], 'placeholder=' ) ) {
		$fields['email'] = str_replace( '<input ', '<input placeholder="邮箱 *" ', $fields['email'] );
	}
	if ( isset( $fields['comment'] ) ) {
		$comment_field = $fields['comment'];
		if ( false === strpos( $comment_field, 'placeholder=' ) ) {
			$comment_field = str_replace( '<textarea ', '<textarea placeholder="写下你的评论 *" ', $comment_field );
		}
		unset( $fields['comment'] );
		$fields['comment'] = $comment_field;
	}

	return $fields;
}
add_filter( 'comment_form_fields', 'hw_winter_customize_comment_fields', 20 );

/**
 * Extract h1-h3 headings from HTML and inject deterministic IDs on headings lacking one.
 *
 * @param string $html Rendered HTML fragment.
 * @return array{html: string, headings: array<int, array{id: string, level: int, text: string}>}
 */
function hw_winter_process_headings_html( $html ) {
	$headings = array();
	$used_ids = array();
	$seq      = 0;

	$updated = preg_replace_callback(
		'/<h([1-3])(\b[^>]*)>(.*?)<\/h\1>/is',
		function ( $matches ) use ( &$headings, &$used_ids, &$seq ) {
			$level = (int) $matches[1];
			$attrs = $matches[2];
			$inner = $matches[3];
			$text  = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) ) );

			if ( '' === $text ) {
				return $matches[0];
			}

			$seq++;
			$id = '';
			if ( preg_match( '/\bid\s*=\s*(["\'])(.*?)\1/i', $attrs, $id_match ) ) {
				$id = trim( $id_match[2] );
			}

			if ( '' === $id ) {
				$base_id = 'hw-toc-' . $seq;
				$id      = $base_id;
				$suffix  = 2;
				while ( isset( $used_ids[ $id ] ) ) {
					$id = $base_id . '-' . $suffix;
					$suffix++;
				}
				$used_ids[ $id ] = true;
				$attrs          .= ' id="' . esc_attr( $id ) . '"';
			} else {
				$used_ids[ $id ] = true;
			}

			$headings[] = array(
				'id'    => $id,
				'level' => $level,
				'text'  => $text,
			);

			return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
		},
		$html
	);

	return array(
		'html'     => is_string( $updated ) ? $updated : $html,
		'headings' => $headings,
	);
}

/**
 * Get the current post page's h1-h3 headings (cached per post & page number).
 *
 * @param WP_Post|null $post Optional post object.
 * @return array<int, array{id: string, level: int, text: string}>
 */
function hw_winter_get_post_toc_items( $post = null ) {
	static $cache = array();

	if ( ! $post ) {
		$post = get_post();
	}
	if ( ! ( $post instanceof WP_Post ) || 'post' !== $post->post_type ) {
		return array();
	}

	global $pages, $page;
	$current_page = ( is_singular( 'post' ) && ! empty( $page ) ) ? max( 1, (int) $page ) : 1;
	$cache_key    = $post->ID . ':' . $current_page;

	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}

	$raw_content = $post->post_content;
	if ( is_singular( 'post' ) && is_array( $pages ) && isset( $pages[ $current_page - 1 ] ) && get_queried_object_id() === (int) $post->ID ) {
		$raw_content = $pages[ $current_page - 1 ];
	}

	$rendered            = function_exists( 'do_blocks' ) ? do_blocks( $raw_content ) : $raw_content;
	$processed           = hw_winter_process_headings_html( $rendered );
	$cache[ $cache_key ] = $processed['headings'];

	return $cache[ $cache_key ];
}

/**
 * Whether the current single post should display the TOC (> 3 h1/h2/h3 headings).
 */
function hw_winter_post_has_toc( $post = null ) {
	return count( hw_winter_get_post_toc_items( $post ) ) > 3;
}

/**
 * Add body class when a single post qualifies for the TOC so initial paint has zero layout shift.
 */
function hw_winter_toc_body_class( $classes ) {
	if ( is_singular( 'post' ) ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post && hw_winter_post_has_toc( $post ) ) {
			$classes[] = 'hw-has-toc';
		}
	}
	return $classes;
}
add_filter( 'body_class', 'hw_winter_toc_body_class' );

/**
 * Inject matching heading IDs into single post content (before third-party content appendages).
 */
function hw_winter_inject_heading_ids( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( ! hw_winter_post_has_toc() ) {
		return $content;
	}

	$processed = hw_winter_process_headings_html( $content );
	return $processed['html'];
}
add_filter( 'the_content', 'hw_winter_inject_heading_ids', 15 );

/**
 * Render callback for haoyu-winter/article-toc.
 */
function hw_winter_render_article_toc_block() {
	if ( ! is_singular( 'post' ) ) {
		return '';
	}

	$items = hw_winter_get_post_toc_items();
	if ( count( $items ) <= 3 ) {
		return '';
	}

	$min_level = 3;
	foreach ( $items as $item ) {
		if ( $item['level'] < $min_level ) {
			$min_level = $item['level'];
		}
	}

	ob_start();
	?>
	<aside class="hw-toc-aside" id="hw-toc-aside" aria-label="文章目录">
		<div class="hw-toc-backdrop" id="hw-toc-backdrop" aria-hidden="true"></div>
		<div class="hw-toc-sticky">
			<div class="hw-toc-card" id="hw-toc-card">
				<div class="hw-toc-header">
					<div class="hw-toc-title">
						<svg class="hw-toc-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<line x1="8" y1="6" x2="21" y2="6"></line>
							<line x1="8" y1="12" x2="21" y2="12"></line>
							<line x1="8" y1="18" x2="21" y2="18"></line>
							<line x1="3" y1="6" x2="3.01" y2="6"></line>
							<line x1="3" y1="12" x2="3.01" y2="12"></line>
							<line x1="3" y1="18" x2="3.01" y2="18"></line>
						</svg>
						<span>文章目录</span>
					</div>
					<button type="button" class="hw-toc-close" id="hw-toc-close" aria-controls="hw-toc-card" aria-expanded="true" title="关闭目录并居中正文">
						<span>关闭目录</span>
						<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
							<line x1="18" y1="6" x2="6" y2="18"></line>
							<line x1="6" y1="6" x2="18" y2="18"></line>
						</svg>
					</button>
				</div>
				<nav class="hw-toc-nav" aria-label="章节导航">
					<ol class="hw-toc-list">
						<?php foreach ( $items as $index => $item ) : ?>
							<?php $depth = max( 0, min( 2, $item['level'] - $min_level ) ); ?>
							<li class="hw-toc-item hw-toc-depth-<?php echo (int) $depth; ?>">
								<a class="hw-toc-link<?php echo 0 === $index ? ' is-active' : ''; ?>" href="#<?php echo esc_attr( $item['id'] ); ?>" data-toc-id="<?php echo esc_attr( $item['id'] ); ?>">
									<?php echo esc_html( $item['text'] ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ol>
				</nav>
			</div>

			<button type="button" class="hw-toc-reopen" id="hw-toc-reopen" aria-controls="hw-toc-card" aria-expanded="false" title="展开文章目录">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<line x1="8" y1="6" x2="21" y2="6"></line>
					<line x1="8" y1="12" x2="21" y2="12"></line>
					<line x1="8" y1="18" x2="21" y2="18"></line>
					<line x1="3" y1="6" x2="3.01" y2="6"></line>
					<line x1="3" y1="12" x2="3.01" y2="12"></line>
					<line x1="3" y1="18" x2="3.01" y2="18"></line>
				</svg>
				<span>文章目录</span>
			</button>
		</div>
	</aside>
	<?php
	return ob_get_clean();
}
