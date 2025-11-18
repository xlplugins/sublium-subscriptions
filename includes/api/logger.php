<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;
use Sublium_WCS\Includes\Logger as SubliumLogger;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;

class Logger extends API {
	/**
	 * Logger API constructor.
	 */
	public function __construct() {
		$this->base = 'logger';
		parent::register_routes( array( 'list' ) );

		// Register custom route for file content
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/file/(?P<filename>[a-zA-Z0-9\-_\.]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => function ( $req ) {
						return $this->process_call( $req, 'get_log_file_content' );
					},
					'permission_callback' => array( $this, 'rest_api_permissions_check' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => function ( $req ) {
						return $this->process_call( $req, 'delete_log_file' );
					},
					'permission_callback' => array( $this, 'rest_api_permissions_check' ),
				),
			)
		);

		// Register route for downloading log file
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/download/(?P<filename>[a-zA-Z0-9\-_\.]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'download_log_file' );
				},
				'permission_callback' => array( $this, 'validate_download_api_permissions_check' ),
			)
		);

		// Register route for bulk delete
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/bulk-delete',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'bulk_delete_logs' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		// Register route for delete all
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/delete-all',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'delete_all_logs' );
				},
				'permission_callback' => array( $this, 'rest_api_permissions_check' ),
			)
		);

		// Register route for bulk export
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/bulk-export',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'bulk_export_logs' );
				},
				'permission_callback' => array( $this, 'validate_download_api_permissions_check' ),
			)
		);

		// Register route for export all
		register_rest_route(
			$this->namespace . '/' . $this->version,
			'/' . $this->base . '/export-all',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => function ( $req ) {
					return $this->process_call( $req, 'export_all_logs' );
				},
				'permission_callback' => array( $this, 'validate_download_api_permissions_check' ),
			)
		);
	}

	/**
	 * Get list of log files
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public function get_items( $request ) {
		try {
			$log_directory = SubliumLogger::get_log_directory();

			if ( ! is_dir( $log_directory ) ) {
				return $this->success_response(
					array(
						'items'  => array(),
						'total'  => 0,
						'limit'  => 25,
						'offset' => 0,
					),
					__( 'No log directory found', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Get pagination parameters
			$limit  = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'integer' ) : 25;
			$offset = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'integer' ) : 0;
			$search = isset( $this->args['search'] ) ? $this->sanitize_rest_args( $this->args['search'], 'string' ) : '';

			$log_files = array();
			$files     = glob( $log_directory . '*.log' );

			if ( $files ) {
				foreach ( $files as $file ) {
					$filename  = basename( $file );
					$file_size = filesize( $file );
					$file_info = array(
						'id'                 => $filename,
						'filename'           => $filename,
						'name'               => pathinfo( $filename, PATHINFO_FILENAME ),
						'size'               => size_format( $file_size ),
						'created'            => gmdate( 'Y-m-d H:i:s', filectime( $file ) ),
						'modified'           => gmdate( 'Y-m-d H:i:s', filemtime( $file ) ),
						'modified_timestamp' => filemtime( $file ),
					);

					// Apply search filter
					if ( ! empty( $search ) && stripos( $file_info['name'], $search ) === false ) {
						continue;
					}

					$log_files[] = $file_info;
				}

				// Sort by modification time (newest first)
				usort(
					$log_files,
					function ( $a, $b ) {
						return $b['modified_timestamp'] - $a['modified_timestamp'];
					}
				);
			}

			$total = count( $log_files );

			// Apply pagination
			$log_files = array_slice( $log_files, $offset, $limit );

			return $this->success_response(
				array(
					'items'  => $log_files,
					'total'  => $total,
					'limit'  => $limit,
					'offset' => $offset,
				),
				__( 'Log files retrieved successfully', 'sublium-subscriptions-for-woocommerce' )
			);

		} catch ( \Exception $e ) {
			SubliumLogger::error( 'Failed to get log files: ' . $e->getMessage(), 'logger-api' );
			return $this->error_response(
				__( 'Failed to retrieve log files', 'sublium-subscriptions-for-woocommerce' ),
				$e->getMessage()
			);
		}
	}

	/**
	 * Get log file content with pagination
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public function get_log_file_content( $request ) {
		try {
			$filename = isset( $this->args['filename'] ) ? $this->sanitize_rest_args( $this->args['filename'], 'string' ) : '';
			$offset   = isset( $this->args['offset'] ) ? $this->sanitize_rest_args( $this->args['offset'], 'integer' ) : 0;
			$limit    = isset( $this->args['limit'] ) ? $this->sanitize_rest_args( $this->args['limit'], 'integer' ) : 50000;

			if ( empty( $filename ) ) {
				return $this->error_response(
					__( 'Filename is required', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Validate filename to prevent directory traversal
			if ( ! $this->is_valid_filename( $filename ) ) {
				return $this->error_response(
					__( 'Invalid filename', 'sublium-subscriptions-for-woocommerce' ),
					__( 'Filename contains invalid characters', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			$log_directory = SubliumLogger::get_log_directory();
			$file_path     = $log_directory . $filename;

			if ( ! file_exists( $file_path ) ) {
				return $this->error_response(
					__( 'File not found', 'sublium-subscriptions-for-woocommerce' ),
					__( 'The requested log file does not exist', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			$file_size = filesize( $file_path );
			$offset    = $offset > 0 ? $offset * $limit : 0;
			// Check if we've reached the end of the file
			if ( $offset >= $file_size ) {
				return $this->success_response(
					array( 'end' => true ),
					__( 'End of file reached', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Read file content with offset and limit using WordPress filesystem
			$wp_filesystem = $this->get_wp_filesystem();
			if ( ! $wp_filesystem ) {
				return $this->error_response(
					__( 'Filesystem not available', 'sublium-subscriptions-for-woocommerce' ),
					__( 'WordPress filesystem is not available', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Read the entire file and then extract the portion we need
			$file_content = $wp_filesystem->get_contents( $file_path );
			if ( false === $file_content ) {
				return $this->error_response(
					__( 'Cannot read file', 'sublium-subscriptions-for-woocommerce' ),
					__( 'Unable to read the log file', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Extract the portion we need based on offset and limit
			$content    = substr( $file_content, $offset, $limit );
			$bytes_read = strlen( $content );

			// Check if we've reached the end
			$end = ( $offset + $bytes_read ) >= $file_size;

			$response_data = array(
				'content'    => $content,
				'offset'     => $offset,
				'bytes_read' => $bytes_read,
				'file_size'  => $file_size,
				'end'        => $end,
			);

			return $this->success_response(
				$response_data,
				__( 'Log file content retrieved successfully', 'sublium-subscriptions-for-woocommerce' )
			);

		} catch ( \Exception $e ) {
			SubliumLogger::error( 'Failed to get log file content: ' . $e->getMessage(), 'logger-api' );
			return $this->error_response(
				__( 'Failed to retrieve log file content', 'sublium-subscriptions-for-woocommerce' ),
				$e->getMessage()
			);
		}
	}

	/**
	 * Validate filename to prevent directory traversal attacks
	 *
	 * @param string $filename
	 * @return bool
	 */
	private function is_valid_filename( $filename ) {
		// Check for directory traversal attempts
		if ( strpos( $filename, '..' ) !== false ) {
			return false;
		}

		// Check for path separators
		if ( strpos( $filename, '/' ) !== false || strpos( $filename, '\\' ) !== false ) {
			return false;
		}

		// Check for null bytes
		if ( strpos( $filename, "\0" ) !== false ) {
			return false;
		}

		// Only allow alphanumeric, hyphens, underscores, and dots
		if ( ! preg_match( '/^[a-zA-Z0-9\-_\.]+$/', $filename ) ) {
			return false;
		}

		// Must end with .log
		if ( ! preg_match( '/\.log$/', $filename ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Delete a log file
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public function delete_log_file( $request ) {
		try {
			$filename = isset( $this->args['filename'] ) ? $this->sanitize_rest_args( $this->args['filename'], 'string' ) : '';

			if ( empty( $filename ) ) {
				return $this->error_response(
					__( 'Filename is required', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Validate filename
			if ( ! $this->is_valid_filename( $filename ) ) {
				return $this->error_response(
					__( 'Invalid filename', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			$log_directory = SubliumLogger::get_log_directory();
			$file_path     = $log_directory . $filename;

			if ( ! file_exists( $file_path ) ) {
				return $this->error_response(
					__( 'File not found', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			$wp_filesystem = $this->get_wp_filesystem();
			if ( ! $wp_filesystem ) {
				return $this->error_response(
					__( 'Filesystem not available', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			if ( ! $wp_filesystem->delete( $file_path ) ) {
				return $this->error_response(
					__( 'Failed to delete log file', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			return $this->success_response(
				array( 'deleted' => true ),
				__( 'Log file deleted successfully', 'sublium-subscriptions-for-woocommerce' )
			);

		} catch ( \Exception $e ) {
			SubliumLogger::error( 'Failed to delete log file: ' . $e->getMessage(), 'logger-api' );
			return $this->error_response(
				__( 'Failed to delete log file', 'sublium-subscriptions-for-woocommerce' ),
				$e->getMessage()
			);
		}
	}

	/**
	 * Bulk delete log files
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public function bulk_delete_logs( $request ) {
		try {
			$ids = isset( $this->args['ids'] ) ? $this->args['ids'] : array();

			if ( empty( $ids ) || ! is_array( $ids ) ) {
				return $this->error_response(
					__( 'No files specified for deletion', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			$log_directory = SubliumLogger::get_log_directory();
			$wp_filesystem = $this->get_wp_filesystem();

			if ( ! $wp_filesystem ) {
				return $this->error_response(
					__( 'Filesystem not available', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			$deleted_count = 0;
			$failed_files  = array();

			foreach ( $ids as $filename ) {
				// Validate filename
				if ( ! $this->is_valid_filename( $filename ) ) {
					$failed_files[] = $filename;
					continue;
				}

				$file_path = $log_directory . $filename;

				if ( ! file_exists( $file_path ) ) {
					$failed_files[] = $filename;
					continue;
				}

				if ( $wp_filesystem->delete( $file_path ) ) {
					++$deleted_count;
				} else {
					$failed_files[] = $filename;
				}
			}

			return $this->success_response(
				array(
					'deleted' => $deleted_count,
					'failed'  => $failed_files,
				),
				sprintf(
					/* translators: %d: number of deleted files */
					_n(
						'%d log file deleted successfully',
						'%d log files deleted successfully',
						$deleted_count,
						'sublium-subscriptions-for-woocommerce'
					),
					$deleted_count
				)
			);

		} catch ( \Exception $e ) {
			SubliumLogger::error( 'Failed to bulk delete log files: ' . $e->getMessage(), 'logger-api' );
			return $this->error_response(
				__( 'Failed to delete log files', 'sublium-subscriptions-for-woocommerce' ),
				$e->getMessage()
			);
		}
	}

	/**
	 * Download log file directly
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|void
	 */
	public function download_log_file( $request ) {
		try {
			$filename = isset( $this->args['filename'] ) ? $this->sanitize_rest_args( $this->args['filename'], 'string' ) : '';

			if ( empty( $filename ) ) {
				return $this->error_response(
					__( 'Filename is required', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Validate filename
			if ( ! $this->is_valid_filename( $filename ) ) {
				return $this->error_response(
					__( 'Invalid filename', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			$log_directory = SubliumLogger::get_log_directory();
			$file_path     = $log_directory . $filename;

			if ( ! file_exists( $file_path ) ) {
				return $this->error_response(
					__( 'File not found', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Use common download method
			$this->download_file( $file_path, $filename );

		} catch ( \Exception $e ) {
			SubliumLogger::error( 'Failed to download log file: ' . $e->getMessage(), 'logger-api' );
			return $this->error_response(
				__( 'Failed to download log file', 'sublium-subscriptions-for-woocommerce' ),
				$e->getMessage()
			);
		}
	}

	/**
	 * Delete all log files
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response
	 */
	public function delete_all_logs( $request ) {
		try {
			$log_directory = SubliumLogger::get_log_directory();

			if ( ! is_dir( $log_directory ) ) {
				return $this->success_response(
					array(
						'deleted' => 0,
						'failed'  => array(),
					),
					__( 'No log directory found', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			$files = glob( $log_directory . '*.log' );

			// If no files found, return early
			if ( empty( $files ) ) {
				return $this->success_response(
					array(
						'deleted' => 0,
						'failed'  => array(),
					),
					__( 'No log files to delete', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			$total_files = count( $files );

			// Delete all files at once using array_map
			$results = array_map( 'unlink', $files );

			// Count successful deletions
			$deleted_count = count( array_filter( $results ) );

			return $this->success_response(
				array(
					'deleted' => $deleted_count,
					'failed'  => $total_files - $deleted_count,
					'total'   => $total_files,
				),
				sprintf(
					/* translators: %d: number of deleted files */
					_n(
						'%d log file deleted successfully',
						'%d log files deleted successfully',
						$deleted_count,
						'sublium-subscriptions-for-woocommerce'
					),
					$deleted_count
				)
			);

		} catch ( \Exception $e ) {
			SubliumLogger::error( 'Failed to delete all log files: ' . $e->getMessage(), 'logger-api' );
			return $this->error_response(
				__( 'Failed to delete all log files', 'sublium-subscriptions-for-woocommerce' ),
				$e->getMessage()
			);
		}
	}

	/**
	 * Bulk export selected log files
	 * Creates a zip file for multiple files or downloads single file directly
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|void
	 */
	public function bulk_export_logs( $request ) {
		try {
			$ids = isset( $this->args['ids'] ) ? $this->sanitize_rest_args( $this->args['ids'], 'array' ) : array();

			if ( empty( $ids ) || ! is_array( $ids ) ) {
				return $this->error_response(
					__( 'No files specified for export', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			$log_directory = SubliumLogger::get_log_directory();

			// Validate all files and collect valid file paths
			$valid_files  = array();
			$failed_files = array();

			foreach ( $ids as $filename ) {
				// Validate filename
				if ( ! $this->is_valid_filename( $filename ) ) {
					$failed_files[] = $filename;
					continue;
				}

				$file_path = $log_directory . $filename;

				if ( ! file_exists( $file_path ) ) {
					$failed_files[] = $filename;
					continue;
				}

				$valid_files[] = $file_path;
			}

			if ( empty( $valid_files ) ) {
				return $this->error_response(
					__( 'No valid files found for export', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// If only one file, download it directly
			if ( count( $valid_files ) === 1 ) {
				$file_path = $valid_files[0];
				$filename  = basename( $file_path );
				$this->download_file( $file_path, $filename );
			}

			// Multiple files - create zip
			// Check if ZipArchive is available
			if ( ! class_exists( 'ZipArchive' ) ) {
				return $this->error_response(
					__( 'ZipArchive extension is not available', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Create temporary zip file
			$upload_dir = wp_upload_dir();
			$temp_dir   = trailingslashit( $upload_dir['basedir'] ) . 'sublium-temp/';

			// Create temp directory if it doesn't exist
			if ( ! file_exists( $temp_dir ) ) {
				wp_mkdir_p( $temp_dir );
			}

			$zip_filename = 'sublium-logs-bulk-' . gmdate( 'Y-m-d-H-i-s' ) . '.zip';
			$zip_filepath = $temp_dir . $zip_filename;

			// Create zip archive
			$zip = new \ZipArchive();
			if ( true !== $zip->open( $zip_filepath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
				return $this->error_response(
					__( 'Failed to create zip archive', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Get WP_Filesystem for reading files
			$wp_filesystem = $this->get_wp_filesystem();
			if ( ! $wp_filesystem ) {
				$zip->close();
				return $this->error_response(
					__( 'Filesystem not available', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Add all valid log files to zip
			foreach ( $valid_files as $file_path ) {
				$filename = basename( $file_path );
				$content  = $wp_filesystem->get_contents( $file_path );

				if ( false !== $content ) {
					$zip->addFromString( $filename, $content );
				}
			}

			// Close and finalize the zip
			$zip->close();

			// Small delay to ensure zip is fully written
			usleep( 100000 ); // 0.1 second

			// Verify zip file was created and is valid
			if ( ! file_exists( $zip_filepath ) || filesize( $zip_filepath ) === 0 ) {
				return $this->error_response(
					__( 'Failed to create valid zip file', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Use common download method with auto-delete for temp file
			$this->download_file( $zip_filepath, $zip_filename, true );

		} catch ( \Exception $e ) {
			SubliumLogger::error( 'Failed to bulk export log files: ' . $e->getMessage(), 'logger-api' );
			return $this->error_response(
				__( 'Failed to export log files', 'sublium-subscriptions-for-woocommerce' ),
				$e->getMessage()
			);
		}
	}

	/**
	 * Export all log files as a zip archive
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|void
	 */
	public function export_all_logs( $request ) {
		try {
			$log_directory = SubliumLogger::get_log_directory();

			if ( ! is_dir( $log_directory ) ) {
				return $this->error_response(
					__( 'No log directory found', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			$files = glob( $log_directory . '*.log' );

			if ( empty( $files ) ) {
				return $this->error_response(
					__( 'No log files found', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Check if ZipArchive is available
			if ( ! class_exists( 'ZipArchive' ) ) {
				return $this->error_response(
					__( 'ZipArchive extension is not available', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Create temporary zip file
			$upload_dir = wp_upload_dir();
			$temp_dir   = trailingslashit( $upload_dir['basedir'] ) . 'sublium-temp/';

			// Create temp directory if it doesn't exist
			if ( ! file_exists( $temp_dir ) ) {
				wp_mkdir_p( $temp_dir );
			}

			$zip_filename = 'sublium-logs-' . gmdate( 'Y-m-d-H-i-s' ) . '.zip';
			$zip_filepath = $temp_dir . $zip_filename;

			// Create zip archive
			$zip = new \ZipArchive();
			if ( true !== $zip->open( $zip_filepath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
				return $this->error_response(
					__( 'Failed to create zip archive', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Get WP_Filesystem for reading files
			$wp_filesystem = $this->get_wp_filesystem();
			if ( ! $wp_filesystem ) {
				$zip->close();
				return $this->error_response(
					__( 'Filesystem not available', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Add all log files to zip
			foreach ( $files as $file_path ) {
				$filename = basename( $file_path );
				$content  = $wp_filesystem->get_contents( $file_path );

				if ( false !== $content ) {
					$zip->addFromString( $filename, $content );
				}
			}

			// Close and finalize the zip
			$zip->close();

			// Small delay to ensure zip is fully written
			usleep( 100000 ); // 0.1 second

			// Verify zip file was created and is valid
			if ( ! file_exists( $zip_filepath ) || filesize( $zip_filepath ) === 0 ) {
				return $this->error_response(
					__( 'Failed to create valid zip file', 'sublium-subscriptions-for-woocommerce' )
				);
			}

			// Use common download method with auto-delete for temp file
			$this->download_file( $zip_filepath, $zip_filename, true );

		} catch ( \Exception $e ) {
			SubliumLogger::error( 'Failed to export all log files: ' . $e->getMessage(), 'logger-api' );
			return $this->error_response(
				__( 'Failed to export all log files', 'sublium-subscriptions-for-woocommerce' ),
				$e->getMessage()
			);
		}
	}

	/**
	 * Get WordPress filesystem instance
	 *
	 * @return WP_Filesystem_Base|false
	 */
	private function get_wp_filesystem() {
		global $wp_filesystem;

		if ( empty( $wp_filesystem ) ) {
			require_once ABSPATH . '/wp-admin/includes/file.php';
			WP_Filesystem();
		}

		return $wp_filesystem;
	}

	/**
	 * Common method to download file with proper headers
	 *
	 * @param string $file_path Full path to the file
	 * @param string $download_filename Filename for download
	 * @param bool   $delete_after Whether to delete file after download (for temp files)
	 * @return void
	 */
	private function download_file( string $file_path, string $download_filename, bool $delete_after = false ): void {
		if ( ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
			return;
		}

		// Clean any output buffers to prevent corruption
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		// Determine MIME type - explicitly set for zip files
		$mime = 'application/octet-stream'; // Default safe fallback
		if ( pathinfo( $file_path, PATHINFO_EXTENSION ) === 'zip' ) {
			$mime = 'application/zip';
		} elseif ( pathinfo( $file_path, PATHINFO_EXTENSION ) === 'log' ) {
			$mime = 'text/plain';
		} elseif ( function_exists( 'mime_content_type' ) ) {
			$detected_mime = mime_content_type( $file_path );
			if ( false !== $detected_mime ) {
				$mime = $detected_mime;
			}
		}

		// Get file size
		$file_size = filesize( $file_path );

		// Set headers for file download
		header( 'Content-Type: ' . $mime );
		header( 'Content-Disposition: attachment; filename="' . $download_filename . '"' );
		header( 'Content-Length: ' . $file_size );
		header( 'Content-Transfer-Encoding: binary' );
		header( 'Cache-Control: no-cache, must-revalidate, max-age=0' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// Output file content using readfile for binary safety
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Direct readfile needed for binary-safe downloads
		readfile( $file_path );

		// Delete temporary file if requested
		if ( $delete_after && file_exists( $file_path ) ) {
			$wp_filesystem = $this->get_wp_filesystem();
			if ( $wp_filesystem ) {
				$wp_filesystem->delete( $file_path );
			}
		}

		exit;
	}
}
