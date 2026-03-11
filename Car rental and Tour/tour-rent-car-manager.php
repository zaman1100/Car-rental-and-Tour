<?php
/**
 * Plugin Name: Tour & Rent a Car Manager
 * Description: Rent a Car grid with booking modal + Tour management with detail pages and booking form.
 * Version: 1.0.0
 * Author: Your Name
 * Text Domain: trcm
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TRCM_Plugin {

    private static $instance = null;

    private $car_meta_fields = array();
    private $tour_meta_fields = array();

    public static function instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->define_constants();
        $this->define_meta_fields();

        // Core hooks.
        add_action( 'init', array( $this, 'register_cpts' ) );
        add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
        add_action( 'save_post', array( $this, 'save_meta_boxes' ), 10, 2 );

        // Frontend.
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_shortcode( 'car_grid', array( $this, 'shortcode_car_grid' ) );
        add_shortcode( 'tour_grid', array( $this, 'shortcode_tour_grid' ) );
        add_action( 'wp_footer', array( $this, 'output_car_modal_markup' ) );

        // Block single car view.
        add_action( 'template_redirect', array( $this, 'maybe_block_car_single' ) );

        // Single tour template override.
        add_filter( 'template_include', array( $this, 'tour_single_template' ) );

        // AJAX handlers.
        add_action( 'wp_ajax_trcm_get_car', array( $this, 'ajax_get_car' ) );
        add_action( 'wp_ajax_nopriv_trcm_get_car', array( $this, 'ajax_get_car' ) );

        add_action( 'wp_ajax_trcm_submit_car_booking', array( $this, 'ajax_submit_car_booking' ) );
        add_action( 'wp_ajax_nopriv_trcm_submit_car_booking', array( $this, 'ajax_submit_car_booking' ) );

        add_action( 'wp_ajax_trcm_submit_tour_booking', array( $this, 'ajax_submit_tour_booking' ) );
        add_action( 'wp_ajax_nopriv_trcm_submit_tour_booking', array( $this, 'ajax_submit_tour_booking' ) );
    }

    private function define_constants() {
        if ( ! defined( 'TRCM_PATH' ) ) {
            define( 'TRCM_PATH', plugin_dir_path( __FILE__ ) );
        }
        if ( ! defined( 'TRCM_URL' ) ) {
            define( 'TRCM_URL', plugin_dir_url( __FILE__ ) );
        }
        if ( ! defined( 'TRCM_VERSION' ) ) {
            define( 'TRCM_VERSION', '1.0.0' );
        }
    }

    private function define_meta_fields() {
        // Car meta fields.
        $this->car_meta_fields = array(
            'brand'             => array( 'label' => 'Brand', 'type' => 'text' ),
            'model'             => array( 'label' => 'Model', 'type' => 'text' ),
            'year'              => array( 'label' => 'Year', 'type' => 'number' ),
            'car_type'          => array(
                'label'   => 'Car Type',
                'type'    => 'select',
                'options' => array( 'SUV', 'Sedan', 'Jeep', '4x4', 'Hiace', 'Coaster', 'Other' ),
            ),
            'transmission'      => array(
                'label'   => 'Transmission',
                'type'    => 'select',
                'options' => array( 'Automatic', 'Manual' ),
            ),
            'fuel_type'         => array(
                'label'   => 'Fuel Type',
                'type'    => 'select',
                'options' => array( 'Petrol', 'Diesel', 'Hybrid', 'Electric' ),
            ),
            'seating_capacity'  => array( 'label' => 'Seating Capacity', 'type' => 'number' ),
            'luggage_capacity'  => array( 'label' => 'Luggage Capacity', 'type' => 'number' ),
            'price_per_day'     => array( 'label' => 'Price per Day', 'type' => 'number', 'step' => '0.01' ),
            'price_per_week'    => array( 'label' => 'Price per Week (optional)', 'type' => 'number', 'step' => '0.01' ),
            'driver_included'   => array(
                'label'   => 'Driver Included',
                'type'    => 'select',
                'options' => array( 'yes' => 'Yes', 'no' => 'No' ),
            ),
            'fuel_included'     => array(
                'label'   => 'Fuel Included',
                'type'    => 'select',
                'options' => array( 'yes' => 'Yes', 'no' => 'No' ),
            ),
            'security_deposit'  => array( 'label' => 'Security Deposit', 'type' => 'number', 'step' => '0.01' ),
            'extra_charges'     => array( 'label' => 'Extra Charges (per hour/per km)', 'type' => 'text' ),
            'availability'      => array(
                'label'   => 'Availability Status',
                'type'    => 'select',
                'options' => array( 'available' => 'Available', 'not_available' => 'Not Available' ),
            ),
            'available_from'    => array( 'label' => 'Available From', 'type' => 'date' ),
            'available_to'      => array( 'label' => 'Available To', 'type' => 'date' ),
            // Simple gallery URLs (one per line).
            'gallery_urls'      => array( 'label' => 'Gallery Image URLs (one per line)', 'type' => 'textarea' ),
        );

        // Tour meta fields (non-repeater, basic).
        $this->tour_meta_fields = array(
            'duration'          => array( 'label' => 'Duration (e.g. 5 Days / 4 Nights)', 'type' => 'text' ),
            'destinations'      => array( 'label' => 'Destinations (comma separated)', 'type' => 'text' ),
            'tour_type'         => array(
                'label'   => 'Tour Type',
                'type'    => 'select',
                'options' => array(
                    'private'   => 'Private',
                    'group'     => 'Group',
                    'honeymoon' => 'Honeymoon',
                    'adventure' => 'Adventure',
                ),
            ),
            'starting_location' => array( 'label' => 'Starting Location', 'type' => 'text' ),
            'ending_location'   => array( 'label' => 'Ending Location', 'type' => 'text' ),
            'price_adult'       => array( 'label' => 'Price per Adult', 'type' => 'number', 'step' => '0.01' ),
            'price_child'       => array( 'label' => 'Price per Child', 'type' => 'number', 'step' => '0.01' ),
            'group_discount'    => array( 'label' => 'Group Discount (optional)', 'type' => 'text' ),
            'seasonal_pricing'  => array( 'label' => 'Seasonal Pricing (optional)', 'type' => 'textarea' ),
            'available_dates'   => array( 'label' => 'Available Dates', 'type' => 'text' ),
            'max_group_size'    => array( 'label' => 'Max Group Size', 'type' => 'number' ),
            'booking_deadline'  => array( 'label' => 'Booking Deadline (e.g. 7 days before)', 'type' => 'text' ),
            // Includes / Excludes as bullet lists (one per line).
            'includes'          => array( 'label' => 'What\'s Included (one per line)', 'type' => 'textarea' ),
            'excludes'          => array( 'label' => 'What\'s Excluded (one per line)', 'type' => 'textarea' ),
            // Media / Contact.
            'gallery_urls'      => array( 'label' => 'Gallery Image URLs (one per line)', 'type' => 'textarea' ),
            'video_url'         => array( 'label' => 'Video URL (optional)', 'type' => 'text' ),
            'contact_phone'     => array( 'label' => 'Contact Phone', 'type' => 'text' ),
            'contact_whatsapp'  => array( 'label' => 'Contact WhatsApp', 'type' => 'text' ),
            'contact_email'     => array( 'label' => 'Contact Email', 'type' => 'email' ),
        );
    }

    /* --------------------------------------------------------------
     * CPT Registration
     * -------------------------------------------------------------- */

    public function register_cpts() {

        // Cars
        register_post_type( 'cars', array(
            'labels' => array(
                'name'          => __( 'Cars', 'trcm' ),
                'singular_name' => __( 'Car', 'trcm' ),
            ),
            'public'             => true,
            'publicly_queryable' => true,
            'has_archive'        => false,
            'show_in_rest'       => true,
            'supports'           => array( 'title', 'thumbnail' ),
            'rewrite'            => array( 'slug' => 'cars' ),
            'menu_icon'          => 'dashicons-car',
        ) );

        // Tours
        register_post_type( 'tours', array(
            'labels' => array(
                'name'          => __( 'Tours', 'trcm' ),
                'singular_name' => __( 'Tour', 'trcm' ),
            ),
            'public'             => true,
            'publicly_queryable' => true,
            'has_archive'        => true,
            'show_in_rest'       => true,
            'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
            'rewrite'            => array( 'slug' => 'tours' ),
            'menu_icon'          => 'dashicons-location-alt',
        ) );

        // Unified Booking CPT (for both cars & tours) – slug "car_bookings" per requirement.
        register_post_type( 'trcm_booking', array(
            'labels' => array(
                'name'          => __( 'Bookings', 'trcm' ),
                'singular_name' => __( 'Booking', 'trcm' ),
            ),
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'supports'           => array( 'title' ),
            'show_in_rest'       => false,
            'rewrite'            => array( 'slug' => 'car_bookings' ),
            'menu_icon'          => 'dashicons-clipboard',
        ) );
    }

    /* --------------------------------------------------------------
     * Meta Boxes
     * -------------------------------------------------------------- */

    public function register_meta_boxes() {
        add_meta_box(
            'trcm_car_details',
            __( 'Car Details', 'trcm' ),
            array( $this, 'render_car_meta_box' ),
            'cars',
            'normal',
            'high'
        );

        add_meta_box(
            'trcm_tour_details',
            __( 'Tour Details (Basic, Pricing, Availability, Media, Contact)', 'trcm' ),
            array( $this, 'render_tour_meta_box' ),
            'tours',
            'normal',
            'high'
        );

        add_meta_box(
            'trcm_tour_itinerary',
            __( 'Itinerary (Day-wise)', 'trcm' ),
            array( $this, 'render_tour_itinerary_meta_box' ),
            'tours',
            'normal',
            'default'
        );

        add_meta_box(
            'trcm_tour_faqs',
            __( 'FAQs', 'trcm' ),
            array( $this, 'render_tour_faqs_meta_box' ),
            'tours',
            'normal',
            'default'
        );

        add_meta_box(
            'trcm_booking_details',
            __( 'Booking Details', 'trcm' ),
            array( $this, 'render_booking_meta_box' ),
            'trcm_booking',
            'normal',
            'default'
        );
    }

    /* ----------------- Cars Meta Box ----------------- */

    public function render_car_meta_box( $post ) {
        wp_nonce_field( 'trcm_save_car_meta', 'trcm_car_meta_nonce' );

        echo '<table class="form-table trcm-meta-table"><tbody>';

        foreach ( $this->car_meta_fields as $key => $field ) {
            $value = get_post_meta( $post->ID, "_trcm_car_{$key}", true );
            $label = esc_html( $field['label'] );
            $type  = $field['type'];

            echo '<tr>';
            echo '<th scope="row"><label for="trcm_car_' . esc_attr( $key ) . '">' . $label . '</label></th>';
            echo '<td>';

            switch ( $type ) {
                case 'text':
                case 'email':
                case 'number':
                case 'date':
                    $step = ! empty( $field['step'] ) ? ' step="' . esc_attr( $field['step'] ) . '"' : '';
                    echo '<input type="' . esc_attr( $type ) . '" id="trcm_car_' . esc_attr( $key ) . '" name="trcm_car_' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '"' . $step . ' class="regular-text" />';
                    break;

                case 'textarea':
                    echo '<textarea id="trcm_car_' . esc_attr( $key ) . '" name="trcm_car_' . esc_attr( $key ) . '" rows="3" class="large-text">' . esc_textarea( $value ) . '</textarea>';
                    break;

                case 'select':
                    echo '<select id="trcm_car_' . esc_attr( $key ) . '" name="trcm_car_' . esc_attr( $key ) . '">';
                    if ( ! empty( $field['options'] ) && is_array( $field['options'] ) ) {
                        foreach ( $field['options'] as $opt_value => $opt_label ) {
                            // If numeric keys, use value as label.
                            if ( is_int( $opt_value ) ) {
                                $opt_value = $opt_label;
                            }
                            echo '<option value="' . esc_attr( $opt_value ) . '" ' . selected( $value, $opt_value, false ) . '>' . esc_html( $opt_label ) . '</option>';
                        }
                    }
                    echo '</select>';
                    break;
            }

            echo '</td></tr>';
        }

        echo '</tbody></table>';
    }

    /* ----------------- Tours Meta Box ----------------- */

    public function render_tour_meta_box( $post ) {
        wp_nonce_field( 'trcm_save_tour_meta', 'trcm_tour_meta_nonce' );

        echo '<table class="form-table trcm-meta-table"><tbody>';

        foreach ( $this->tour_meta_fields as $key => $field ) {
            $value = get_post_meta( $post->ID, "_trcm_tour_{$key}", true );
            $label = esc_html( $field['label'] );
            $type  = $field['type'];

            echo '<tr>';
            echo '<th scope="row"><label for="trcm_tour_' . esc_attr( $key ) . '">' . $label . '</label></th>';
            echo '<td>';

            switch ( $type ) {
                case 'text':
                case 'email':
                case 'number':
                    $step = ! empty( $field['step'] ) ? ' step="' . esc_attr( $field['step'] ) . '"' : '';
                    echo '<input type="' . esc_attr( $type ) . '" id="trcm_tour_' . esc_attr( $key ) . '" name="trcm_tour_' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '"' . $step . ' class="regular-text" />';
                    break;

                case 'textarea':
                    echo '<textarea id="trcm_tour_' . esc_attr( $key ) . '" name="trcm_tour_' . esc_attr( $key ) . '" rows="3" class="large-text">' . esc_textarea( $value ) . '</textarea>';
                    break;

                case 'select':
                    echo '<select id="trcm_tour_' . esc_attr( $key ) . '" name="trcm_tour_' . esc_attr( $key ) . '">';
                    if ( ! empty( $field['options'] ) && is_array( $field['options'] ) ) {
                        foreach ( $field['options'] as $opt_value => $opt_label ) {
                            if ( is_int( $opt_value ) ) {
                                $opt_value = $opt_label;
                            }
                            echo '<option value="' . esc_attr( $opt_value ) . '" ' . selected( $value, $opt_value, false ) . '>' . esc_html( $opt_label ) . '</option>';
                        }
                    }
                    echo '</select>';
                    break;
            }

            echo '</td></tr>';
        }

        echo '</tbody></table>';
    }

    /* ----------------- Tour Itinerary Meta Box ----------------- */

    public function render_tour_itinerary_meta_box( $post ) {
        wp_nonce_field( 'trcm_save_tour_itinerary', 'trcm_tour_itinerary_nonce' );
        $itinerary = get_post_meta( $post->ID, '_trcm_tour_itinerary', true );
        if ( ! is_array( $itinerary ) ) {
            $itinerary = array();
        }
        ?>
        <div id="trcm-itinerary-wrapper">
            <p>Day-wise itinerary. Click "Add Day" to add more.</p>
            <div id="trcm-itinerary-rows">
                <?php
                if ( empty( $itinerary ) ) {
                    $itinerary[] = array(
                        'day_title'   => '',
                        'description' => '',
                        'meals'       => '',
                        'stay'        => '',
                    );
                }
                foreach ( $itinerary as $index => $row ) :
                    $day_title   = isset( $row['day_title'] ) ? $row['day_title'] : '';
                    $description = isset( $row['description'] ) ? $row['description'] : '';
                    $meals       = isset( $row['meals'] ) ? $row['meals'] : '';
                    $stay        = isset( $row['stay'] ) ? $row['stay'] : '';
                    ?>
                    <div class="trcm-itinerary-row">
                        <p>
                            <label>Day Title<br/>
                                <input type="text" name="trcm_tour_itinerary[<?php echo esc_attr( $index ); ?>][day_title]" value="<?php echo esc_attr( $day_title ); ?>" class="widefat">
                            </label>
                        </p>
                        <p>
                            <label>Description<br/>
                                <textarea name="trcm_tour_itinerary[<?php echo esc_attr( $index ); ?>][description]" rows="3" class="widefat"><?php echo esc_textarea( $description ); ?></textarea>
                            </label>
                        </p>
                        <p>
                            <label>Meals Included<br/>
                                <input type="text" name="trcm_tour_itinerary[<?php echo esc_attr( $index ); ?>][meals]" value="<?php echo esc_attr( $meals ); ?>" class="widefat" placeholder="Breakfast, Lunch, Dinner">
                            </label>
                        </p>
                        <p>
                            <label>Stay (Hotel/Camp)<br/>
                                <input type="text" name="trcm_tour_itinerary[<?php echo esc_attr( $index ); ?>][stay]" value="<?php echo esc_attr( $stay ); ?>" class="widefat">
                            </label>
                        </p>
                        <button type="button" class="button trcm-remove-itinerary-row">Remove Day</button>
                        <hr/>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="button button-primary" id="trcm-add-itinerary-row">Add Day</button>
        </div>

        <script>
        (function($){
            $(document).ready(function(){
                var $wrapper = $('#trcm-itinerary-rows');
                $('#trcm-add-itinerary-row').on('click', function(){
                    var index = $wrapper.find('.trcm-itinerary-row').length;
                    var tpl = '<div class="trcm-itinerary-row">' +
                        '<p><label>Day Title<br/>' +
                        '<input type="text" name="trcm_tour_itinerary['+index+'][day_title]" value="" class="widefat"></label></p>' +
                        '<p><label>Description<br/>' +
                        '<textarea name="trcm_tour_itinerary['+index+'][description]" rows="3" class="widefat"></textarea></label></p>' +
                        '<p><label>Meals Included<br/>' +
                        '<input type="text" name="trcm_tour_itinerary['+index+'][meals]" value="" class="widefat" placeholder="Breakfast, Lunch, Dinner"></label></p>' +
                        '<p><label>Stay (Hotel/Camp)<br/>' +
                        '<input type="text" name="trcm_tour_itinerary['+index+'][stay]" value="" class="widefat"></label></p>' +
                        '<button type="button" class="button trcm-remove-itinerary-row">Remove Day</button><hr/></div>';
                    $wrapper.append(tpl);
                });

                $wrapper.on('click', '.trcm-remove-itinerary-row', function(){
                    if( $wrapper.find('.trcm-itinerary-row').length > 1 ) {
                        $(this).closest('.trcm-itinerary-row').remove();
                    }
                });
            });
        })(jQuery);
        </script>
        <?php
    }

    /* ----------------- Tour FAQs Meta Box ----------------- */

    public function render_tour_faqs_meta_box( $post ) {
        wp_nonce_field( 'trcm_save_tour_faqs', 'trcm_tour_faqs_nonce' );
        $faqs = get_post_meta( $post->ID, '_trcm_tour_faqs', true );
        if ( ! is_array( $faqs ) ) {
            $faqs = array();
        }
        ?>
        <div id="trcm-faqs-wrapper">
            <p>Frequently Asked Questions. Click "Add FAQ" to add more.</p>
            <div id="trcm-faqs-rows">
                <?php
                if ( empty( $faqs ) ) {
                    $faqs[] = array( 'question' => '', 'answer' => '' );
                }
                foreach ( $faqs as $index => $row ) :
                    $question = isset( $row['question'] ) ? $row['question'] : '';
                    $answer   = isset( $row['answer'] ) ? $row['answer'] : '';
                    ?>
                    <div class="trcm-faq-row">
                        <p>
                            <label>Question<br/>
                                <input type="text" name="trcm_tour_faqs[<?php echo esc_attr( $index ); ?>][question]" value="<?php echo esc_attr( $question ); ?>" class="widefat">
                            </label>
                        </p>
                        <p>
                            <label>Answer<br/>
                                <textarea name="trcm_tour_faqs[<?php echo esc_attr( $index ); ?>][answer]" rows="3" class="widefat"><?php echo esc_textarea( $answer ); ?></textarea>
                            </label>
                        </p>
                        <button type="button" class="button trcm-remove-faq-row">Remove FAQ</button>
                        <hr/>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="button button-primary" id="trcm-add-faq-row">Add FAQ</button>
        </div>

        <script>
        (function($){
            $(document).ready(function(){
                var $wrapper = $('#trcm-faqs-rows');
                $('#trcm-add-faq-row').on('click', function(){
                    var index = $wrapper.find('.trcm-faq-row').length;
                    var tpl = '<div class="trcm-faq-row">' +
                        '<p><label>Question<br/>' +
                        '<input type="text" name="trcm_tour_faqs['+index+'][question]" value="" class="widefat"></label></p>' +
                        '<p><label>Answer<br/>' +
                        '<textarea name="trcm_tour_faqs['+index+'][answer]" rows="3" class="widefat"></textarea></label></p>' +
                        '<button type="button" class="button trcm-remove-faq-row">Remove FAQ</button><hr/></div>';
                    $wrapper.append(tpl);
                });

                $wrapper.on('click', '.trcm-remove-faq-row', function(){
                    if( $wrapper.find('.trcm-faq-row').length > 1 ) {
                        $(this).closest('.trcm-faq-row').remove();
                    }
                });
            });
        })(jQuery);
        </script>
        <?php
    }

    /* ----------------- Booking Meta Box (read-only) ----------------- */

    public function render_booking_meta_box( $post ) {
        $meta = get_post_meta( $post->ID );

        echo '<table class="form-table"><tbody>';
        foreach ( $meta as $key => $values ) {
            if ( strpos( $key, '_trcm_booking_' ) !== 0 ) {
                continue;
            }
            $label = ucwords( str_replace( '_', ' ', substr( $key, strlen( '_trcm_booking_' ) ) ) );
            $val   = isset( $values[0] ) ? $values[0] : '';
            echo '<tr>';
            echo '<th scope="row">' . esc_html( $label ) . '</th>';
            echo '<td><code>' . esc_html( $val ) . '</code></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
        echo '<p class="description">Bookings are created via frontend forms. Fields here are read‑only.</p>';
    }

    /* ----------------- Save Meta ----------------- */

    public function save_meta_boxes( $post_id, $post ) {

        // Autosave / revisions / permissions
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( $post->post_type === 'cars' ) {
            if ( ! isset( $_POST['trcm_car_meta_nonce'] ) || ! wp_verify_nonce( $_POST['trcm_car_meta_nonce'], 'trcm_save_car_meta' ) ) {
                return;
            }
            if ( ! current_user_can( 'edit_post', $post_id ) ) {
                return;
            }
            foreach ( $this->car_meta_fields as $key => $field ) {
                $form_key = 'trcm_car_' . $key;
                if ( isset( $_POST[ $form_key ] ) ) {
                    $value = $this->sanitize_field( $_POST[ $form_key ], $field['type'] );
                    update_post_meta( $post_id, "_trcm_car_{$key}", $value );
                } else {
                    delete_post_meta( $post_id, "_trcm_car_{$key}" );
                }
            }
        }

        if ( $post->post_type === 'tours' ) {

            // Basic meta.
            if ( isset( $_POST['trcm_tour_meta_nonce'] ) && wp_verify_nonce( $_POST['trcm_tour_meta_nonce'], 'trcm_save_tour_meta' ) ) {
                if ( current_user_can( 'edit_post', $post_id ) ) {
                    foreach ( $this->tour_meta_fields as $key => $field ) {
                        $form_key = 'trcm_tour_' . $key;
                        if ( isset( $_POST[ $form_key ] ) ) {
                            $value = $this->sanitize_field( $_POST[ $form_key ], $field['type'] );
                            update_post_meta( $post_id, "_trcm_tour_{$key}", $value );
                        } else {
                            delete_post_meta( $post_id, "_trcm_tour_{$key}" );
                        }
                    }
                }
            }

            // Itinerary.
            if ( isset( $_POST['trcm_tour_itinerary_nonce'] ) && wp_verify_nonce( $_POST['trcm_tour_itinerary_nonce'], 'trcm_save_tour_itinerary' ) ) {
                if ( isset( $_POST['trcm_tour_itinerary'] ) && is_array( $_POST['trcm_tour_itinerary'] ) ) {
                    $clean = array();
                    foreach ( $_POST['trcm_tour_itinerary'] as $row ) {
                        if ( empty( $row['day_title'] ) && empty( $row['description'] ) ) {
                            continue;
                        }
                        $clean[] = array(
                            'day_title'   => sanitize_text_field( $row['day_title'] ?? '' ),
                            'description' => wp_kses_post( $row['description'] ?? '' ),
                            'meals'       => sanitize_text_field( $row['meals'] ?? '' ),
                            'stay'        => sanitize_text_field( $row['stay'] ?? '' ),
                        );
                    }
                    update_post_meta( $post_id, '_trcm_tour_itinerary', $clean );
                } else {
                    delete_post_meta( $post_id, '_trcm_tour_itinerary' );
                }
            }

            // FAQs.
            if ( isset( $_POST['trcm_tour_faqs_nonce'] ) && wp_verify_nonce( $_POST['trcm_tour_faqs_nonce'], 'trcm_save_tour_faqs' ) ) {
                if ( isset( $_POST['trcm_tour_faqs'] ) && is_array( $_POST['trcm_tour_faqs'] ) ) {
                    $clean = array();
                    foreach ( $_POST['trcm_tour_faqs'] as $row ) {
                        if ( empty( $row['question'] ) && empty( $row['answer'] ) ) {
                            continue;
                        }
                        $clean[] = array(
                            'question' => sanitize_text_field( $row['question'] ?? '' ),
                            'answer'   => wp_kses_post( $row['answer'] ?? '' ),
                        );
                    }
                    update_post_meta( $post_id, '_trcm_tour_faqs', $clean );
                } else {
                    delete_post_meta( $post_id, '_trcm_tour_faqs' );
                }
            }
        }
    }

    private function sanitize_field( $value, $type ) {
        switch ( $type ) {
            case 'email':
                return sanitize_email( $value );
            case 'number':
                return is_numeric( $value ) ? $value : '';
            case 'textarea':
                return wp_kses_post( $value );
            case 'date':
            case 'text':
            case 'select':
            default:
                return sanitize_text_field( $value );
        }
    }

    /* --------------------------------------------------------------
     * Frontend Assets
     * -------------------------------------------------------------- */

    public function enqueue_assets() {
        wp_enqueue_style(
            'trcm-front',
            TRCM_URL . 'assets/css/front.css',
            array(),
            TRCM_VERSION
        );

        wp_enqueue_script(
            'trcm-front',
            TRCM_URL . 'assets/js/front.js',
            array( 'jquery' ),
            TRCM_VERSION,
            true
        );

        wp_localize_script( 'trcm-front', 'TRCM', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'trcm_ajax_nonce' ),
        ) );
    }

    /* --------------------------------------------------------------
     * Shortcodes
     * -------------------------------------------------------------- */

    /**
     * [car_grid]
     * Optional attributes (basic): type, seats, transmission, posts_per_page
     */
    public function shortcode_car_grid( $atts ) {
        $atts = shortcode_atts( array(
            'type'           => '',
            'seats'          => '',
            'transmission'   => '',
            'posts_per_page' => 12,
        ), $atts, 'car_grid' );

        $meta_query = array( 'relation' => 'AND' );

        if ( ! empty( $atts['type'] ) ) {
            $meta_query[] = array(
                'key'   => '_trcm_car_car_type',
                'value' => sanitize_text_field( $atts['type'] ),
            );
        }
        if ( ! empty( $atts['seats'] ) ) {
            $meta_query[] = array(
                'key'     => '_trcm_car_seating_capacity',
                'value'   => intval( $atts['seats'] ),
                'compare' => '>=',
                'type'    => 'NUMERIC',
            );
        }
        if ( ! empty( $atts['transmission'] ) ) {
            $meta_query[] = array(
                'key'   => '_trcm_car_transmission',
                'value' => sanitize_text_field( $atts['transmission'] ),
            );
        }

        $args = array(
            'post_type'      => 'cars',
            'post_status'    => 'publish',
            'posts_per_page' => intval( $atts['posts_per_page'] ),
        );
        if ( count( $meta_query ) > 1 ) {
            $args['meta_query'] = $meta_query;
        }

        $q = new WP_Query( $args );

        ob_start();
        if ( $q->have_posts() ) {
            echo '<div class="trcm-grid trcm-car-grid">';
            while ( $q->have_posts() ) {
                $q->the_post();
                $id    = get_the_ID();
                $title = get_the_title();
                $thumb = get_the_post_thumbnail_url( $id, 'medium' );
                if ( ! $thumb ) {
                    $thumb = 'https://via.placeholder.com/600x400?text=Car';
                }

                $price_per_day    = get_post_meta( $id, '_trcm_car_price_per_day', true );
                $car_type         = get_post_meta( $id, '_trcm_car_car_type', true );
                $seats            = get_post_meta( $id, '_trcm_car_seating_capacity', true );
                $transmission     = get_post_meta( $id, '_trcm_car_transmission', true );
                $availability     = get_post_meta( $id, '_trcm_car_availability', true );

                echo '<div class="trcm-card trcm-car-card" data-car-id="' . esc_attr( $id ) . '">';
                echo '<div class="trcm-card-image"><img src="' . esc_url( $thumb ) . '" alt="' . esc_attr( $title ) . '"></div>';
                echo '<div class="trcm-card-body">';
                echo '<h3 class="trcm-card-title">' . esc_html( $title ) . '</h3>';

                if ( $price_per_day !== '' ) {
                    echo '<div class="trcm-car-price">' . esc_html__( 'From', 'trcm' ) . ' <span>' . esc_html( $price_per_day ) . '</span> / ' . esc_html__( 'day', 'trcm' ) . '</div>';
                }

                echo '<ul class="trcm-car-specs">';
                if ( $car_type ) {
                    echo '<li>' . esc_html( $car_type ) . '</li>';
                }
                if ( $seats ) {
                    echo '<li>' . esc_html( $seats ) . ' ' . esc_html__( 'Seats', 'trcm' ) . '</li>';
                }
                if ( $transmission ) {
                    echo '<li>' . esc_html( $transmission ) . '</li>';
                }
                if ( $availability === 'not_available' ) {
                    echo '<li class="trcm-car-unavailable">' . esc_html__( 'Not Available', 'trcm' ) . '</li>';
                }
                echo '</ul>';

                echo '<button class="trcm-btn trcm-book-now" data-car-id="' . esc_attr( $id ) . '">' . esc_html__( 'Book Now', 'trcm' ) . '</button>';
                echo '</div></div>';
            }
            echo '</div>';
            wp_reset_postdata();
        } else {
            echo '<p>' . esc_html__( 'No cars found.', 'trcm' ) . '</p>';
        }

        return ob_get_clean();
    }

    /**
     * [tour_grid]
     * Optional attributes: posts_per_page
     */
    public function shortcode_tour_grid( $atts ) {
        $atts = shortcode_atts( array(
            'posts_per_page' => 12,
        ), $atts, 'tour_grid' );

        $q = new WP_Query( array(
            'post_type'      => 'tours',
            'post_status'    => 'publish',
            'posts_per_page' => intval( $atts['posts_per_page'] ),
        ) );

        ob_start();
        if ( $q->have_posts() ) {
            echo '<div class="trcm-grid trcm-tour-grid">';
            while ( $q->have_posts() ) {
                $q->the_post();
                $id    = get_the_ID();
                $title = get_the_title();
                $thumb = get_the_post_thumbnail_url( $id, 'medium' );
                if ( ! $thumb ) {
                    $thumb = 'https://via.placeholder.com/600x400?text=Tour';
                }

                $duration   = get_post_meta( $id, '_trcm_tour_duration', true );
                $price_adult = get_post_meta( $id, '_trcm_tour_price_adult', true );

                echo '<div class="trcm-card trcm-tour-card">';
                echo '<a href="' . esc_url( get_permalink( $id ) ) . '" class="trcm-card-image-link"><img src="' . esc_url( $thumb ) . '" alt="' . esc_attr( $title ) . '"></a>';
                echo '<div class="trcm-card-body">';
                echo '<h3 class="trcm-card-title"><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $title ) . '</a></h3>';

                if ( $duration ) {
                    echo '<div class="trcm-tour-duration">' . esc_html( $duration ) . '</div>';
                }
                if ( $price_adult !== '' ) {
                    echo '<div class="trcm-tour-price">' . esc_html__( 'From', 'trcm' ) . ' <span>' . esc_html( $price_adult ) . '</span> ' . esc_html__( 'per adult', 'trcm' ) . '</div>';
                }

                echo '<a href="' . esc_url( get_permalink( $id ) ) . '" class="trcm-btn trcm-tour-view">' . esc_html__( 'View Details', 'trcm' ) . '</a>';
                echo '</div></div>';
            }
            echo '</div>';
            wp_reset_postdata();
        } else {
            echo '<p>' . esc_html__( 'No tours found.', 'trcm' ) . '</p>';
        }

        return ob_get_clean();
    }

    /* --------------------------------------------------------------
     * Modal Markup (Car Booking)
     * -------------------------------------------------------------- */

    public function output_car_modal_markup() {
        ?>
        <div id="trcm-car-modal" class="trcm-modal" aria-hidden="true">
            <div class="trcm-modal-overlay"></div>
            <div class="trcm-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="trcm-car-modal-title">
                <button class="trcm-modal-close" type="button" aria-label="<?php esc_attr_e( 'Close', 'trcm' ); ?>">×</button>
                <div class="trcm-modal-content">
                    <div class="trcm-modal-car-details" id="trcm-modal-car-details">
                        <!-- Car details loaded via AJAX -->
                    </div>
                    <div class="trcm-modal-booking-form">
                        <h3><?php esc_html_e( 'Book This Car', 'trcm' ); ?></h3>
                        <form id="trcm-car-booking-form">
                            <input type="hidden" name="action" value="trcm_submit_car_booking">
                            <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'trcm_ajax_nonce' ) ); ?>">
                            <input type="hidden" name="car_id" id="trcm_booking_car_id" value="">

                            <p>
                                <label><?php esc_html_e( 'Name', 'trcm' ); ?>*</label>
                                <input type="text" name="name" required>
                            </p>
                            <p>
                                <label><?php esc_html_e( 'Email', 'trcm' ); ?>*</label>
                                <input type="email" name="email" required>
                            </p>
                            <p>
                                <label><?php esc_html_e( 'Phone', 'trcm' ); ?>*</label>
                                <input type="text" name="phone" required>
                            </p>
                            <p>
                                <label><?php esc_html_e( 'Pickup Date', 'trcm' ); ?>*</label>
                                <input type="date" name="pickup_date" required>
                            </p>
                            <p>
                                <label><?php esc_html_e( 'Drop-off Date', 'trcm' ); ?>*</label>
                                <input type="date" name="dropoff_date" required>
                            </p>
                            <p>
                                <label><?php esc_html_e( 'Pickup Location', 'trcm' ); ?>*</label>
                                <input type="text" name="pickup_location" required>
                            </p>
                            <p>
                                <label><?php esc_html_e( 'Message', 'trcm' ); ?></label>
                                <textarea name="message" rows="3"></textarea>
                            </p>

                            <button type="submit" class="trcm-btn trcm-btn-primary"><?php esc_html_e( 'Submit Booking', 'trcm' ); ?></button>
                            <div class="trcm-booking-response" id="trcm-car-booking-response"></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /* --------------------------------------------------------------
     * Block Single Car Detail Page
     * -------------------------------------------------------------- */

    public function maybe_block_car_single() {
        if ( is_singular( 'cars' ) ) {
            // No single page for cars – redirect to home or 404.
            wp_redirect( home_url() );
            exit;
        }
    }

    /* --------------------------------------------------------------
     * Single Tour Template
     * -------------------------------------------------------------- */

    public function tour_single_template( $template ) {
        if ( is_singular( 'tours' ) ) {
            $plugin_template = TRCM_PATH . 'templates/single-tour.php';
            if ( file_exists( $plugin_template ) ) {
                return $plugin_template;
            }
        }
        return $template;
    }

    /* --------------------------------------------------------------
     * AJAX: Get Car Details for Modal
     * -------------------------------------------------------------- */

    public function ajax_get_car() {
        check_ajax_referer( 'trcm_ajax_nonce', 'nonce' );

        $car_id = isset( $_POST['car_id'] ) ? absint( $_POST['car_id'] ) : 0;
        if ( ! $car_id ) {
            wp_send_json_error( array( 'message' => 'Invalid car ID.' ) );
        }

        $post = get_post( $car_id );
        if ( ! $post || $post->post_type !== 'cars' ) {
            wp_send_json_error( array( 'message' => 'Car not found.' ) );
        }

        $title       = get_the_title( $car_id );
        $thumb       = get_the_post_thumbnail_url( $car_id, 'large' );
        if ( ! $thumb ) {
            $thumb = 'https://via.placeholder.com/800x500?text=Car';
        }
        $brand       = get_post_meta( $car_id, '_trcm_car_brand', true );
        $model       = get_post_meta( $car_id, '_trcm_car_model', true );
        $year        = get_post_meta( $car_id, '_trcm_car_year', true );
        $car_type    = get_post_meta( $car_id, '_trcm_car_car_type', true );
        $trans       = get_post_meta( $car_id, '_trcm_car_transmission', true );
        $fuel        = get_post_meta( $car_id, '_trcm_car_fuel_type', true );
        $seats       = get_post_meta( $car_id, '_trcm_car_seating_capacity', true );
        $luggage     = get_post_meta( $car_id, '_trcm_car_luggage_capacity', true );
        $price_day   = get_post_meta( $car_id, '_trcm_car_price_per_day', true );
        $price_week  = get_post_meta( $car_id, '_trcm_car_price_per_week', true );
        $driver_inc  = get_post_meta( $car_id, '_trcm_car_driver_included', true );
        $fuel_inc    = get_post_meta( $car_id, '_trcm_car_fuel_included', true );
        $deposit     = get_post_meta( $car_id, '_trcm_car_security_deposit', true );
        $extra       = get_post_meta( $car_id, '_trcm_car_extra_charges', true );
        $gallery_raw = get_post_meta( $car_id, '_trcm_car_gallery_urls', true );

        ob_start();
        ?>
        <div class="trcm-modal-car-header">
            <img src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( $title ); ?>">
            <div>
                <h2 id="trcm-car-modal-title"><?php echo esc_html( $title ); ?></h2>
                <p>
                    <?php if ( $brand || $model ) : ?>
                        <?php echo esc_html( trim( $brand . ' ' . $model ) ); ?>
                    <?php endif; ?>
                    <?php if ( $year ) : ?>
                        (<?php echo esc_html( $year ); ?>)
                    <?php endif; ?>
                </p>
                <?php if ( $price_day !== '' ) : ?>
                    <p class="trcm-modal-price"><?php esc_html_e( 'Price per Day:', 'trcm' ); ?> <strong><?php echo esc_html( $price_day ); ?></strong></p>
                <?php endif; ?>
                <?php if ( $price_week !== '' ) : ?>
                    <p class="trcm-modal-price"><?php esc_html_e( 'Price per Week:', 'trcm' ); ?> <strong><?php echo esc_html( $price_week ); ?></strong></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="trcm-modal-car-specs">
            <h4><?php esc_html_e( 'Specifications', 'trcm' ); ?></h4>
            <ul>
                <?php if ( $car_type ) : ?><li><?php esc_html_e( 'Type:', 'trcm' ); ?> <?php echo esc_html( $car_type ); ?></li><?php endif; ?>
                <?php if ( $trans ) : ?><li><?php esc_html_e( 'Transmission:', 'trcm' ); ?> <?php echo esc_html( $trans ); ?></li><?php endif; ?>
                <?php if ( $fuel ) : ?><li><?php esc_html_e( 'Fuel:', 'trcm' ); ?> <?php echo esc_html( $fuel ); ?></li><?php endif; ?>
                <?php if ( $seats ) : ?><li><?php esc_html_e( 'Seats:', 'trcm' ); ?> <?php echo esc_html( $seats ); ?></li><?php endif; ?>
                <?php if ( $luggage ) : ?><li><?php esc_html_e( 'Luggage:', 'trcm' ); ?> <?php echo esc_html( $luggage ); ?></li><?php endif; ?>
                <?php if ( $driver_inc ) : ?><li><?php esc_html_e( 'Driver Included:', 'trcm' ); ?> <?php echo $driver_inc === 'yes' ? esc_html__( 'Yes', 'trcm' ) : esc_html__( 'No', 'trcm' ); ?></li><?php endif; ?>
                <?php if ( $fuel_inc ) : ?><li><?php esc_html_e( 'Fuel Included:', 'trcm' ); ?> <?php echo $fuel_inc === 'yes' ? esc_html__( 'Yes', 'trcm' ) : esc_html__( 'No', 'trcm' ); ?></li><?php endif; ?>
                <?php if ( $deposit !== '' ) : ?><li><?php esc_html_e( 'Security Deposit:', 'trcm' ); ?> <?php echo esc_html( $deposit ); ?></li><?php endif; ?>
                <?php if ( $extra ) : ?><li><?php esc_html_e( 'Extra Charges:', 'trcm' ); ?> <?php echo esc_html( $extra ); ?></li><?php endif; ?>
            </ul>
        </div>

        <?php if ( $gallery_raw ) :
            $urls = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $gallery_raw ) ) );
            if ( ! empty( $urls ) ) : ?>
                <div class="trcm-modal-car-gallery">
                    <h4><?php esc_html_e( 'Gallery', 'trcm' ); ?></h4>
                    <div class="trcm-gallery-grid">
                        <?php foreach ( $urls as $url ) : ?>
                            <figure><img src="<?php echo esc_url( $url ); ?>" alt=""></figure>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif;
        endif; ?>

        <?php
        $html = ob_get_clean();
        wp_send_json_success( array(
            'html'   => $html,
            'car_id' => $car_id,
        ) );
    }

    /* --------------------------------------------------------------
     * AJAX: Submit Car Booking
     * -------------------------------------------------------------- */

    public function ajax_submit_car_booking() {
        $this->handle_booking_submission( 'car' );
    }

    /* --------------------------------------------------------------
     * AJAX: Submit Tour Booking
     * -------------------------------------------------------------- */

    public function ajax_submit_tour_booking() {
        $this->handle_booking_submission( 'tour' );
    }

    /**
     * Common booking handler for car/tour.
     */
    private function handle_booking_submission( $type ) {
        check_ajax_referer( 'trcm_ajax_nonce', 'nonce' );

        $id     = isset( $_POST[ $type . '_id' ] ) ? absint( $_POST[ $type . '_id' ] ) : 0;
        // For car modal we used "car_id"; for tour form we'll use "tour_id".
        if ( $type === 'car' && ! $id ) {
            $id = isset( $_POST['car_id'] ) ? absint( $_POST['car_id'] ) : 0;
        }
        if ( $type === 'tour' && ! $id ) {
            $id = isset( $_POST['tour_id'] ) ? absint( $_POST['tour_id'] ) : 0;
        }

        if ( ! $id ) {
            wp_send_json_error( array( 'message' => 'Invalid item ID.' ) );
        }

        $post = get_post( $id );
        if ( ! $post ) {
            wp_send_json_error( array( 'message' => 'Item not found.' ) );
        }
        if ( $type === 'car' && $post->post_type !== 'cars' ) {
            wp_send_json_error( array( 'message' => 'Car not found.' ) );
        }
        if ( $type === 'tour' && $post->post_type !== 'tours' ) {
            wp_send_json_error( array( 'message' => 'Tour not found.' ) );
        }

        $name           = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $email          = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
        $phone          = isset( $_POST['phone'] ) ? sanitize_text_field( $_POST['phone'] ) : '';
        $pickup_date    = isset( $_POST['pickup_date'] ) ? sanitize_text_field( $_POST['pickup_date'] ) : '';
        $dropoff_date   = isset( $_POST['dropoff_date'] ) ? sanitize_text_field( $_POST['dropoff_date'] ) : '';
        $pickup_location= isset( $_POST['pickup_location'] ) ? sanitize_text_field( $_POST['pickup_location'] ) : '';
        $message        = isset( $_POST['message'] ) ? wp_kses_post( $_POST['message'] ) : '';

        // For tours, we'll treat pickup_date/dropoff_date as start/end date if present.

        if ( empty( $name ) || empty( $email ) || empty( $phone ) ) {
            wp_send_json_error( array( 'message' => 'Please fill in all required fields.' ) );
        }

        $item_title = get_the_title( $id );
        $booking_title = sprintf(
            '%s Booking: %s - %s',
            ucfirst( $type ),
            $item_title,
            current_time( 'mysql' )
        );

        $booking_id = wp_insert_post( array(
            'post_type'   => 'trcm_booking',
            'post_status' => 'publish',
            'post_title'  => $booking_title,
        ), true );

        if ( is_wp_error( $booking_id ) ) {
            wp_send_json_error( array( 'message' => 'Could not save booking.' ) );
        }

        // Store meta.
        update_post_meta( $booking_id, '_trcm_booking_type', $type );
        update_post_meta( $booking_id, '_trcm_booking_item_id', $id );
        update_post_meta( $booking_id, '_trcm_booking_item_title', $item_title );
        update_post_meta( $booking_id, '_trcm_booking_name', $name );
        update_post_meta( $booking_id, '_trcm_booking_email', $email );
        update_post_meta( $booking_id, '_trcm_booking_phone', $phone );
        update_post_meta( $booking_id, '_trcm_booking_pickup_date', $pickup_date );
        update_post_meta( $booking_id, '_trcm_booking_dropoff_date', $dropoff_date );
        update_post_meta( $booking_id, '_trcm_booking_pickup_location', $pickup_location );
        update_post_meta( $booking_id, '_trcm_booking_message', $message );

        // Email admin.
        $admin_email = get_option( 'admin_email' );
        $subject     = sprintf( 'New %s booking: %s', ucfirst( $type ), $item_title );

        ob_start();
        ?>
        <p>You have a new <?php echo esc_html( $type ); ?> booking.</p>
        <p><strong>Item:</strong> <?php echo esc_html( $item_title ); ?> (ID: <?php echo esc_html( $id ); ?>)</p>
        <p><strong>Name:</strong> <?php echo esc_html( $name ); ?></p>
        <p><strong>Email:</strong> <?php echo esc_html( $email ); ?></p>
        <p><strong>Phone:</strong> <?php echo esc_html( $phone ); ?></p>
        <?php if ( $pickup_date ) : ?><p><strong>Pickup/Start Date:</strong> <?php echo esc_html( $pickup_date ); ?></p><?php endif; ?>
        <?php if ( $dropoff_date ) : ?><p><strong>Drop‑off/End Date:</strong> <?php echo esc_html( $dropoff_date ); ?></p><?php endif; ?>
        <?php if ( $pickup_location ) : ?><p><strong>Pickup Location:</strong> <?php echo esc_html( $pickup_location ); ?></p><?php endif; ?>
        <?php if ( $message ) : ?><p><strong>Message:</strong><br><?php echo wp_kses_post( nl2br( $message ) ); ?></p><?php endif; ?>
        <p><strong>Booking ID:</strong> <?php echo esc_html( $booking_id ); ?></p>
        <?php
        $body = ob_get_clean();

        wp_mail(
            $admin_email,
            $subject,
            $body,
            array( 'Content-Type: text/html; charset=UTF-8' )
        );

        wp_send_json_success( array(
            'message' => 'Thank you. Your booking has been submitted.',
        ) );
    }
}

// Bootstrap plugin.
TRCM_Plugin::instance();