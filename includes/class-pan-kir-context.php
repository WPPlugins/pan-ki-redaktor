<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Pan_Kir_Context {

	/**
	 * @return array{post_id:int,title:string,category:string,tags:string,keywords:string,has_title:bool}|null
	 */
	public static function get_context_for_post( int $post_id, string $keywords = '' ): ?array {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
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
			'title'     => $post->post_title,
			'category'  => $category,
			'tags'      => $tags,
			'keywords'  => trim( $keywords ),
			'has_title' => '' !== trim( $post->post_title ),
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

		$tone_map = array(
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
		$parts[] = 'Gib ausschließlich fertiges HTML für den Beitragsinhalt zurück (Absätze in <p>, ggf. <h2>/<h3> für Zwischenüberschriften) — niemals in einen Markdown-Codeblock verpackt, keine ``` -Zeichen, kein Vor- oder Nachwort.';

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
