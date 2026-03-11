<?php
/**
 * Single Tour Template (Plugin)
 *
 * @package TRCM
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

while ( have_posts() ) :
    the_post();
    $id = get_the_ID();

    $duration       = get_post_meta( $id, '_trcm_tour_duration', true );
    $destinations   = get_post_meta( $id, '_trcm_tour_destinations', true );
    $tour_type      = get_post_meta( $id, '_trcm_tour_tour_type', true );
    $start_loc      = get_post_meta( $id, '_trcm_tour_starting_location', true );
    $end_loc        = get_post_meta( $id, '_trcm_tour_ending_location', true );
    $price_adult    = get_post_meta( $id, '_trcm_tour_price_adult', true );
    $price_child    = get_post_meta( $id, '_trcm_tour_price_child', true );
    $group_discount = get_post_meta( $id, '_trcm_tour_group_discount', true );
    $seasonal       = get_post_meta( $id, '_trcm_tour_seasonal_pricing', true );
    $available_dates= get_post_meta( $id, '_trcm_tour_available_dates', true );
    $max_group      = get_post_meta( $id, '_trcm_tour_max_group_size', true );
    $booking_deadline= get_post_meta( $id, '_trcm_tour_booking_deadline', true );
    $includes_raw   = get_post_meta( $id, '_trcm_tour_includes', true );
    $excludes_raw   = get_post_meta( $id, '_trcm_tour_excludes', true );
    $gallery_raw    = get_post_meta( $id, '_trcm_tour_gallery_urls', true );
    $video_url      = get_post_meta( $id, '_trcm_tour_video_url', true );
    $phone          = get_post_meta( $id, '_trcm_tour_contact_phone', true );
    $whatsapp       = get_post_meta( $id, '_trcm_tour_contact_whatsapp', true );
    $email          = get_post_meta( $id, '_trcm_tour_contact_email', true );
    $itinerary      = get_post_meta( $id, '_trcm_tour_itinerary', true );
    $faqs           = get_post_meta( $id, '_trcm_tour_faqs', true );

    $includes = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $includes_raw ) ) );
    $excludes = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $excludes_raw ) ) );
    $gallery  = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $gallery_raw ) ) );
    ?>
    <div class="trcm-single-tour">

        <section class="trcm-tour-hero">
            <div class="trcm-tour-hero-image">
                <?php
                if ( has_post_thumbnail() ) {
                    the_post_thumbnail( 'large' );
                } else {
                    echo '<img src="https://via.placeholder.com/1200x500?text=Tour" alt="">';
                }
                ?>
            </div>
            <div class="trcm-tour-hero-content">
                <h1 class="trcm-tour-title"><?php the_title(); ?></h1>

                <?php if ( $duration ) : ?>
                    <p class="trcm-tour-duration"><?php echo esc_html( $duration ); ?></p>
                <?php endif; ?>

                <div class="trcm-tour-hero-meta">
                    <?php if ( $destinations ) : ?>
                        <div><strong><?php esc_html_e( 'Destinations:', 'trcm' ); ?></strong> <?php echo esc_html( $destinations ); ?></div>
                    <?php endif; ?>
                    <?php if ( $tour_type ) : ?>
                        <div><strong><?php esc_html_e( 'Tour Type:', 'trcm' ); ?></strong> <?php echo esc_html( ucfirst( $tour_type ) ); ?></div>
                    <?php endif; ?>
                    <?php if ( $start_loc ) : ?>
                        <div><strong><?php esc_html_e( 'Starts in:', 'trcm' ); ?></strong> <?php echo esc_html( $start_loc ); ?></div>
                    <?php endif; ?>
                    <?php if ( $end_loc ) : ?>
                        <div><strong><?php esc_html_e( 'Ends in:', 'trcm' ); ?></strong> <?php echo esc_html( $end_loc ); ?></div>
                    <?php endif; ?>
                </div>

                <div class="trcm-tour-hero-pricing">
                    <?php if ( $price_adult !== '' ) : ?>
                        <div class="trcm-tour-price-main"><?php esc_html_e( 'From', 'trcm' ); ?> <span><?php echo esc_html( $price_adult ); ?></span> <?php esc_html_e( 'per adult', 'trcm' ); ?></div>
                    <?php endif; ?>
                    <?php if ( $price_child !== '' ) : ?>
                        <div><?php esc_html_e( 'Per child:', 'trcm' ); ?> <?php echo esc_html( $price_child ); ?></div>
                    <?php endif; ?>
                    <?php if ( $group_discount ) : ?>
                        <div><?php esc_html_e( 'Group discount:', 'trcm' ); ?> <?php echo esc_html( $group_discount ); ?></div>
                    <?php endif; ?>
                    <?php if ( $seasonal ) : ?>
                        <div><?php esc_html_e( 'Seasonal pricing:', 'trcm' ); ?> <?php echo esc_html( $seasonal ); ?></div>
                    <?php endif; ?>
                </div>

                <div class="trcm-tour-availability">
                    <?php if ( $available_dates ) : ?>
                        <div><strong><?php esc_html_e( 'Available dates:', 'trcm' ); ?></strong> <?php echo esc_html( $available_dates ); ?></div>
                    <?php endif; ?>
                    <?php if ( $max_group ) : ?>
                        <div><strong><?php esc_html_e( 'Max group size:', 'trcm' ); ?></strong> <?php echo esc_html( $max_group ); ?></div>
                    <?php endif; ?>
                    <?php if ( $booking_deadline ) : ?>
                        <div><strong><?php esc_html_e( 'Booking deadline:', 'trcm' ); ?></strong> <?php echo esc_html( $booking_deadline ); ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="trcm-tour-main">
            <div class="trcm-tour-content">
                <h2><?php esc_html_e( 'Overview', 'trcm' ); ?></h2>
                <div class="trcm-tour-description">
                    <?php the_content(); ?>
                </div>

                <?php if ( ! empty( $itinerary ) && is_array( $itinerary ) ) : ?>
                    <section class="trcm-tour-section trcm-tour-itinerary">
                        <h2><?php esc_html_e( 'Itinerary', 'trcm' ); ?></h2>
                        <ol class="trcm-itinerary-list">
                            <?php foreach ( $itinerary as $day ) : ?>
                                <li class="trcm-itinerary-day">
                                    <?php if ( ! empty( $day['day_title'] ) ) : ?>
                                        <h3><?php echo esc_html( $day['day_title'] ); ?></h3>
                                    <?php endif; ?>
                                    <?php if ( ! empty( $day['description'] ) ) : ?>
                                        <div class="trcm-itinerary-description"><?php echo wp_kses_post( wpautop( $day['description'] ) ); ?></div>
                                    <?php endif; ?>
                                    <ul class="trcm-itinerary-meta">
                                        <?php if ( ! empty( $day['meals'] ) ) : ?>
                                            <li><strong><?php esc_html_e( 'Meals:', 'trcm' ); ?></strong> <?php echo esc_html( $day['meals'] ); ?></li>
                                        <?php endif; ?>
                                        <?php if ( ! empty( $day['stay'] ) ) : ?>
                                            <li><strong><?php esc_html_e( 'Stay:', 'trcm' ); ?></strong> <?php echo esc_html( $day['stay'] ); ?></li>
                                        <?php endif; ?>
                                    </ul>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </section>
                <?php endif; ?>

                <?php if ( ! empty( $includes ) || ! empty( $excludes ) ) : ?>
                    <section class="trcm-tour-section trcm-tour-includes-excludes">
                        <div class="trcm-two-cols">
                            <?php if ( ! empty( $includes ) ) : ?>
                                <div>
                                    <h2><?php esc_html_e( 'What\'s Included', 'trcm' ); ?></h2>
                                    <ul>
                                        <?php foreach ( $includes as $item ) : ?>
                                            <li><?php echo esc_html( $item ); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            <?php if ( ! empty( $excludes ) ) : ?>
                                <div>
                                    <h2><?php esc_html_e( 'What\'s Excluded', 'trcm' ); ?></h2>
                                    <ul>
                                        <?php foreach ( $excludes as $item ) : ?>
                                            <li><?php echo esc_html( $item ); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ( ! empty( $faqs ) && is_array( $faqs ) ) : ?>
                    <section class="trcm-tour-section trcm-tour-faqs">
                        <h2><?php esc_html_e( 'FAQs', 'trcm' ); ?></h2>
                        <div class="trcm-accordion">
                            <?php foreach ( $faqs as $faq ) :
                                if ( empty( $faq['question'] ) ) {
                                    continue;
                                }
                                ?>
                                <div class="trcm-accordion-item">
                                    <button class="trcm-accordion-header" type="button">
                                        <?php echo esc_html( $faq['question'] ); ?>
                                    </button>
                                    <div class="trcm-accordion-body">
                                        <?php
                                        if ( ! empty( $faq['answer'] ) ) {
                                            echo wp_kses_post( wpautop( $faq['answer'] ) );
                                        }
                                        ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </div>

            <aside class="trcm-tour-sidebar">
                <?php if ( ! empty( $gallery ) ) : ?>
                    <section class="trcm-tour-section trcm-tour-gallery">
                        <h3><?php esc_html_e( 'Gallery', 'trcm' ); ?></h3>
                        <div class="trcm-gallery-grid">
                            <?php foreach ( $gallery as $url ) : ?>
                                <figure><img src="<?php echo esc_url( $url ); ?>" alt=""></figure>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ( $video_url ) : ?>
                    <section class="trcm-tour-section trcm-tour-video">
                        <h3><?php esc_html_e( 'Video', 'trcm' ); ?></h3>
                        <div class="trcm-video-wrapper">
                            <iframe src="<?php echo esc_url( $video_url ); ?>" frameborder="0" allowfullscreen></iframe>
                        </div>
                    </section>
                <?php endif; ?>

                <section class="trcm-tour-section trcm-tour-contact">
                    <h3><?php esc_html_e( 'Contact', 'trcm' ); ?></h3>
                    <ul>
                        <?php if ( $phone ) : ?>
                            <li><strong><?php esc_html_e( 'Phone:', 'trcm' ); ?></strong> <a href="tel:<?php echo esc_attr( $phone ); ?>"><?php echo esc_html( $phone ); ?></a></li>
                        <?php endif; ?>
                        <?php if ( $whatsapp ) : ?>
                            <li><strong><?php esc_html_e( 'WhatsApp:', 'trcm' ); ?></strong> <a href="https://wa.me/<?php echo esc_attr( preg_replace( '/\D+/', '', $whatsapp ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $whatsapp ); ?></a></li>
                        <?php endif; ?>
                        <?php if ( $email ) : ?>
                            <li><strong><?php esc_html_e( 'Email:', 'trcm' ); ?></strong> <a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></li>
                        <?php endif; ?>
                    </ul>
                </section>

                <section class="trcm-tour-section trcm-tour-booking">
                    <h3><?php esc_html_e( 'Book This Tour', 'trcm' ); ?></h3>
                    <form id="trcm-tour-booking-form">
                        <input type="hidden" name="action" value="trcm_submit_tour_booking">
                        <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'trcm_ajax_nonce' ) ); ?>">
                        <input type="hidden" name="tour_id" value="<?php echo esc_attr( $id ); ?>">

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
                            <label><?php esc_html_e( 'Start Date', 'trcm' ); ?></label>
                            <input type="date" name="pickup_date">
                        </p>
                        <p>
                            <label><?php esc_html_e( 'End Date', 'trcm' ); ?></label>
                            <input type="date" name="dropoff_date">
                        </p>
                        <p>
                            <label><?php esc_html_e( 'Message', 'trcm' ); ?></label>
                            <textarea name="message" rows="3"></textarea>
                        </p>

                        <button type="submit" class="trcm-btn trcm-btn-primary"><?php esc_html_e( 'Submit Booking', 'trcm' ); ?></button>
                        <div class="trcm-booking-response" id="trcm-tour-booking-response"></div>
                    </form>
                </section>
            </aside>
        </section>
    </div>
<?php
endwhile;

get_footer();