<?php

namespace Sublium_WCS\Includes\Abstracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Logger;

abstract class database {
	public $wpdb;
	protected $table;
	protected $charset_collate;
	public static $baseUnslash = 'wp_unslash';
	// Valid operators for conditions DIRECTQUERY for direct query
	protected $valid_operators = array(
		'=',
		'!=',
		'>',
		'<',
		'>=',
		'<=',
		'LIKE',
		'NOT LIKE',
		'IN',
		'NOT IN',
		'BETWEEN',
		'NOT BETWEEN',
		'DIRECTQUERY',
	);

	public function __construct() {
		global $wpdb;
		$this->charset_collate = $wpdb->get_charset_collate();
		$this->table           = $this->get_table_name();
	}

	abstract protected function get_table_name();

	/**
	 * Create table if not exists
	 *
	 * @param $schema
	 *
	 * @return void
	 */
	public function create_db_table( $schema ) {
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		dbDelta( $schema );
	}


	public function create( $data ) {
		global $wpdb;
		$data    = $this->map_data_types( $data );
		$formats = $this->get_formats( $data );
		$result  = $wpdb->insert( $this->table, $data, $formats );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

		return $result ? $wpdb->insert_id : null;
	}

	abstract protected function map_data_types( $data, $is_update = false );

	abstract protected function get_field_types();

	public function get_formats( $data = array() ) {
		$formats     = array();
		$field_types = $this->get_field_types();
		foreach ( $data as $key => $value ) {
			if ( isset( $field_types[ $key ] ) ) {
				$formats[] = $field_types[ $key ];
			}
		}

		return $formats;
	}

	/**
	 * Prepare where clause based on conditions
	 *
	 * @param array  $conditions Array of conditions with optional operators
	 * @param string $prefix Prefix for the column
	 *
	 * @return array [string $where_clause, array $prepared_values]
	 */
	protected function prepare_where_clause( $conditions, $prefix = '' ) {
		if ( empty( $conditions ) || ! is_array( $conditions ) ) {
			return array();
		}

		global $wpdb;
		$where_clauses = array();

		foreach ( $conditions as $key => $condition ) {

			if ( ! empty( $prefix ) ) {
				$key = $prefix . '.' . $key;
			}
			// Escape the column name properly
			$escaped_key = esc_sql( $key );
			// Handle legacy format where condition is just the value
			if ( ! is_array( $condition ) ) {
				$where_clauses[] = $wpdb->prepare( esc_sql( $escaped_key ) . ' = %s', esc_sql( $condition ) );
				continue;
			}

			// New format: ['column' => ['operator' => 'value']]
			$operator = isset( $condition['operator'] ) ? strtoupper( $condition['operator'] ) : '=';
			$value    = isset( $condition['value'] ) ? $condition['value'] : null;
			if ( ! in_array( $operator, $this->valid_operators ) ) {
				continue;
			}

			switch ( $operator ) {
				case 'IN':
				case 'NOT IN':
					if ( is_array( $value ) ) {
						$where_clauses[] = $wpdb->prepare( '`' . esc_sql( $escaped_key ) . '` ' . esc_sql( $operator ) . ' (' . implode( ',', array_fill( 0, count( $value ), '%s' ) ) . ')', esc_sql( $value ) );
					}
					break;

				case 'BETWEEN':
				case 'NOT BETWEEN':
					if ( is_array( $value ) && count( $value ) === 2 ) {
						$where_clauses[] = $wpdb->prepare( '`' . esc_sql( $escaped_key ) . '` ' . esc_sql( $operator ) . ' %s AND %s', esc_sql( $value[0] ), esc_sql( $value[1] ) );
					}
					break;
				case 'DIRECTQUERY':
					$where_clauses[] = $value;
					break;
				default:
					$where_clauses[] = $wpdb->prepare( '`' . esc_sql( $escaped_key ) . '` ' . $operator . ' %s', esc_sql( $value ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
					break;
			}
		}

		return $where_clauses;
	}

	public function read( $conditions = array(), $limit = 10, $offset = 0, $orderby = null, $order = 'DESC', $columns = '*', $groupby = null ) {
		global $wpdb;
		// strip /n like characters from columns data and make a simple string
		if ( $columns !== '*' ) {
			$columns = str_replace( array( "\n", "\r", "\t" ), '', $columns );
		}

		$query = esc_sql( "SELECT $columns FROM {$this->table}" );
		if ( ! empty( $conditions ) ) {
			$where_clause = $this->prepare_where_clause( $conditions );
			if ( ! empty( $where_clause ) ) {
				$query      .= ( ' WHERE ' ) . implode( ' AND ', array_map( 'esc_sql', $where_clause ) );
				$baseUnslash = esc_sql( self::$baseUnslash );
				$query       = $baseUnslash( $query );
			}
		}

		if ( $groupby ) {
			$query .= ' GROUP BY ' . esc_sql( $groupby );
		}

		if ( $orderby ) {
			$query .= ' ORDER BY ' . esc_sql( $orderby ) . ' ' . esc_sql( $order );
		}

		if ( ! empty( $limit ) && ( $limit ) > 0 ) {
			$query .= ' LIMIT ' . absint( $limit ) . ' OFFSET ' . absint( $offset );
		}

		$results = $wpdb->get_results( $query, ARRAY_A );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

		return $this->get_results( $results );
	}

	public function get( $id ) {
		global $wpdb;
		$result = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . esc_sql( $this->table ) . ' WHERE id = %d', $id ), ARRAY_A );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

		return $result ? $this->get_results( array( $result ) )[0] : null;
	}


	/**
	 * Update a record
	 *
	 * @param int   $id
	 * @param array $data
	 *
	 * @return int|false
	 */
	public function update_where( $data, $where, $formats ) {
		global $wpdb;

		return $wpdb->update( $this->table, $data, $where, $formats );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Update a record
	 *
	 * @param int   $id
	 * @param array $data
	 *
	 * @return int|false
	 */
	public function update( $id, $data ) {
		global $wpdb;
		$data    = $this->map_data_types( $data, true );
		$formats = $this->get_formats( $data );

		return $wpdb->update( $this->table, $data, array( 'id' => $id ), $formats, array( '%d' ) );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Update a record
	 *
	 * @param int   $id
	 * @param array $data
	 *
	 * @return int|false
	 */
	public function update_single( $id, $data, $formats = '%s' ) {
		global $wpdb;

		return $wpdb->update( $this->table, $data, array( 'id' => absint( $id ) ), $formats, array( '%d' ) );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public function delete( $id ) {
		global $wpdb;
		if ( is_array( $id ) ) {
			return $wpdb->query( $wpdb->prepare( 'DELETE FROM ' . esc_sql( $this->table ) . ' WHERE id IN (' . implode( ',', array_fill( 0, count( $id ), '%d' ) ) . ')', ...array_map( 'esc_sql', $id ) ) );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		}

		return $wpdb->delete( $this->table, array( 'id' => $id ), array( '%d' ) );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public function delete_by_condition( $id ) {
		global $wpdb;
		if ( is_array( $id ) ) {

			$where_clauses = $this->prepare_where_clause( $id );
			if ( empty( $where_clauses ) ) {
				return false;
			}

			$baseUnslash = esc_sql( self::$baseUnslash );
			return $wpdb->query( $baseUnslash( 'DELETE FROM ' . esc_sql( $this->table ) . ' WHERE ' . implode( ' AND ', array_map( 'esc_sql', $where_clauses ) ) ) );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		}

		return $wpdb->delete( $this->table, array( 'id' => $id ), array( '%d' ) );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	public function find_by( $column, $value, $limit = 0, $offset = 0, $orderby = null, $order = 'DESC' ) {
		global $wpdb;
		$query = $wpdb->prepare( 'SELECT * FROM ' . esc_sql( $this->table ) . ' WHERE ' . esc_sql( $column ) . ' = %s', $value );

		if ( $orderby ) {
			$query .= ' ORDER BY ' . esc_sql( $orderby ) . ' ' . esc_sql( $order );
		}

		if ( $limit > 0 ) {
			$query .= ' LIMIT ' . absint( $limit ) . ' OFFSET ' . absint( $offset );
		}

		$results = $wpdb->get_results( $query, ARRAY_A );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

		return $this->get_results( $results );
	}


	public function count( $conditions = array() ) {
		global $wpdb;

		// Start building the query with the base SELECT COUNT(*) statement
		$query = esc_sql( "SELECT COUNT(*) FROM {$this->table}" );

		// Check if any conditions are provided
		if ( ! empty( $conditions ) ) {
			// Prepare WHERE clause using the provided conditions
			$where_clause = $this->prepare_where_clause( $conditions );

			// If WHERE clause is not empty, append it to the query
			if ( ! empty( $where_clause ) ) {
				$query      .= ' WHERE ' . implode( ' AND ', array_map( 'esc_sql', $where_clause ) );
				$baseUnslash = esc_sql( self::$baseUnslash );
				$query       = $baseUnslash( $query );
			}
		}

		// Execute the query and return the result as an integer
		return (int) $wpdb->get_var( $query );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
	}

	function get_results( $results ) {
		return array_map( array( $this, 'convert_json_to_array' ), $results );
	}

	protected function convert_json_to_array( $row ) {
		// If it's not an array, return it directly
		if ( ! is_array( $row ) ) {
			return $row;
		}

		foreach ( $row as $key => $value ) {
			if ( is_string( $value ) ) {
				$trimmed = trim( $value );
				// Only proceed if it's a valid JSON-like string
				$firstChar = substr( $trimmed, 0, 1 );
				$lastChar  = substr( $trimmed, - 1 );

				// Check if the string appears to be a JSON object or array
				if ( ( $firstChar === '{' && $lastChar === '}' ) || ( $firstChar === '[' && $lastChar === ']' ) ) {
					$decoded = json_decode( $trimmed, true );
					// If the JSON is valid, replace the string with the decoded array
					if ( json_last_error() === JSON_ERROR_NONE ) {
						$row[ $key ] = $decoded;
					}
					// Otherwise, silently skip invalid JSON strings without logging
				}
			}
		}

		return $row;
	}

	/**
	 * Escape query string
	 *
	 * @param $str
	 * @param string $type
	 *
	 * @return string
	 */
	public function escape_query_str( $str = '', $type = 'string' ) {
		global $wpdb;
		if ( empty( $str ) ) {
			return '';
		}
		switch ( $type ) {
			case 'int':
				return $wpdb->prepare( '%d', $str );
			case 'string':
				return $wpdb->prepare( '%s', $str );
			default:
				return $str;
		}
	}

	public function drop_table() {
		global $wpdb;
		$wpdb->last_error = '';

		$response = $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS ' . esc_sql( $this->table ) ) );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		if ( $wpdb->last_error ) {
			Logger::log( $wpdb->last_error, 'error', 'sublium-table-error' );
		}

		return $response;
	}

	/**
	 * Get count of rows
	 *
	 * @param array $args
	 *
	 * @return int
	 */
	public function get_count( $args = array() ) {
		global $wpdb;
		$defaults = array(
			'where' => array(),
		);

		$args          = wp_parse_args( $args, $defaults );
		$where_clauses = array();
		$where_values  = array();

		foreach ( $args['where'] as $field => $value ) {
			if ( is_array( $value ) && isset( $value['operator'], $value['value'] ) ) {
				$value['value']    = esc_sql( $value['value'] );
				$value['operator'] = esc_sql( $value['operator'] );
				$field             = esc_sql( $field );
				$where_clauses[]   = "`$field` {$value['operator']} %s";
				$where_values[]    = $value['value'];
			} else {
				$value           = esc_sql( $value );
				$field           = esc_sql( $field );
				$where_clauses[] = "`$field` = %s";
				$where_values[]  = $value;
			}
		}

		$sql = esc_sql( "SELECT COUNT(*) FROM {$this->get_table_name()}" );

		if ( ! empty( $where_clauses ) ) {
			$sql        .= ' WHERE ' . implode( ' AND ', array_map( 'esc_sql', $where_clauses ) );
			$baseUnslash = esc_sql( self::$baseUnslash );
			$sql         = $baseUnslash( $sql );
		}

		if ( ! empty( $where_values ) ) {
			$sql = $wpdb->prepare( $sql, $where_values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		return (int) $wpdb->get_var( $sql );//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
	}

	public function get_last_query() {
		global $wpdb;

		return $wpdb->last_query;
	}

	public function get_last_error() {
		global $wpdb;

		return $wpdb->last_error;
	}
}
