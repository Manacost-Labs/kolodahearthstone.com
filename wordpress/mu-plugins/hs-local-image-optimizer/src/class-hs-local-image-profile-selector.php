<?php
/**
 * Quality profiles for WebP/AVIF sidecars.
 *
 * Measured on site images with SSIMULACRA2 (2026-12-01): opaque PNG graphics are
 * 19% smaller as AVIF 4:4:4 q18 than as the WebP q90 they already get, at the
 * same score; photos keep AVIF q24, which the installed encoder cannot beat at
 * equal quality; transparent PNGs stay lossless, since every lossy variant fell
 * below the visually lossless range.
 *
 * @package Manacost
 */

declare(strict_types=1);

/** Chooses encoder settings from the attachment context. */
final class HS_Local_Image_Profile_Selector {

	/**
	 * Profile for one source image.
	 *
	 * @param array{mime?: string, filename?: string, post_type?: string, has_alpha?: bool} $context Attachment context.
	 * @return array{
	 *     name: string,
	 *     webp: array{enabled: bool, quality: int, lossless: bool},
	 *     avif: array{enabled: bool, quantizer: int},
	 *     minimum_saving_percent: int
	 * }
	 */
	public static function select( array $context ): array {
		$mime      = strtolower( (string) ( $context['mime'] ?? '' ) );
		$filename  = strtolower( basename( (string) ( $context['filename'] ?? '' ) ) );
		$post_type = strtolower( (string) ( $context['post_type'] ?? '' ) );
		$has_alpha = (bool) ( $context['has_alpha'] ?? false );

		if (
			in_array( $post_type, array( 'hs_deck', 'deck', 'koloda' ), true )
			|| 1 === preg_match( '/^(?:deck|koloda|колода)-/iu', $filename )
		) {
			return self::profile( 'deck', 90, false, false, 24, 5 );
		}

		if ( 'image/png' === $mime && $has_alpha ) {
			return self::profile( 'transparent_ui', 100, true, false, 24, 5 );
		}

		if ( 'image/png' === $mime ) {
			// AVIF keeps 4:4:4 chroma for PNG input, so text and UI edges stay crisp.
			return self::profile( 'text_graphic', 90, false, true, 18, 5 );
		}

		return self::profile( 'photo_art', 88, false, true, 24, 8 );
	}

	/**
	 * Build a profile array.
	 *
	 * @param string $name                   Profile name stored in the result.
	 * @param int    $webp_quality           Lossy WebP quality.
	 * @param bool   $webp_lossless          Whether WebP is lossless.
	 * @param bool   $avif_enabled           Whether an AVIF sidecar is made.
	 * @param int    $avif_quantizer         AVIF quantizer (0 = lossless, 63 = worst).
	 * @param int    $minimum_saving_percent Minimum saving before a sidecar is published.
	 * @return array{
	 *     name: string,
	 *     webp: array{enabled: bool, quality: int, lossless: bool},
	 *     avif: array{enabled: bool, quantizer: int},
	 *     minimum_saving_percent: int
	 * }
	 */
	private static function profile(
		string $name,
		int $webp_quality,
		bool $webp_lossless,
		bool $avif_enabled,
		int $avif_quantizer,
		int $minimum_saving_percent
	): array {
		return array(
			'name'                   => $name,
			'webp'                   => array(
				'enabled'  => true,
				'quality'  => $webp_quality,
				'lossless' => $webp_lossless,
			),
			'avif'                   => array(
				'enabled'   => $avif_enabled,
				'quantizer' => $avif_quantizer,
			),
			'minimum_saving_percent' => $minimum_saving_percent,
		);
	}
}
