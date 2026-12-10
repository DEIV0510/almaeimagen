<?php
/*
 * Snippet "Comunidad de alumnas" (Code Snippets, global).
 * Página 329 almaeimagen.com/comunidad/: muro solo para alumnas inscritas en The Academy (curso 58) y la administradora.
 * - Leidy (cuenta administradora) publica mensajes; las alumnas escriben los suyos y responden.
 * - Usa los comentarios de WordPress de la página 329 (se moderan en wp-admin → Comentarios).
 * - Mensajes de alumnas inscritas se aprueban solos; nadie más puede escribir.
 * - Se muestra el nombre (first_name) de cada alumna, nunca el correo; si no tiene nombre se le pide al escribir.
 * - Enlace «Comunidad» en el menú para quien tiene acceso.
 */
if ( ! defined( 'AEI_COM' ) ) {
	define( 'AEI_COM', 329 );
}

if ( ! function_exists( 'aei_com_admin' ) ) {
	function aei_com_admin( $uid ) {
		return $uid && user_can( $uid, 'manage_options' );
	}

	// true = alumnas inscritas (abierta el 10-dic). false = solo la administradora.
	function aei_com_abierta() {
		$abierta = true;
		return $abierta;
	}

	function aei_com_puede( $uid ) {
		$uid = (int) $uid;
		if ( ! $uid ) {
			return false;
		}
		if ( aei_com_admin( $uid ) ) {
			return true;
		}
		if ( ! aei_com_abierta() || ! function_exists( 'tutor_utils' ) ) {
			return false;
		}
		try {
			return (bool) tutor_utils()->is_enrolled( 58, $uid );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	function aei_com_nombre_usuaria( $user ) {
		if ( ! $user ) {
			return '';
		}
		$n = trim( (string) $user->first_name );
		if ( '' === $n ) {
			$d = trim( (string) $user->display_name );
			if ( '' !== $d && false === strpos( $d, '@' ) && $d !== $user->user_login ) {
				$n = $d;
			}
		}
		return $n;
	}

	function aei_com_autor( $c ) {
		$uid = (int) $c->user_id;
		if ( aei_com_admin( $uid ) ) {
			return array( 'Leidy Sepúlveda', true );
		}
		$n = aei_com_nombre_usuaria( $uid ? get_userdata( $uid ) : null );
		return array( '' !== $n ? $n : 'Alumna', false );
	}

	function aei_com_cuando( $c ) {
		$t = strtotime( $c->comment_date_gmt . ' GMT' );
		if ( ! $t ) {
			return '';
		}
		if ( time() - $t < 7 * DAY_IN_SECONDS ) {
			return 'hace ' . human_time_diff( $t, time() );
		}
		return date_i18n( 'j \d\e F \d\e Y', $t + (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) );
	}

	function aei_com_form( $parent, $pide_nombre ) {
		$id = 'aei-f-' . (int) $parent;
		?>
		<form class="aei-com-form" method="post" action="<?php echo esc_url( site_url( '/wp-comments-post.php' ) ); ?>">
			<?php if ( $pide_nombre ) : ?>
				<label class="aei-com-lbl" for="<?php echo esc_attr( $id ); ?>-n">Tu nombre</label>
				<input class="aei-com-in" id="<?php echo esc_attr( $id ); ?>-n" name="aei_nombre" type="text" maxlength="40" autocomplete="given-name" required>
			<?php endif; ?>
			<label class="aei-com-lbl<?php echo $pide_nombre ? '' : ' aei-sr'; ?>" for="<?php echo esc_attr( $id ); ?>-m"><?php echo $parent ? 'Tu respuesta' : 'Tu mensaje'; ?></label>
			<textarea class="aei-com-in" id="<?php echo esc_attr( $id ); ?>-m" name="comment" rows="<?php echo $parent ? 3 : 4; ?>" maxlength="4000" required placeholder="<?php echo $parent ? 'Escribe tu respuesta' : 'Escribe tu mensaje'; ?>"></textarea>
			<input type="hidden" name="comment_post_ID" value="<?php echo (int) AEI_COM; ?>">
			<input type="hidden" name="comment_parent" value="<?php echo (int) $parent; ?>">
			<?php wp_comment_form_unfiltered_html_nonce(); ?>
			<button type="submit" class="aei-com-btn"><?php echo $parent ? 'Responder' : 'Publicar'; ?></button>
		</form>
		<?php
	}

	function aei_com_mensaje( $c, $es_admin_viendo, $respuesta = false ) {
		list( $autor, $es_leidy ) = aei_com_autor( $c );
		$inicial                  = function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $autor, 0, 1 ) ) : strtoupper( substr( $autor, 0, 1 ) );
		$texto                    = wpautop( make_clickable( esc_html( $c->comment_content ) ) );
		$texto                    = str_replace( '<a href=', '<a target="_blank" rel="nofollow noopener" href=', $texto );
		?>
		<div class="aei-msg<?php echo $es_leidy ? ' es-leidy' : ''; ?><?php echo $respuesta ? ' es-resp' : ''; ?>" id="comment-<?php echo (int) $c->comment_ID; ?>">
			<span class="aei-av" aria-hidden="true"><?php echo esc_html( $inicial ); ?></span>
			<div class="aei-msg-cuerpo">
				<p class="aei-msg-cab">
					<b><?php echo esc_html( $autor ); ?></b>
					<?php if ( $es_leidy ) : ?><span class="aei-tag">Alma e Imagen</span><?php endif; ?>
					<span class="aei-cuando"><?php echo esc_html( aei_com_cuando( $c ) ); ?></span>
					<?php if ( $es_admin_viendo ) : ?>
						<a class="aei-del" href="<?php echo esc_url( wp_nonce_url( admin_url( 'comment.php?c=' . (int) $c->comment_ID . '&action=trashcomment' ), 'delete-comment_' . (int) $c->comment_ID ) ); ?>" onclick="return confirm('¿Eliminar este mensaje?');">Eliminar</a>
					<?php endif; ?>
				</p>
				<div class="aei-msg-txt"><?php echo wp_kses_post( $texto ); ?></div>
			</div>
		</div>
		<?php
	}

	function aei_com_render() {
		$uid = get_current_user_id();
		echo '<div id="aei-com">';
		if ( ! aei_com_puede( $uid ) ) {
			echo '<div class="aei-com-cerrada"><p>La comunidad es para las alumnas de The Academy.</p><a class="aei-com-btn" href="' . esc_url( home_url( '/inscribirme/' ) ) . '">Inscribirme a la academia</a></div></div>';
			return;
		}
		$es_admin    = aei_com_admin( $uid );
		$pide_nombre = ! $es_admin && '' === aei_com_nombre_usuaria( wp_get_current_user() );
		?>
		<p class="aei-com-intro">Un espacio para las alumnas de The Academy. Aquí Leidy publica y tú puedes escribir y responder.</p>
		<div class="aei-com-nuevo">
			<?php aei_com_form( 0, $pide_nombre ); ?>
		</div>
		<?php
		$hilos = get_comments(
			array(
				'post_id' => AEI_COM,
				'status'  => 'approve',
				'parent'  => 0,
				'orderby' => 'comment_date_gmt',
				'order'   => 'DESC',
				'number'  => 80,
			)
		);
		if ( ! $hilos ) {
			echo '<p class="aei-com-vacio">' . ( $es_admin ? 'Todavía no hay mensajes. Escribe el primero para tus alumnas.' : 'Todavía no hay mensajes.' ) . '</p>';
		}
		foreach ( $hilos as $h ) {
			$resp = get_comments(
				array(
					'post_id' => AEI_COM,
					'status'  => 'approve',
					'parent'  => (int) $h->comment_ID,
					'orderby' => 'comment_date_gmt',
					'order'   => 'ASC',
				)
			);
			echo '<article class="aei-hilo">';
			aei_com_mensaje( $h, $es_admin );
			if ( $resp ) {
				echo '<div class="aei-resps">';
				foreach ( $resp as $r ) {
					aei_com_mensaje( $r, $es_admin, true );
				}
				echo '</div>';
			}
			echo '<details class="aei-responder"><summary>Responder' . ( $resp ? ' · ' . count( $resp ) . ( 1 === count( $resp ) ? ' respuesta' : ' respuestas' ) : '' ) . '</summary>';
			aei_com_form( (int) $h->comment_ID, $pide_nombre );
			echo '</details></article>';
		}
		echo '</div>';
	}
}

// Acceso a la página
add_action( 'template_redirect', function () {
	if ( ! is_page( AEI_COM ) ) {
		return;
	}
	nocache_headers();
	do_action( 'litespeed_control_set_nocache', 'comunidad' );
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( aei_com_abierta() ? wp_login_url( get_permalink( AEI_COM ) ) : home_url( '/' ) );
		exit;
	}
	if ( ! aei_com_abierta() && ! aei_com_admin( get_current_user_id() ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
} );

add_filter( 'wp_robots', function ( $r ) {
	if ( is_page( AEI_COM ) ) {
		$r['noindex']  = true;
		$r['nofollow'] = true;
	}
	return $r;
} );

add_filter( 'body_class', function ( $c ) {
	if ( is_page( AEI_COM ) ) {
		$c[] = 'aei-com';
	}
	return $c;
} );

add_filter( 'the_content', function ( $html ) {
	if ( ! is_page( AEI_COM ) || ! in_the_loop() || ! is_main_query() ) {
		return $html;
	}
	ob_start();
	aei_com_render();
	return ob_get_clean();
}, 20 );

// Sin la sección de comentarios del tema en esta página (el muro ya los muestra)
add_filter( 'comments_template', function ( $file ) {
	if ( is_page( AEI_COM ) && file_exists( WP_CONTENT_DIR . '/index.php' ) ) {
		return WP_CONTENT_DIR . '/index.php';
	}
	return $file;
}, 99 );

// Quién puede escribir y aprobación automática
add_filter( 'preprocess_comment', function ( $data ) {
	if ( AEI_COM !== (int) ( $data['comment_post_ID'] ?? 0 ) ) {
		return $data;
	}
	$uid = get_current_user_id();
	if ( ! aei_com_puede( $uid ) ) {
		wp_die( 'La comunidad es solo para las alumnas de The Academy.', 'Comunidad', array( 'response' => 403, 'back_link' => true ) );
	}
	if ( ! empty( $_POST['aei_nombre'] ) && ! aei_com_admin( $uid ) ) {
		$n = trim( sanitize_text_field( wp_unslash( $_POST['aei_nombre'] ) ) );
		$n = function_exists( 'mb_substr' ) ? mb_substr( $n, 0, 40 ) : substr( $n, 0, 40 );
		if ( '' !== $n && false === strpos( $n, '@' ) ) {
			update_user_meta( $uid, 'first_name', $n );
		}
	}
	if ( ! empty( $data['comment_parent'] ) ) {
		$p = get_comment( (int) $data['comment_parent'] );
		if ( ! $p || AEI_COM !== (int) $p->comment_post_ID ) {
			$data['comment_parent'] = 0;
		} elseif ( (int) $p->comment_parent ) {
			$data['comment_parent'] = (int) $p->comment_parent; // las respuestas cuelgan siempre del mensaje principal
		}
	}
	return $data;
}, 5 );

add_filter( 'pre_comment_approved', function ( $approved, $data ) {
	if ( AEI_COM === (int) ( $data['comment_post_ID'] ?? 0 ) && ! is_wp_error( $approved ) && 'spam' !== $approved ) {
		$uid = (int) ( $data['user_id'] ?? ( $data['user_ID'] ?? 0 ) );
		if ( aei_com_puede( $uid ) ) {
			return 1;
		}
	}
	return $approved;
}, 20, 2 );

add_filter( 'comment_post_redirect', function ( $location, $comment ) {
	if ( $comment && AEI_COM === (int) $comment->comment_post_ID ) {
		return get_permalink( AEI_COM ) . '#comment-' . (int) $comment->comment_ID;
	}
	return $location;
}, 10, 2 );

// Enlace en el menú. Sin menú asignado, Kadence muestra las 5 primeras páginas por menu_order y título
// (display_fallback_menu). La página 329 tiene menu_order 100 para quedar fuera de esas 5 y no desplazar
// «Mi cuenta»; «Comunidad» se agrega al final solo para quien tiene acceso.
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || $q->is_main_query() || 'page' !== $q->get( 'post_type' ) || 5 !== (int) $q->get( 'posts_per_page' ) || 'menu_order title' !== $q->get( 'orderby' ) ) {
		return;
	}
	$fuera   = (array) $q->get( 'post__not_in' );
	$fuera[] = AEI_COM;
	$q->set( 'post__not_in', $fuera );
} );

add_filter( 'wp_page_menu', function ( $menu ) {
	if ( is_admin() || ! is_user_logged_in() || ! aei_com_puede( get_current_user_id() ) || false !== strpos( $menu, '/comunidad/' ) ) {
		return $menu;
	}
	$on = is_page( AEI_COM ) ? ' current_page_item current-menu-item' : '';
	$li = '<li class="menu-item page_item page-item-' . (int) AEI_COM . $on . '"><a href="' . esc_url( get_permalink( AEI_COM ) ) . '">Comunidad</a></li>';
	$p  = strrpos( $menu, '</ul>' );
	return false === $p ? $menu : substr_replace( $menu, $li . '</ul>', $p, 5 );
}, 20 );

add_filter( 'wp_list_pages', function ( $out ) {
	if ( is_admin() || ! is_user_logged_in() || ! aei_com_puede( get_current_user_id() ) || false !== strpos( $out, '/comunidad/' ) ) {
		return $out;
	}
	$on = is_page( AEI_COM ) ? ' current_page_item current-menu-item' : '';
	return $out . '<li class="menu-item page_item page-item-' . (int) AEI_COM . $on . '"><a href="' . esc_url( get_permalink( AEI_COM ) ) . '">Comunidad</a></li>';
}, 20 );

add_filter( 'wp_nav_menu_items', function ( $items, $args ) {
	if ( is_admin() || ! is_user_logged_in() || ! aei_com_puede( get_current_user_id() ) ) {
		return $items;
	}
	$loc = isset( $args->theme_location ) ? $args->theme_location : '';
	if ( ! in_array( $loc, array( 'primary', 'mobile' ), true ) || false !== strpos( $items, '/comunidad/' ) ) {
		return $items;
	}
	$on = is_page( AEI_COM ) ? ' current-menu-item' : '';
	return $items . '<li class="menu-item menu-item-aei-com' . $on . '"><a href="' . esc_url( get_permalink( AEI_COM ) ) . '">Comunidad</a></li>';
}, 20, 2 );

add_action( 'wp_head', function () {
	if ( ! is_page( AEI_COM ) ) {
		return;
	}
	echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Montserrat:wght@400;500;600&display=swap">';
	?>
<style id="aei-com-css">
body.aei-com{--i:#2A1622;--s:#5C4150;--m:#8A7280;--l:#E8DCE2;--l2:#F1E8EC;--p:#FAF7F8;--a:#AE1565;--a2:#8E0F52;background:var(--p) !important;background-image:none !important;}
body.aei-com .site,body.aei-com #wrapper,body.aei-com .wrap,body.aei-com .content-area,body.aei-com .site-main{background:transparent !important;background-image:none !important;}
body.aei-com .content-area::before,body.aei-com .content-area::after,body.aei-com .site-main::before,body.aei-com .entry-content-wrap::before{background:none !important;box-shadow:none !important;}
body.aei-com .entry-hero .entry-hero-container-inner{background:transparent !important;background-image:none !important;border:0 !important;border-radius:0 !important;box-shadow:none !important;min-height:0 !important;padding:0 !important;}
body.aei-com .entry-hero .entry-hero-container-inner::before,body.aei-com .entry-hero .entry-hero-container-inner::after,body.aei-com .entry-hero .hero-section-overlay{display:none !important;}
body.aei-com .entry-hero .hero-container{min-height:0 !important;padding:44px 24px 4px !important;}
body.aei-com .entry-hero .entry-header{max-width:760px;min-height:0 !important;margin:0 auto;display:block !important;text-align:left !important;}
body.aei-com .entry-title{font-family:'Cormorant Garamond',Georgia,serif !important;font-weight:500 !important;font-size:2.6rem !important;line-height:1.05 !important;letter-spacing:0 !important;color:var(--i) !important;text-shadow:none !important;margin:0 !important;}
body.aei-com .entry-hero .kadence-breadcrumbs{display:none !important;}
body.aei-com .entry.content-bg{background:transparent !important;box-shadow:none !important;border:0 !important;border-radius:0 !important;}
body.aei-com .entry-content-wrap{padding:16px 0 72px !important;}
body.aei-com .content-container.site-container{max-width:808px;}
#aei-com{font-family:'Montserrat',sans-serif;color:var(--i);font-size:15px;line-height:1.6;}
#aei-com .aei-sr{position:absolute !important;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;}
#aei-com .aei-com-intro{margin:0 0 22px;color:var(--s);}
#aei-com .aei-com-nuevo{background:#fff;border:1px solid var(--l);padding:20px;margin:0 0 28px;}
#aei-com .aei-com-form{display:flex;flex-direction:column;gap:8px;margin:0;}
#aei-com .aei-com-lbl{font-size:11px;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:var(--m);}
#aei-com .aei-com-in{width:100%;box-sizing:border-box;border:1px solid var(--l) !important;border-radius:0 !important;background:#fff !important;padding:12px 14px !important;font:inherit !important;color:var(--i) !important;box-shadow:none !important;resize:vertical;}
#aei-com .aei-com-in:focus{outline:none;border-color:var(--a) !important;}
#aei-com .aei-com-btn{align-self:flex-start;display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 26px;margin-top:4px;border:1px solid var(--a);border-radius:0;background:var(--a);color:#fff !important;font:600 13px/1 'Montserrat',sans-serif;letter-spacing:.08em;text-transform:uppercase;text-decoration:none !important;cursor:pointer;box-shadow:none;}
#aei-com .aei-com-btn:hover{background:var(--a2);border-color:var(--a2);}
#aei-com .aei-com-btn:focus-visible{outline:2px solid var(--i);outline-offset:3px;}
#aei-com .aei-com-btn[disabled]{opacity:.6;cursor:default;}
#aei-com .aei-com-vacio{color:var(--m);padding:24px 0;border-top:1px solid var(--l);margin:0;}
#aei-com .aei-hilo{background:#fff;border:1px solid var(--l);padding:20px 20px 14px;margin:0 0 14px;}
#aei-com .aei-msg{display:flex;gap:14px;align-items:flex-start;}
#aei-com .aei-av{flex:none;width:38px;height:38px;display:flex;align-items:center;justify-content:center;background:var(--l2);color:var(--a);font:600 15px/1 'Montserrat',sans-serif;}
#aei-com .es-leidy>.aei-av{background:var(--a);color:#fff;}
#aei-com .aei-msg-cuerpo{flex:1;min-width:0;}
#aei-com .aei-msg-cab{margin:0 0 4px;display:flex;flex-wrap:wrap;align-items:baseline;gap:4px 10px;font-size:13px;}
#aei-com .aei-msg-cab b{font-size:14px;font-weight:600;color:var(--i);}
#aei-com .aei-tag{font-size:10px;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:var(--a);}
#aei-com .aei-cuando{color:var(--m);}
#aei-com .aei-del{margin-left:auto;color:var(--m) !important;font-size:12px;text-decoration:underline !important;}
#aei-com .aei-del:hover{color:#B3261E !important;}
#aei-com .aei-msg-txt{color:var(--i);overflow-wrap:anywhere;}
#aei-com .aei-msg-txt p{margin:0 0 8px;}
#aei-com .aei-msg-txt a{color:var(--a);}
#aei-com .aei-resps{margin:14px 0 0 52px;padding-left:16px;border-left:1px solid var(--l);display:flex;flex-direction:column;gap:14px;}
#aei-com .es-resp .aei-av{width:30px;height:30px;font-size:13px;}
#aei-com .aei-responder{margin:10px 0 0 52px;}
#aei-com .aei-responder summary{display:inline-block;cursor:pointer;list-style:none;font-size:13px;font-weight:600;color:var(--a);padding:4px 0;}
#aei-com .aei-responder summary::-webkit-details-marker{display:none;}
#aei-com .aei-responder[open] summary{margin-bottom:8px;}
#aei-com .aei-com-cerrada{background:#fff;border:1px solid var(--l);padding:28px;display:flex;flex-direction:column;gap:14px;align-items:flex-start;}
#aei-com .aei-com-cerrada p{margin:0;}
@media (max-width:600px){
body.aei-com .entry-hero .hero-container{padding:32px 16px 4px !important;}
body.aei-com .entry-title{font-size:2.1rem !important;}
#aei-com .aei-com-nuevo,#aei-com .aei-hilo{padding:16px;}
#aei-com .aei-resps{margin-left:12px;padding-left:12px;}
#aei-com .aei-responder{margin-left:0;}
}
</style>
<script>
document.addEventListener('submit',function(e){
	var f=e.target;
	if(!f.classList||!f.classList.contains('aei-com-form')) return;
	var b=f.querySelector('.aei-com-btn');
	if(b){ setTimeout(function(){ b.disabled=true; },0); }
});
</script>
	<?php
}, 6 );
