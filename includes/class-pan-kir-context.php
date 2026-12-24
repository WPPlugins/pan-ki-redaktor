<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Pan_Kir_Context {

	/**
	 * @return array{post_id:int,title:string,category:string,tags:string,keywords:string,has_title:bool}|null
	 */
	public static function get_context_for_post( int $post_id, string $keywords = '', ?string $editor_title = null ): ?array {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}

		// Titel: aktueller Titel aus dem Editor, sonst der gespeicherte. WordPress legt neue
		// Beiträge als "Auto Draft" ("Automatischer Entwurf") an — das ist kein echter Titel.
		$title = null !== $editor_title ? trim( $editor_title ) : trim( $post->post_title );
		if ( 'auto-draft' === $post->post_status && null === $editor_title ) {
			$title = '';
		}
		if ( in_array( $title, array( 'Auto Draft', __( 'Auto Draft' ), 'Automatischer Entwurf' ), true ) ) { // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- WordPress-Core-Text.
			$title = '';
		}

		$category = '';
		if ( 'post' === $post->post_type ) {
			$cats = get_the_category( $post_id );
			if ( ! empty( $cats ) ) {
				$category = $cats[0]->name;
			}
		}

		$tags = '';
		if ( 'post' === $post->post_type ) {
			$tag_objs = get_the_tags( $post_id );
			if ( ! empty( $tag_objs ) ) {
				$tags = implode( ', ', wp_list_pluck( $tag_objs, 'name' ) );
			}
		}

		return array(
			'post_id'   => $post_id,
			'title'     => $title,
			'category'  => $category,
			'tags'      => $tags,
			'keywords'  => trim( $keywords ),
			'has_title' => '' !== $title,
		);
	}

	/**
	 * Baut den eigentlichen Prompt-Text für den WordPress-AI-Client.
	 * Liefert bei fehlendem Titel zusätzlich einen Titelvorschlag im
	 * Format "TITEL: ...\n\n<Inhalt>" — siehe extract_title_suggestion().
	 */
	public static function build_prompt( array $context, string $tone = 'sachlich', string $length = 'mittel' ): string {
		$parts = array();

		$parts[] = 'Schreibe einen WordPress-Beitragstext auf Deutsch.';

		if ( '' !== $context['title'] ) {
			$parts[] = 'Titel: ' . $context['title'];
		} else {
			$parts[] = 'Es gibt noch keinen Titel. Liefere zuerst einen passenden Titelvorschlag, exakt im Format "TITEL: <Vorschlag>" als erste Zeile, danach eine Leerzeile, danach den eigentlichen Beitragstext.';
		}

		if ( '' !== $context['category'] ) {
			$parts[] = 'Kategorie: ' . $context['category'];
		}
		if ( '' !== $context['tags'] ) {
			$parts[] = 'Schlagwörter: ' . $context['tags'];
		}
		if ( '' !== $context['keywords'] ) {
			$parts[] = 'Stichpunkte / Kontext vom Nutzer: ' . $context['keywords'];
		}

		$tone_map   = array(
			'sachlich'      => 'sachlich und informativ',
			'emotional'     => 'emotional und persönlich',
			'technisch'     => 'technisch und präzise',
			'verkaufsstark' => 'verkaufsstark und überzeugend',
		);
		$length_map = array(
			'kurz'   => 'kurz (ca. 150-250 Wörter)',
			'mittel' => 'mittel (ca. 300-500 Wörter)',
			'lang'   => 'ausführlich (ca. 600-900 Wörter)',
		);

		$parts[] = 'Tonalität: ' . ( $tone_map[ $tone ] ?? $tone_map['sachlich'] );
		$parts[] = 'Länge: ' . ( $length_map[ $length ] ?? $length_map['mittel'] );
		$parts[] = 'Gib ausschließlich fertiges HTML für den Beitragsinhalt zurück: nur <p>, <h2>, <h3>, <ul>, <ol>, <li>, <strong>, <em>. Kein <h1>, kein <div>, <article>, <header> oder <section>, keine class- oder id-Attribute, keine Titelzeile im Text, kein Markdown (keine ** und keine #) — niemals in einen Markdown-Codeblock verpackt, keine ``` -Zeichen, kein Vor- oder Nachwort.';

		return implode( "\n", $parts );
	}

	/**
	 * Defensive Bereinigung, falls die KI die Antwort trotz Anweisung in
	 * einen Markdown-Codeblock verpackt (live beobachtet, anbieterunabhängig).
	 */
	public static function strip_markdown_code_fence( string $text ): string {
		if ( preg_match( '/^```[a-zA-Z]*\s*\n(.*)\n```\s*$/s', trim( $text ), $m ) ) {
			return trim( $m[1] );
		}
		return $text;
	}

	/**
	 * Manche Modelle antworten trotz Vorgabe in Markdown (**fett**, ### Überschrift, - Liste).
	 * Das wird hier in einfaches HTML umgewandelt, damit Gutenberg echte Blöcke bildet.
	 */
	public static function markdown_to_html( string $text ): string {
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		// Zeilenumbrüche vor Überschriften und Listenpunkten herstellen, falls sie fehlen.
		$text = (string) preg_replace( '/\s+(#{1,4})\s+(?=\S)/', "\n\n$1 ", $text );
		$text = (string) preg_replace( '/(?<=[\.\!\?:])\s+-\s+(?=\*\*|\p{Lu})/u', "\n- ", $text );

		$inline = static function ( string $s ): string {
			$s = (string) preg_replace( '/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $s );
			return (string) preg_replace( '/(?<!\*)\*(?![\s\*])(.+?)(?<![\s\*])\*(?!\*)/s', '<em>$1</em>', $s );
		};

		$html    = '';
		$para    = array();
		$in_list = '';
		$flush   = static function () use ( &$html, &$para, &$in_list ) {
			if ( $para ) {
				$html .= '<p>' . implode( ' ', $para ) . '</p>';
				$para  = array();
			}
			if ( '' !== $in_list ) {
				$html   .= '</' . $in_list . '>';
				$in_list = '';
			}
		};

		foreach ( explode( "\n", $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				$flush();
			} elseif ( preg_match( '/^([-*_])\\1{2,}$/', $line ) ) {
				$flush();
			} elseif ( preg_match( '/^(#{1,6})\s+(.*)$/', $line, $m ) ) {
				$flush();
				$level = min( 3, strlen( $m[1] ) );
				$rest  = '';
				// Fehlen die Zeilenumbrüche, steht hinter der fetten Überschrift gleich der Fließtext.
				if ( preg_match( '/^\*\*(.+?)\*\*\s+(\S.*)$/', $m[2], $mm ) ) {
					$m[2] = $mm[1];
					$rest = $mm[2];
				}
				$html .= '<h' . $level . '>' . $inline( $m[2] ) . '</h' . $level . '>';
				if ( '' !== $rest ) {
					$para[] = $inline( $rest );
				}
			} elseif ( preg_match( '/^(?:[-*•]|\d+[\.\)])\s+(.*)$/u', $line, $m ) ) {
				$type = preg_match( '/^\d/', $line ) ? 'ol' : 'ul';
				if ( $para ) {
					$html .= '<p>' . implode( ' ', $para ) . '</p>';
					$para  = array();
				}
				if ( $in_list !== $type ) {
					if ( '' !== $in_list ) {
						$html .= '</' . $in_list . '>';
					}
					$html   .= '<' . $type . '>';
					$in_list = $type;
				}
				$html .= '<li>' . $inline( $m[1] ) . '</li>';
			} else {
				if ( '' !== $in_list ) {
					$html   .= '</' . $in_list . '>';
					$in_list = '';
				}
				$para[] = $inline( $line );
			}
		}
		$flush();
		return $html;
	}

	/**
	 * Entfernt Markdown-/HTML-Reste aus einem Titelvorschlag.
	 */
	public static function clean_title( string $title ): string {
		$title = wp_strip_all_tags( $title );
		return trim( $title, " \t\n\r\0\x0B*#`\"'„“" );
	}

	/**
	 * Bereinigt die KI-Antwort: entfernt Wrapper wie <div>/<article>/<header>,
	 * Klassen und IDs und erlaubt nur einfache Beitrags-Tags. Eine <h1> wird
	 * nicht in den Text übernommen, sondern als Titelkandidat zurückgegeben.
	 *
	 * @return array{content:string,h1:string}
	 */
	public static function clean_html( string $html ): array {
		// Markdown-Trennlinien (---, ***, ___) auf eigener Zeile entfernen.
		$html = (string) preg_replace( '/^[ \t]*([-*_])\\1{2,}[ \t]*$/m', '', $html );
		if ( ! preg_match( '#<(p|h[1-6]|ul|ol|li)\\b#i', $html ) ) {
			$html = self::markdown_to_html( $html );
		}
		$h1 = '';
		if ( preg_match( '#<h1\b[^>]*>(.*?)</h1>#is', $html, $m ) ) {
			$h1   = trim( wp_strip_all_tags( $m[1] ) );
			$html = preg_replace( '#<h1\b[^>]*>.*?</h1>#is', '', $html, 1 );
		}
		$html = preg_replace( '#</?(div|article|header|footer|section|main|aside|nav|figure|span|body|html)\b[^>]*>#i', '', $html );
		$html = wp_kses(
			$html,
			array(
				'p'          => array(),
				'h2'         => array(),
				'h3'         => array(),
				'h4'         => array(),
				'ul'         => array(),
				'ol'         => array(),
				'li'         => array(),
				'strong'     => array(),
				'em'         => array(),
				'br'         => array(),
				'blockquote' => array(),
				'a'          => array( 'href' => array() ),
			)
		);
		return array(
			'content' => trim( $html ),
			'h1'      => $h1,
		);
	}

	/**
	 * Trennt einen optionalen Titelvorschlag ("TITEL: ...") von der
	 * eigentlichen Antwort.
	 *
	 * @return array{title:string,content:string}
	 */
	public static function extract_title_suggestion( string $text ): array {
		if ( preg_match( '/^TITEL:\s*(.+?)\n\n(.*)$/s', trim( $text ), $m ) ) {
			return array(
				'title'   => trim( $m[1] ),
				'content' => trim( $m[2] ),
			);
		}
		return array(
			'title'   => '',
			'content' => $text,
		);
	}
}
