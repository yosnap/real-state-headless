<?php
/**
 * Deterministic demo fixtures (Spanish). Same index always produces the
 * same data, so re-running the installer is naturally idempotent when
 * paired with `_external_id`.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Installer;

defined( 'ABSPATH' ) || exit;

class DemoDataFactory {

	public const AGENT_COUNT    = 5;
	public const PROPERTY_COUNT = 12;
	public const REVIEW_COUNT   = 8;

	private const FIRST_NAMES = array( 'Lucía', 'Martín', 'Sofía', 'Diego', 'Valentina' );
	private const LAST_NAMES  = array( 'García', 'Fernández', 'López', 'Martínez', 'Rodríguez' );

	private const LOCATIONS = array(
		array(
			'country'      => 'España',
			'region'       => 'Madrid',
			'city'         => 'Madrid',
			'neighborhood' => 'Salamanca',
		),
		array(
			'country'      => 'España',
			'region'       => 'Cataluña',
			'city'         => 'Barcelona',
			'neighborhood' => 'Eixample',
		),
		array(
			'country'      => 'España',
			'region'       => 'Andalucía',
			'city'         => 'Sevilla',
			'neighborhood' => 'Triana',
		),
	);

	private const PROPERTY_TYPES = array(
		array(
			'slug'     => 'piso',
			'label'    => 'Piso',
			'unsplash' => 'modern apartment interior',
		),
		array(
			'slug'     => 'chalet',
			'label'    => 'Chalet',
			'unsplash' => 'modern house exterior',
		),
		array(
			'slug'     => 'solar',
			'label'    => 'Solar',
			'unsplash' => 'land for sale',
		),
		array(
			'slug'     => 'edificio',
			'label'    => 'Edificio',
			'unsplash' => 'office building facade',
		),
	);

	private const OPERATIONS = array(
		array(
			'slug'  => 'venta',
			'label' => 'Venta',
		),
		array(
			'slug'  => 'alquiler',
			'label' => 'Alquiler',
		),
	);

	private const ENERGY_RATINGS = array( 'A', 'B', 'C', 'D', 'E' );

	/**
	 * @return array<int, array{name:string,bio:string,unsplash_query:string}>
	 */
	public static function agents( int $count = self::AGENT_COUNT ): array {
		$agents = array();

		for ( $i = 0; $i < $count; $i++ ) {
			$first = self::FIRST_NAMES[ $i % count( self::FIRST_NAMES ) ];
			$last  = self::LAST_NAMES[ ( $i + 1 ) % count( self::LAST_NAMES ) ];

			$agents[] = array(
				'name'           => "{$first} {$last}",
				'bio'            => "Agente inmobiliario/a con experiencia en el mercado local. Especialista en atención personalizada y cierre de operaciones.",
				'unsplash_query' => 'professional portrait',
			);
		}

		return $agents;
	}

	/**
	 * @return array<int, array<string,mixed>>
	 */
	public static function properties( int $count = self::PROPERTY_COUNT ): array {
		$properties = array();

		for ( $i = 0; $i < $count; $i++ ) {
			$location  = self::LOCATIONS[ $i % count( self::LOCATIONS ) ];
			$type      = self::PROPERTY_TYPES[ $i % count( self::PROPERTY_TYPES ) ];
			$operation = self::OPERATIONS[ $i % count( self::OPERATIONS ) ];

			$m2      = 45 + ( $i * 13 ) % 200;
			$precio  = ( 'alquiler' === $operation['slug'] ) ? 600 + ( $i * 75 ) % 2000 : 90000 + ( $i * 15000 ) % 450000;

			$properties[] = array(
				'title'                  => sprintf( '%s en %s, %s', $type['label'], $location['neighborhood'], $location['city'] ),
				'description'            => sprintf(
					'%s de %d m² en el barrio de %s (%s). Ideal para quienes buscan %s en una zona bien conectada.',
					$type['label'],
					$m2,
					$location['neighborhood'],
					$location['city'],
					'alquiler' === $operation['slug'] ? 'alquilar' : 'comprar'
				),
				'excerpt'                => sprintf( '%s en %s', $type['label'], $location['neighborhood'] ),
				'precio'                 => $precio,
				'm2'                     => $m2,
				'habitaciones'           => 1 + ( $i % 4 ),
				'banos'                  => 1 + ( $i % 2 ),
				'certificado_energetico' => self::ENERGY_RATINGS[ $i % count( self::ENERGY_RATINGS ) ],
				'lat'                    => 40.0 + ( $i * 0.07 ),
				'lng'                    => -3.7 + ( $i * 0.05 ),
				'location'               => $location,
				'type'                   => $type,
				'operation'              => $operation,
				'unsplash_query'         => $type['unsplash'],
			);
		}

		return $properties;
	}

	/**
	 * @return array<int, array{author:string,message:string,rating:int}>
	 */
	public static function reviews( int $count = self::REVIEW_COUNT ): array {
		$messages = array(
			'Excelente atención de principio a fin, muy recomendable.',
			'El proceso fue rápido y transparente. Muy conformes con el resultado.',
			'Buena comunicación, aunque tardaron un poco en responder al inicio.',
			'Nos ayudaron a encontrar exactamente lo que buscábamos.',
			'Profesionales y atentos durante toda la operación.',
		);

		$reviews = array();

		for ( $i = 0; $i < $count; $i++ ) {
			$first = self::FIRST_NAMES[ ( $i + 2 ) % count( self::FIRST_NAMES ) ];
			$last  = self::LAST_NAMES[ $i % count( self::LAST_NAMES ) ];

			$reviews[] = array(
				'author'  => "{$first} {$last}",
				'message' => $messages[ $i % count( $messages ) ],
				'rating'  => 3 + ( $i % 3 ),
			);
		}

		return $reviews;
	}
}
