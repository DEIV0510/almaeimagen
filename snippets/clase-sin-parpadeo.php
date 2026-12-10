<?php
/*
 * Snippet "Clase sin parpadeo" (Code Snippets, front-end).
 * "Diseño de clase" (#15) arma su página por JS al terminar de cargar (DOMContentLoaded) y recién ahí oculta la
 * interfaz de Tutor (body.aei-clase-ready). Mientras tanto se veía el diseño de Tutor un momento.
 * Esto oculta desde el head el área nativa hasta que el diseño propio está listo. Si el diseño propio falla,
 * el área nativa aparece sola a los 4 s, así la clase nunca queda en blanco.
 */
add_action( 'wp_head', function () {
	if ( ! is_singular( 'lesson' ) ) {
		return;
	}
	echo '<style id="aei-clase-sin-parpadeo">@keyframes aei-clase-ver{to{visibility:visible}}body.single-lesson:not(.aei-clase-ready) .tutor-learning-area{visibility:hidden;animation:aei-clase-ver 0s linear 4s forwards}</style>';
}, 999 );
