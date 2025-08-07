<?php

/**
 * Result Management System for Institutions
 *
 * Copyright (C) 2025 ASTGD
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA 02110-1301, USA.
 */

/**
 * This file is part of the RMS Result Management System plugin.
 *
 * It ensures that the file is being accessed through WordPress by checking if the ABSPATH constant is defined.
 * If ABSPATH is not defined, the script will exit to prevent unauthorized access.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Include WordPress database access
global $wpdb;

/**
 * Class ASTGDRMSYS_CSV_Update
 *
 * This class handles the updating of marks from a CSV file.
 */
class ASTGDRMSYS_CSV_Update {

	public $wpdb;
	private $prefix;

	/**
	 * Constructor for the class.
	 *
	 * @param wpdb $wpdb WordPress database access abstraction object.
	 */
	public function __construct( $wpdb ) {
		$this->wpdb   = $wpdb;
		$this->prefix = $wpdb->prefix;

		// Check if 'REQUEST_METHOD' is set before proceeding
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'POST' ) {
			// Verify the nonce before processing the form
			if ( isset( $_POST['submit-update-csv'] ) && isset( $_POST['astgdrmsys_csv_upload_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['astgdrmsys_csv_upload_nonce'] ) ), 'astgdrmsys_csv_upload_action' ) ) {
				$this->handleCsvUpload();
			} else {
				// Handle nonce failure or missing nonce
				wp_die( esc_html__( 'Security check failed: Nonce is missing or invalid.', 'result-management-system-for-institutions' ) );
			}
		}
	}


	/**
	 * Displays the form for updating marks via CSV.
	 *
	 * This function renders the form that allows users to upload a CSV file
	 * for updating marks in the system.
	 *
	 * @return void
	 */
	public function displayForm() {
		global $wpdb; ?>
		<div class='container'>
			<div>
				<center>
					<h3 class='main-heading'><strong>Update Students Marks</strong></h3>
					<p class="text-danger sub-heading">Select the appropriate Class and Exam Name, then upload your CSV file in the designated format to update student records.</p>
				</center>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( ASTGDRMSYS_PLUGIN_URL . 'files/update-csv-mark.csv' ); ?>"
						class="btn btn-success csv-format"
						download>
						Download CSV Format
					</a>
				<?php endif; ?>
			</div><br>
			<form method='POST' action='' id="csvupdateForm" enctype="multipart/form-data">
				<?php wp_nonce_field( 'astgdrmsys_csv_upload_action', 'astgdrmsys_csv_upload_nonce' ); ?>
				<input type="hidden" name="page" value="astgdrmsys-update-marks-csv">
				<table class='table'>
					<tr>
						<td><strong>Select Class :</strong></td>
						<td>
							<select class="selectClass" name="csv-class" required>
								<option value="" selected disabled>Select a Class</option>
								<?php
								$cache_key = 'astgdrmsys_class_list';
								$classes   = wp_cache_get( $cache_key );

								if ( $classes === false ) {
									$table_name = esc_sql( $this->prefix . 'astgdrmsys_class' );

                                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
									$classes = $wpdb->get_results( "SELECT * FROM `{$table_name}`", ARRAY_A );

									if ( ! empty( $classes ) ) {
										wp_cache_set( $cache_key, $classes );
									}
								}

								foreach ( $classes as $class ) {
									?>
									<option value="<?php echo esc_attr( $class['id'] ); ?>">
										<?php echo esc_html( $class['class'] ); ?>
									</option>
									<?php
								}
								?>
							</select>
						</td>
					</tr>
					<tr>
						<td><strong>Select Exam Name:</strong></td>
						<td>
							<select id="selectExam" name="csv-examname" required>
								<option value="" selected disabled>Select Class First</option>
							</select>
						</td>
					</tr>
					<tr>
						<td><strong>Choose CSV File:</strong></td>
						<td>
							<input type="file" name="update-csv-file" id="csvUpdateFile" accept=".csv" required>
						</td>
					</tr>
					<tr>
						<td></td>
						<td>
							<input class="btn btn-primary" type="submit" name="submit-update-csv" value="Update Mark" id="csvUpdateImport">
						</td>
					</tr>
				</table>
			</form>
		</div> <?php
	}
	
	/**
	 * Handles the CSV file upload process.
	 *
	 * This function processes the uploaded CSV file, validates its contents,
	 * and updates the marks accordingly in the system.
	 *
	 * @return void
	 */
	private function handleCsvUpload() {
		global $wpdb;
		// Nonce verification
		if ( ! isset( $_POST['astgdrmsys_csv_upload_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['astgdrmsys_csv_upload_nonce'] ) ), 'astgdrmsys_csv_upload_action' ) ) {
			wp_die( esc_html__( 'Security check failed. Please reload the page and try again.', 'result-management-system-for-institutions' ) );
		}

		// Validate form data
		$classname                 = isset( $_POST['csv-class'] ) ? sanitize_text_field( wp_unslash( $_POST['csv-class'] ) ) : 0;
		$examnamewithyear          = isset( $_POST['csv-examname'] ) ? sanitize_text_field( wp_unslash( $_POST['csv-examname'] ) ) : '';
		list($examname, $examyear) = explode( ',', $examnamewithyear );

		if ( ! empty( $_FILES['update-csv-file']['name'] ) ) {
			// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			if (
				isset( $_FILES['update-csv-file'] ) &&
				isset( $_FILES['update-csv-file']['tmp_name'] ) &&
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				is_uploaded_file( $_FILES['update-csv-file']['tmp_name'] )
			) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.WP.AlternativeFunctions.file_system_operations_fopen
				$imported_csv_file = fopen( $_FILES['update-csv-file']['tmp_name'], 'r' );
			}

			$cache_key = 'student_results_' . md5( $classname . $examname . $examyear );
			$results   = wp_cache_get( $cache_key );

			if ( $results === false ) {
				$sanitized_table = esc_sql( $this->prefix . 'astgdrmsys_student_result' );

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$results = $wpdb->get_results(
					$wpdb->prepare(
						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						"SELECT sno, sid FROM `{$sanitized_table}` WHERE class = %d AND exam_name = %d AND exam_year = %d",
						$classname,
						$examname,
						$examyear
					),
					ARRAY_A
				);

				wp_cache_set( $cache_key, $results );
			}

			if ( empty( $results ) ) {
				echo "<div class='custom-alert'>No results found.</div>";
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
				fclose( $imported_csv_file );
				return;
			}

			$sno_values     = array_column( $results, 'sno' );
			$row_count      = 0; // Initialize row counter
			$update_success = false; // Flag to track successful updates

			// Process CSV data
			while ( $data = fgetcsv( $imported_csv_file ) ) {
				++$row_count;
				if ( $row_count === 1 ) {
					continue; // Skip the header row
				}

				$key = array_search( $data[0], $sno_values );
				if ( $key !== false ) {
					$sid           = $results[ $key ]['sid'];
					$update_result = $this->updateMarks( $sid, $data );

					// Check if update was successful
					if ( $update_result !== false ) {
						$update_success = true;
					}
				}
			}

			// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			fclose( $imported_csv_file ); // Close CSV after reading

			// Success message
			if ( $update_success ) {
				echo '<div class="notice notice-success is-dismissible"><p>Marks updated successfully!</p></div>';
			} else {
				echo '<div class="notice notice-warning is-dismissible"><p>No marks were updated.</p></div>';
			}
		}
	}
	
	/**
	 * Updates the marks for a given student ID with the provided data.
	 *
	 * @param int   $sid The student ID whose marks need to be updated.
	 * @param array $data An associative array containing the new marks data.
	 *
	 * @return void
	 */
	private function updateMarks( $sid, $data ) {
		global $wpdb;
		// Sanitize table name
		$sanitized_table = esc_sql( $this->prefix . 'astgdrmsys_mark' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sqlresults = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$sanitized_table}` WHERE sid = %d", $sid ), ARRAY_A );

		if ( empty( $sqlresults ) ) {
			return; // No marks found, exit early
		}

		$sidmark           = $sqlresults[0]['marks'];
		$deserialized_mark = unserialize( $sidmark );

		// Ensure $deserialized_mark is an array
		if ( ! is_array( $deserialized_mark ) ) {
			$deserialized_mark = array();
		}

		// Initialize nested marks array if not set
		if ( ! isset( $deserialized_mark[0] ) || ! is_array( $deserialized_mark[0] ) ) {
			$deserialized_mark[0] = array();
		}

		for ( $i = 1; $i < count( $data ); $i += 2 ) {
			if ( isset( $data[ $i ] ) && isset( $data[ $i + 1 ] ) ) {
				$columnid                          = sanitize_text_field( $data[ $i ] );
				$columnvalue                       = sanitize_text_field( $data[ $i + 1 ] );
				$deserialized_mark[0][ $columnid ] = $columnvalue; // Update marks
			}
		}

		// Update the marks in the database
		$updatedmarks = serialize( $deserialized_mark );
		$wpdb->update( "{$this->prefix}astgdrmsys_mark", array( 'marks' => $updatedmarks ), array( 'id' => $sqlresults[0]['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}

/**
 * Creates a new instance of the ASTGDRMSYS_CSV_Update class and displays the form.
 *
 * This script initializes the ASTGDRMSYS_CSV_Update class with the global $wpdb object
 * and calls the displayForm method to render the form for updating marks via CSV.
 *
 * @package ResultManagementSystem
 * @since 1.0.0
 */
$csvUpdate = new ASTGDRMSYS_CSV_Update( $wpdb );
$csvUpdate->displayForm();
?>