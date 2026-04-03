<?php
/*
Plugin Name: Custom Lead Capture
Description: A custom plugin to capture submissions via a form and REST API.
Author: Ian Carver
*/

// Security: Prevent direct access to the file
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
 * Enqueue CSS, JS and pass API URL
 */
add_action( 'wp_enqueue_scripts', 'clc_enqueue_assets' );

function clc_enqueue_assets() {
    wp_enqueue_style(
        'clc-style',
        plugin_dir_url( __FILE__ ) . 'assets/custom_lead_form.css',
		array(),
		'1.0',
        'all'
    );

    wp_enqueue_script(
		'clc-form-handler',
		plugin_dir_url( __FILE__ ) . 'assets/lead_capture.js',
		array(),
		'1.0',
		true
    );

    wp_localize_script( 'clc-form-handler', 'clcData', array(
        'apiUrl' => rest_url( 'clc/v1/submit' ),
        'nonce' => wp_create_nonce( 'wp_rest' ),
    ));
}

/*
 * Create the 'user_submissions' table when the plugin is activated.
 */
register_activation_hook( __FILE__, 'clc_create_custom_table' );

function clc_create_custom_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'user_submissions';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        first_name varchar(100) NOT NULL,
        last_name varchar(100) NOT NULL,
        email varchar(100) NOT NULL,
        phone varchar(20) DEFAULT '',
        country varchar(100) DEFAULT '',
        dob date DEFAULT NULL,
        created_at datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}

/*
 * Registers a route to handle form submissions
 */
add_action( 'rest_api_init', function () {
    register_rest_route( 'clc/v1', '/submit', [
        'methods'  => 'POST',
        'callback' => 'clc_handle_form_submission',
        'permission_callback' => '__return_true', // Public access
    ] );
} );

/*
 * Callback function to validate data and save to the database.
 */
function clc_handle_form_submission( $request ) {
    global $wpdb;
    $params = $request->get_json_params();

    // Server-side Validation
	$first_name = sanitize_text_field( $params['first_name'] );
	$last_name = sanitize_text_field( $params['last_name'] );
	$email = sanitize_email( $params['email'] );
	$phone = sanitize_text_field( $params['phone'] ?? '' );
	$country = sanitize_text_field( $params['country'] ?? '' );
	$dob = sanitize_text_field( $params['dob'] ?? '' );
	$terms = isset( $params['terms'] ) ? (bool) $params['terms'] : false;

    // Check required fields and email validity
    if ( empty( $first_name ) || empty( $last_name ) || empty( $email ) || ! is_email( $email ) || ! $terms ) {
        return new WP_Error( 'invalid_data', 'Validation failed. Please check required fields.', array( 'status' => 400 ) );
    }

    // Insert into database
    $table_name = $wpdb->prefix . 'user_submissions';
    $wpdb->insert(
        $table_name,
        array(
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'phone' => $phone,
            'country' => $country,
            'dob' => $dob,
            'created_at' => current_time( 'mysql' ),
        )
    );

    return new WP_REST_Response( array( 'message' => 'Submission saved successfully!' ), 200 );
}

/*
 * Add CORS headers to normal API responses
 */
add_filter( 'rest_post_dispatch', function( $response ) {
    $response->header( 'Access-Control-Allow-Origin', '*' );
    $response->header( 'Access-Control-Allow-Methods', 'POST, GET, OPTIONS, DELETE' );
    $response->header( 'Access-Control-Allow-Headers', 'Content-Type, Authorization, X-WP-Nonce' );
    return $response;
});

/*
 * Handle CORS for REST API and Next.js form port
 */
add_action( 'rest_api_init', function () {
    // Send the headers here manually because rest_post_dispatch won't run
    // if we exit early.
    if ( $_SERVER['REQUEST_METHOD'] === 'OPTIONS' ) {
        header( 'Access-Control-Allow-Origin: *' );
        header( 'Access-Control-Allow-Methods: POST, GET, OPTIONS, DELETE' );
        header( 'Access-Control-Allow-Headers: Content-Type, Authorization, X-WP-Nonce' );
        status_header( 200 );
        exit;
    }
});

/*
 * Register the Admin Menu
 */
add_action( 'admin_menu', 'clc_register_admin_menu' );

function clc_register_admin_menu() {
    add_menu_page(
		'Lead Captures', // Page Title
		'Lead Captures', // Menu Title
		'manage_options', // Capability
		'clc-lead-captures', // Menu Slug
		'clc_display_admin_page', // Callback
		'dashicons-email-alt', // Icon URL
		6 // Position
    );
}

/*
 * Render the Admin Page Content
 */
function clc_display_admin_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'user_submissions';
    $results = $wpdb->get_results( "SELECT * FROM $table_name ORDER BY created_at DESC" );

    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline">Submitted Leads</h1>
        <hr class="wp-header-end">
        <?php if ( empty( $results ) ) : ?>
            <div class="notice notice-info inline">
                <p>No submissions found yet.</p>
            </div>
        <?php else : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Country</th>
                        <th>Date of Birth</th>
                        <th>Submitted On</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $results as $row ) : ?>
                        <tr>
                            <!-- Always escape data before outputting to the browser for security -->
                            <td><?php echo esc_html( $row->id ); ?></td>
                            <td><?php echo esc_html( $row->first_name ); ?></td>
                            <td><?php echo esc_html( $row->last_name ); ?></td>
                            <td><a href="mailto:<?php echo esc_attr( $row->email ); ?>"><?php echo esc_html( $row->email ); ?></a></td>
                            <td><?php echo esc_html( $row->phone ); ?></td>
                            <td><?php echo esc_html( $row->country ); ?></td>
                            <td><?php echo esc_html( $row->dob ); ?></td>
                            <td><?php echo esc_html( $row->created_at ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}

/*
 * Shortcode to Render the Form
 */
add_shortcode( 'custom_lead_form', 'clc_render_form' );
function clc_render_form() {
    ob_start();
    ?>
	<div class="clc-form">
		<div id="clc-form-message" class="clc-form-message"></div>
		<div class="submit-message">
			<h2>Submit Your Application</h2>
		</div>
		<div class="clc-container">
			<div class="clc-inner">
				<div class="clc-top-wrapper">
					<h3>Personal Information</h3>
					<h5>Please fill in all mandatory fields</h5>
				</div>
				<form id="clc-lead-form" class="clc-form-container">
					<div class="clc-form-fields">
						<div class="clc-field-group">
							<input type="text" id="clc-first-name" name="first_name" placeholder="*First Name" required>
						</div>
						<div class="clc-field-group">
							<input type="text" id="clc-last-name" name="last_name" placeholder="*Last Name" required>
						</div>
						<div class="clc-field-group">
							<input type="email" id="clc-email" name="email" placeholder="*Email" required>
						</div>
						<div class="clc-field-group">
							<input type="tel" id="clc-phone" name="phone" placeholder="Phone Number">
						</div>
						<div class="clc-field-group country">
							<select aria-label="Country" id="clc-country" name="country">
								<option value="">Choose Country</option>
								<option value="US">United States</option>
								<option value="CA">Canada</option>
								<option value="UK">United Kingdom</option>
								<option value="AU">Australia</option>
								<option value="DE">Germany</option>
								<option value="FR">France</option>
							</select>
						</div>
						<div class="clc-field-group dob">
							<input type="text" id="clc-dob" placeholder="Date of Birth" onfocus="(this.type='date')"/>
						</div>
					</div>
					<hr>
					<div class="clc-field-group tos">
						<input type="checkbox" id="clc-terms" name="terms">
						<label>I have read and agree to the <span>Terms and Conditions</span> and the <span>Privacy Policy</span></label>
					</div>
					<button type="submit" class="clc-submit-btn">Submit ></button>
				</form>
			</div>
		</div>
	</div>

    <?php
    return ob_get_clean();
}
