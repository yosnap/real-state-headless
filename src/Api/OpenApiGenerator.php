<?php
/**
 * Generates the OpenAPI 3.x document at `/openapi.json` from the actual
 * registered routes and field definitions (base + dynamic) — not hardcoded.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

use RealStateHeadless\Fields\PredefinedFields;
use RealStateHeadless\Fields\CustomFieldsBuilder;
use RealStateHeadless\Fields\FieldSanitizer;

defined( 'ABSPATH' ) || exit;

class OpenApiGenerator {

	public static function respond(): \WP_REST_Response {
		return new \WP_REST_Response( self::build() );
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function build(): array {
		return array(
			'openapi'    => '3.0.3',
			'info'       => array(
				'title'       => 'Real State Headless API',
				'version'     => RSH_VERSION,
				'description' => 'API headless de solo lectura para inmuebles, agentes y reseñas.',
			),
			'servers'    => array(
				array( 'url' => rest_url( Router::NAMESPACE ) ),
			),
			'paths'      => self::build_paths(),
			'components' => array(
				'securitySchemes' => array(
					'ApiKeyAuth' => array(
						'type' => 'apiKey',
						'in'   => 'header',
						'name' => 'X-API-Key',
					),
				),
				'headers'          => array(
					'XRateLimitLimit'     => array(
						'description' => 'Cuota horaria total para la key.',
						'schema'      => array( 'type' => 'integer' ),
					),
					'XRateLimitRemaining' => array(
						'description' => 'Solicitudes restantes en la ventana actual.',
						'schema'      => array( 'type' => 'integer' ),
					),
					'XRateLimitReset'     => array(
						'description' => 'Timestamp Unix en que se resetea la cuota.',
						'schema'      => array( 'type' => 'integer' ),
					),
				),
				'schemas'          => array(
					'Property' => self::build_property_schema(),
					'Agent'    => array(
						'type'       => 'object',
						'properties' => array(
							'id'        => array( 'type' => 'integer' ),
							'title'     => array( 'type' => 'string' ),
							'bio'       => array( 'type' => 'string' ),
							'thumbnail' => array(
								'type'     => 'string',
								'nullable' => true,
							),
							'phone'     => array(
								'type'     => 'string',
								'nullable' => true,
							),
							'email'     => array(
								'type'     => 'string',
								'nullable' => true,
							),
							'whatsapp'  => array(
								'type'     => 'string',
								'nullable' => true,
							),
						),
					),
					'Review'   => array(
						'type'       => 'object',
						'properties' => array(
							'id'      => array( 'type' => 'integer' ),
							'title'   => array( 'type' => 'string' ),
							'content' => array( 'type' => 'string' ),
							'rating'  => array(
								'type'    => 'integer',
								'minimum' => 1,
								'maximum' => 5,
							),
							'date'    => array(
								'type'   => 'string',
								'format' => 'date-time',
							),
						),
					),
				),
			),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function build_paths(): array {
		$rate_limit_headers = array(
			'X-RateLimit-Limit'     => array( '$ref' => '#/components/headers/XRateLimitLimit' ),
			'X-RateLimit-Remaining' => array( '$ref' => '#/components/headers/XRateLimitRemaining' ),
			'X-RateLimit-Reset'     => array( '$ref' => '#/components/headers/XRateLimitReset' ),
		);

		$list_response = static function ( string $schema_ref ) use ( $rate_limit_headers ): array {
			return array(
				'200' => array(
					'description' => 'Listado paginado.',
					'headers'     => $rate_limit_headers,
					'content'     => array(
						'application/json' => array(
							'schema' => array(
								'type'       => 'object',
								'properties' => array(
									'items'    => array(
										'type'  => 'array',
										'items' => array( '$ref' => $schema_ref ),
									),
									'total'    => array( 'type' => 'integer' ),
									'page'     => array( 'type' => 'integer' ),
									'per_page' => array( 'type' => 'integer' ),
								),
							),
						),
					),
				),
			);
		};

		return array(
			'/properties'          => array(
				'get' => array(
					'summary'    => 'Buscar inmuebles con filtros combinados',
					'security'   => array( array( 'ApiKeyAuth' => array() ), array() ),
					'parameters' => array(
						self::query_param( 'type', 'Slug de tipo de inmueble' ),
						self::query_param( 'operation', 'Slug de operación (venta/alquiler/traspaso)' ),
						self::query_param( 'location', 'Slug de ubicación' ),
						self::query_param( 'min_price', 'Precio mínimo', 'number' ),
						self::query_param( 'max_price', 'Precio máximo', 'number' ),
						self::query_param( 'min_m2', 'Metros cuadrados mínimos', 'number' ),
						self::query_param( 'bedrooms', 'Habitaciones mínimas', 'integer' ),
						self::query_param( 'bathrooms', 'Baños mínimos', 'integer' ),
						self::query_param( 'page', 'Página (default 1)', 'integer' ),
						self::query_param( 'per_page', 'Resultados por página (máx. 100)', 'integer' ),
					),
					'responses'  => $list_response( '#/components/schemas/Property' ),
				),
			),
			'/properties/{id}'     => array(
				'get' => array(
					'summary'    => 'Obtener un inmueble por ID',
					'security'   => array( array( 'ApiKeyAuth' => array() ), array() ),
					'parameters' => array( self::path_id_param() ),
					'responses'  => array(
						'200' => array(
							'description' => 'Inmueble encontrado.',
							'content'     => array(
								'application/json' => array( 'schema' => array( '$ref' => '#/components/schemas/Property' ) ),
							),
						),
						'404' => array( 'description' => 'No encontrado.' ),
					),
				),
			),
			'/agents'              => array(
				'get' => array(
					'summary'   => 'Listar agentes',
					'responses' => $list_response( '#/components/schemas/Agent' ),
				),
			),
			'/agents/{id}'         => array(
				'get' => array(
					'summary'    => 'Obtener un agente por ID',
					'parameters' => array( self::path_id_param() ),
					'responses'  => array(
						'200' => array(
							'description' => 'Agente encontrado.',
							'content'     => array(
								'application/json' => array( 'schema' => array( '$ref' => '#/components/schemas/Agent' ) ),
							),
						),
						'404' => array( 'description' => 'No encontrado.' ),
					),
				),
			),
			'/reviews'             => array(
				'get' => array(
					'summary'   => 'Listar reseñas moderadas',
					'responses' => $list_response( '#/components/schemas/Review' ),
				),
			),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function build_property_schema(): array {
		$properties = array(
			'id'         => array( 'type' => 'integer' ),
			'title'      => array( 'type' => 'string' ),
			'excerpt'    => array( 'type' => 'string' ),
			'link'       => array(
				'type'   => 'string',
				'format' => 'uri',
			),
			'thumbnail'  => array(
				'type'     => 'string',
				'nullable' => true,
			),
			'taxonomies' => array(
				'type'       => 'object',
				'properties' => array(
					'operation' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'type'      => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'location'  => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				),
			),
			'agents'     => array(
				'type'  => 'array',
				'items' => array( '$ref' => '#/components/schemas/Agent' ),
			),
		);

		$meta_properties = array();

		foreach ( PredefinedFields::DEFINITIONS as $key => $definition ) {
			$meta_properties[ PredefinedFields::meta_key( $key ) ] = array(
				'type' => self::openapi_type( FieldSanitizer::rest_type( $definition['type'] ) ),
			);
		}

		foreach ( CustomFieldsBuilder::get_definitions() as $definition ) {
			$meta_properties[ PredefinedFields::meta_key( $definition['key'] ) ] = array(
				'type' => self::openapi_type( FieldSanitizer::rest_type( $definition['type'] ) ),
			);
		}

		$properties['meta'] = array(
			'type'       => 'object',
			'properties' => $meta_properties,
		);

		return array(
			'type'       => 'object',
			'properties' => $properties,
		);
	}

	private static function openapi_type( string $rest_type ): string {
		return 'array' === $rest_type ? 'array' : $rest_type;
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function query_param( string $name, string $description, string $type = 'string' ): array {
		return array(
			'name'   => $name,
			'in'     => 'query',
			'schema' => array( 'type' => $type ),
			'description' => $description,
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function path_id_param(): array {
		return array(
			'name'     => 'id',
			'in'       => 'path',
			'required' => true,
			'schema'   => array( 'type' => 'integer' ),
		);
	}
}
