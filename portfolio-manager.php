<?php
/**
 * Plugin Name: Portfolio Manager
 * Plugin URI: https://example.com
 * Description: Manage portfolio items with categories, galleries, and display via shortcodes
 * Version: 1.0.0
 * Author: hagar gad
 * License: GPL v2 or later
 */

if (!defined('ABSPATH')) exit;

class PortfolioManager {
    
    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('init', array($this, 'register_taxonomy'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_portfolio_meta'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_shortcode('portfolio_slider', array($this, 'portfolio_slider_shortcode'));
        add_shortcode('portfolio_filter', array($this, 'portfolio_filter_shortcode'));
        add_action('portfolio_category_add_form_fields', array($this, 'add_category_icon_field'));
        add_action('portfolio_category_edit_form_fields', array($this, 'edit_category_icon_field'));
        add_action('created_portfolio_category', array($this, 'save_category_icon'));
        add_action('edited_portfolio_category', array($this, 'save_category_icon'));
        add_action('wp_ajax_filter_portfolio', array($this, 'ajax_filter_portfolio'));
        add_action('wp_ajax_nopriv_filter_portfolio', array($this, 'ajax_filter_portfolio'));
        add_filter('template_include', array($this, 'portfolio_template'));
    }
    
    public function register_post_type() {
        $labels = array(
            'name' => 'Portfolio',
            'singular_name' => 'Portfolio',
            'add_new' => 'Add New',
            'add_new_item' => 'Add New Portfolio',
            'edit_item' => 'Edit Portfolio',
            'new_item' => 'New Portfolio',
            'view_item' => 'View Portfolio',
            'search_items' => 'Search Portfolio',
            'not_found' => 'No portfolio found',
            'not_found_in_trash' => 'No portfolio found in trash'
        );
        
        $args = array(
            'labels' => $labels,
            'public' => true,
            'has_archive' => true,
            'publicly_queryable' => true,
            'query_var' => true,
            'rewrite' => array('slug' => 'portfolio'),
            'capability_type' => 'post',
            'hierarchical' => false,
            'supports' => array('title', 'editor', 'thumbnail'),
            'menu_icon' => 'dashicons-portfolio',
            'show_in_rest' => true
        );
        
        register_post_type('portfolio', $args);
    }
    
    public function register_taxonomy() {
        $labels = array(
            'name' => 'Portfolio Categories',
            'singular_name' => 'Portfolio Category',
            'search_items' => 'Search Categories',
            'all_items' => 'All Categories',
            'parent_item' => 'Parent Category',
            'parent_item_colon' => 'Parent Category:',
            'edit_item' => 'Edit Category',
            'update_item' => 'Update Category',
            'add_new_item' => 'Add New Category',
            'new_item_name' => 'New Category Name',
            'menu_name' => 'Categories'
        );
        
        register_taxonomy('portfolio_category', 'portfolio', array(
            'labels' => $labels,
            'hierarchical' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'query_var' => true,
            'rewrite' => array('slug' => 'portfolio-category'),
            'show_in_rest' => true
        ));
    }
    
    public function add_meta_boxes() {
        add_meta_box(
            'portfolio_details',
            'Portfolio Details',
            array($this, 'portfolio_details_callback'),
            'portfolio',
            'normal',
            'high'
        );
        
        add_meta_box(
            'portfolio_gallery',
            'Portfolio Gallery',
            array($this, 'portfolio_gallery_callback'),
            'portfolio',
            'normal',
            'high'
        );
        
        add_meta_box(
            'portfolio_info',
            'Portfolio Information',
            array($this, 'portfolio_info_callback'),
            'portfolio',
            'side',
            'default'
        );
    }
    
    public function portfolio_details_callback($post) {
        wp_nonce_field('portfolio_details_nonce', 'portfolio_details_nonce_field');
        
        $short_desc = get_post_meta($post->ID, '_portfolio_short_description', true);
        $location = get_post_meta($post->ID, '_portfolio_location', true);
        
        echo '<p><label for="portfolio_short_description"><strong>Short Description:</strong></label></p>';
        echo '<textarea id="portfolio_short_description" name="portfolio_short_description" rows="3" style="width:100%;">' . esc_textarea($short_desc) . '</textarea>';
        
        echo '<p style="margin-top:15px;"><label for="portfolio_location"><strong>Location:</strong></label></p>';
        echo '<input type="text" id="portfolio_location" name="portfolio_location" value="' . esc_attr($location) . '" style="width:100%;" />';
        
        echo '<p style="margin-top:10px;"><em>Note: Long description is the main content editor above.</em></p>';
    }
    
    public function portfolio_info_callback($post) {
        wp_nonce_field('portfolio_info_nonce', 'portfolio_info_nonce_field');
        
        $year = get_post_meta($post->ID, '_portfolio_year', true);
        
        echo '<p><label for="portfolio_year"><strong>Year:</strong></label></p>';
        echo '<input type="text" id="portfolio_year" name="portfolio_year" value="' . esc_attr($year) . '" style="width:100%;" placeholder="2024" />';
    }
    
    public function portfolio_gallery_callback($post) {
        wp_nonce_field('portfolio_gallery_nonce', 'portfolio_gallery_nonce_field');
        
        $gallery_ids = get_post_meta($post->ID, '_portfolio_gallery', true);
        ?>
        <div class="portfolio-gallery-container">
            <input type="hidden" id="portfolio_gallery_ids" name="portfolio_gallery_ids" value="<?php echo esc_attr($gallery_ids); ?>" />
            <button type="button" class="button portfolio-gallery-add">Add Images</button>
            <button type="button" class="button portfolio-gallery-clear">Clear All</button>
            <ul class="portfolio-gallery-images">
                <?php
                if ($gallery_ids) {
                    $ids = explode(',', $gallery_ids);
                    foreach ($ids as $id) {
                        if ($id) {
                            $image = wp_get_attachment_image_src($id, 'thumbnail');
                            echo '<li data-id="' . esc_attr($id) . '">';
                            echo '<img src="' . esc_url($image[0]) . '" />';
                            echo '<span class="remove-image">×</span>';
                            echo '</li>';
                        }
                    }
                }
                ?>
            </ul>
        </div>
        <style>
            .portfolio-gallery-images {
                list-style: none;
                margin: 15px 0;
                padding: 0;
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
            }
            .portfolio-gallery-images li {
                position: relative;
                width: 100px;
                height: 100px;
                border: 1px solid #ddd;
                cursor: move;
            }
            .portfolio-gallery-images li img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }
            .portfolio-gallery-images li .remove-image {
                position: absolute;
                top: -8px;
                right: -8px;
                background: #dc3232;
                color: white;
                border-radius: 50%;
                width: 20px;
                height: 20px;
                text-align: center;
                line-height: 20px;
                cursor: pointer;
                font-weight: bold;
            }
        </style>
        <?php
    }
    
    public function save_portfolio_meta($post_id) {
        // Check details nonce
        if (isset($_POST['portfolio_details_nonce_field']) && 
            wp_verify_nonce($_POST['portfolio_details_nonce_field'], 'portfolio_details_nonce')) {
            
            if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
            if (!current_user_can('edit_post', $post_id)) return;
            
            if (isset($_POST['portfolio_short_description'])) {
                update_post_meta($post_id, '_portfolio_short_description', sanitize_textarea_field($_POST['portfolio_short_description']));
            }
            
            if (isset($_POST['portfolio_location'])) {
                update_post_meta($post_id, '_portfolio_location', sanitize_text_field($_POST['portfolio_location']));
            }
        }
        
        // Check info nonce
        if (isset($_POST['portfolio_info_nonce_field']) && 
            wp_verify_nonce($_POST['portfolio_info_nonce_field'], 'portfolio_info_nonce')) {
            
            if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
            if (!current_user_can('edit_post', $post_id)) return;
            
            if (isset($_POST['portfolio_year'])) {
                update_post_meta($post_id, '_portfolio_year', sanitize_text_field($_POST['portfolio_year']));
            }
        }
        
        // Check gallery nonce
        if (isset($_POST['portfolio_gallery_nonce_field']) && 
            wp_verify_nonce($_POST['portfolio_gallery_nonce_field'], 'portfolio_gallery_nonce')) {
            
            if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
            if (!current_user_can('edit_post', $post_id)) return;
            
            if (isset($_POST['portfolio_gallery_ids'])) {
                update_post_meta($post_id, '_portfolio_gallery', sanitize_text_field($_POST['portfolio_gallery_ids']));
            }
        }
    }
    
    public function enqueue_admin_scripts($hook) {
        global $post_type;
        
        if (($hook == 'post.php' || $hook == 'post-new.php') && $post_type == 'portfolio') {
            wp_enqueue_media();
            wp_enqueue_script('jquery-ui-sortable');
            
            wp_add_inline_script('jquery', "
            jQuery(document).ready(function($) {
                console.log('Portfolio gallery script loaded');
                
                // Gallery Management
                var galleryFrame;
                
                $(document).on('click', '.portfolio-gallery-add', function(e) {
                    e.preventDefault();
                    console.log('Add images button clicked');
                    
                    galleryFrame = wp.media({
                        title: 'Select Gallery Images',
                        button: { text: 'Add to Gallery' },
                        multiple: true,
                        library: { type: 'image' }
                    });
                    
                    galleryFrame.on('select', function() {
                        var selection = galleryFrame.state().get('selection');
                        var ids = $('#portfolio_gallery_ids').val();
                        var idsArray = ids ? ids.split(',').filter(function(id) { return id !== ''; }) : [];
                        
                        console.log('Current IDs:', idsArray);
                        
                        selection.each(function(attachment) {
                            attachment = attachment.toJSON();
                            console.log('Selected attachment:', attachment.id);
                            
                            if (idsArray.indexOf(attachment.id.toString()) === -1) {
                                idsArray.push(attachment.id);
                                
                                var thumbnailUrl = attachment.sizes && attachment.sizes.thumbnail 
                                    ? attachment.sizes.thumbnail.url 
                                    : attachment.url;
                                
                                $('.portfolio-gallery-images').append(
                                    '<li data-id=\"' + attachment.id + '\">' +
                                    '<img src=\"' + thumbnailUrl + '\" />' +
                                    '<span class=\"remove-image\">×</span>' +
                                    '</li>'
                                );
                            }
                        });
                        
                        var newIds = idsArray.join(',');
                        $('#portfolio_gallery_ids').val(newIds);
                        console.log('Updated gallery IDs:', newIds);
                    });
                    
                    galleryFrame.open();
                });
                
                $(document).on('click', '.portfolio-gallery-clear', function(e) {
                    e.preventDefault();
                    console.log('Clear button clicked');
                    $('.portfolio-gallery-images').empty();
                    $('#portfolio_gallery_ids').val('');
                });
                
                $(document).on('click', '.portfolio-gallery-images .remove-image', function(e) {
                    e.preventDefault();
                    console.log('Remove image clicked');
                    var li = $(this).parent();
                    var id = li.data('id');
                    var ids = $('#portfolio_gallery_ids').val().split(',').filter(function(i) { return i !== '' && i != id; });
                    $('#portfolio_gallery_ids').val(ids.join(','));
                    li.remove();
                    console.log('Removed image, new IDs:', ids.join(','));
                });
                
                if ($('.portfolio-gallery-images').length) {
                    $('.portfolio-gallery-images').sortable({
                        update: function() {
                            var ids = [];
                            $('.portfolio-gallery-images li').each(function() {
                                ids.push($(this).data('id'));
                            });
                            $('#portfolio_gallery_ids').val(ids.join(','));
                            console.log('Sorted, new order:', ids.join(','));
                        }
                    });
                }
            });
            ");
        }
        
        if ($hook == 'edit-tags.php' || $hook == 'term.php') {
            wp_enqueue_media();
            
            wp_add_inline_script('jquery', "
            jQuery(document).ready(function($) {
                // Category Icon
                var iconFrame;
                
                $(document).on('click', '.upload-category-icon', function(e) {
                    e.preventDefault();
                    
                    if (iconFrame) {
                        iconFrame.open();
                        return;
                    }
                    
                    iconFrame = wp.media({
                        title: 'Select Category Icon',
                        button: { text: 'Use this icon' },
                        multiple: false
                    });
                    
                    iconFrame.on('select', function() {
                        var attachment = iconFrame.state().get('selection').first().toJSON();
                        $('#category_icon_id').val(attachment.id);
                        $('#category-icon-preview').html('<img src=\"' + attachment.url + '\" style=\"max-width:100px;\" />');
                    });
                    
                    iconFrame.open();
                });
                
                $(document).on('click', '.remove-category-icon', function(e) {
                    e.preventDefault();
                    $('#category_icon_id').val('');
                    $('#category-icon-preview').html('');
                });
            });
            ");
        }
    }
    
    public function add_category_icon_field($taxonomy) {
        ?>
        <div class="form-field">
            <label for="category_icon">Category Icon</label>
            <input type="hidden" id="category_icon_id" name="category_icon" value="" />
            <button type="button" class="button upload-category-icon">Upload Icon</button>
            <button type="button" class="button remove-category-icon">Remove Icon</button>
            <div id="category-icon-preview" style="margin-top:10px;"></div>
        </div>
        <?php
    }
    
    public function edit_category_icon_field($term) {
        $icon_id = get_term_meta($term->term_id, 'category_icon', true);
        $icon_url = $icon_id ? wp_get_attachment_url($icon_id) : '';
        ?>
        <tr class="form-field">
            <th scope="row"><label for="category_icon">Category Icon</label></th>
            <td>
                <input type="hidden" id="category_icon_id" name="category_icon" value="<?php echo esc_attr($icon_id); ?>" />
                <button type="button" class="button upload-category-icon">Upload Icon</button>
                <button type="button" class="button remove-category-icon">Remove Icon</button>
                <div id="category-icon-preview" style="margin-top:10px;">
                    <?php if ($icon_url): ?>
                        <img src="<?php echo esc_url($icon_url); ?>" style="max-width:100px;" />
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php
    }
    
    public function save_category_icon($term_id) {
        if (isset($_POST['category_icon'])) {
            update_term_meta($term_id, 'category_icon', sanitize_text_field($_POST['category_icon']));
        }
    }
    
    public function enqueue_frontend_scripts() {
        wp_enqueue_style('portfolio-manager-css', plugin_dir_url(__FILE__) . 'assets/style.css');
        wp_enqueue_script('portfolio-manager-js', plugin_dir_url(__FILE__) . 'assets/script.js', array('jquery'), '1.0', true);
        wp_localize_script('portfolio-manager-js', 'portfolioAjax', array(
            'ajax_url' => admin_url('admin-ajax.php')
        ));
    }
    
    public function portfolio_slider_shortcode($atts) {
        $atts = shortcode_atts(array(
            'category' => '',
            'posts_per_page' => -1
        ), $atts);
        
        $args = array(
            'post_type' => 'portfolio',
            'posts_per_page' => $atts['posts_per_page']
        );
        
        if (!empty($atts['category'])) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'portfolio_category',
                    'field' => 'slug',
                    'terms' => $atts['category']
                )
            );
        }
        
        $query = new WP_Query($args);
        
        ob_start();
        
        if ($query->have_posts()): ?>
            <div class="portfolio-slider">
                <div class="slider-container">
                    <?php while ($query->have_posts()): $query->the_post(); 
                        $gallery_ids = get_post_meta(get_the_ID(), '_portfolio_gallery', true);
                        $images = $gallery_ids ? explode(',', $gallery_ids) : array();
                        
                        if (!empty($images)):
                            foreach ($images as $img_id):
                                $img = wp_get_attachment_image_src($img_id, 'large');
                                if ($img): ?>
                                    <div class="slide">
                                        <img src="<?php echo esc_url($img[0]); ?>" alt="<?php the_title(); ?>" />
                                        <div class="slide-caption">
                                            <h3><?php the_title(); ?></h3>
                                            <p><?php echo esc_html(get_post_meta(get_the_ID(), '_portfolio_short_description', true)); ?></p>
                                        </div>
                                    </div>
                                <?php endif;
                            endforeach;
                        endif;
                    endwhile; ?>
                </div>
                <button class="slider-prev" style="display:none;">‹</button>
                <button class="slider-next" style="display:none;">›</button>
                <div class="slider-dots"></div>
            </div>
        <?php endif;
        
        wp_reset_postdata();
        return ob_get_clean();
    }
    
    public function portfolio_filter_shortcode($atts) {
        $atts = shortcode_atts(array(
            'show_all' => 'yes',
            'title' => 'Portfolio'
        ), $atts);
        
        $categories = get_terms(array(
            'taxonomy' => 'portfolio_category',
            'hide_empty' => true
        ));
        
        ob_start();
        ?>
        <div class="portfolio-filter-wrapper">
            <h1 class="portfolio-main-title"><?php echo esc_html($atts['title']); ?></h1>
            
            <div class="filter-buttons">
                <?php if ($atts['show_all'] == 'yes'): ?>
                    <button class="filter-btn active" data-category="all">
                        <span class="filter-icon">
                            <svg width="60" height="60" viewBox="0 0 60 60" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect x="10" y="10" width="15" height="15" stroke="currentColor" stroke-width="2" fill="none"/>
                                <rect x="35" y="10" width="15" height="15" stroke="currentColor" stroke-width="2" fill="none"/>
                                <rect x="10" y="35" width="15" height="15" stroke="currentColor" stroke-width="2" fill="none"/>
                                <rect x="35" y="35" width="15" height="15" stroke="currentColor" stroke-width="2" fill="none"/>
                            </svg>
                        </span>
                        <span class="filter-label">All</span>
                    </button>
                <?php endif; ?>
                
                <?php foreach ($categories as $category): 
                    $icon_id = get_term_meta($category->term_id, 'category_icon', true);
                    $icon_url = $icon_id ? wp_get_attachment_url($icon_id) : '';
                    ?>
                    <button class="filter-btn" data-category="<?php echo esc_attr($category->slug); ?>">
                        <?php if ($icon_url): ?>
                            <span class="filter-icon">
                                <img src="<?php echo esc_url($icon_url); ?>" alt="<?php echo esc_attr($category->name); ?>" />
                            </span>
                        <?php else: ?>
                            <span class="filter-icon">
                                <svg width="60" height="60" viewBox="0 0 60 60" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="30" cy="30" r="20" stroke="currentColor" stroke-width="2" fill="none"/>
                                </svg>
                            </span>
                        <?php endif; ?>
                        <span class="filter-label"><?php echo esc_html($category->name); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            
            <div class="portfolio-grid">
                <?php
                $portfolio = new WP_Query(array(
                    'post_type' => 'portfolio',
                    'posts_per_page' => -1
                ));
                
                while ($portfolio->have_posts()): $portfolio->the_post();
                    $this->render_portfolio_card(get_the_ID());
                endwhile;
                wp_reset_postdata();
                ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_portfolio_card($post_id) {
        $terms = get_the_terms($post_id, 'portfolio_category');
        $categories = array();
        if ($terms && !is_wp_error($terms)) {
            foreach ($terms as $term) {
                $categories[] = $term->slug;
            }
        }
        $category_classes = implode(' ', $categories);
        
        $short_desc = get_post_meta($post_id, '_portfolio_short_description', true);
        $location = get_post_meta($post_id, '_portfolio_location', true);
        $year = get_post_meta($post_id, '_portfolio_year', true);
        ?>
        <div class="portfolio-card <?php echo esc_attr($category_classes); ?>" data-categories="<?php echo esc_attr($category_classes); ?>">
            <?php if (has_post_thumbnail($post_id)): ?>
                <div class="portfolio-thumbnail">
                    <a href="<?php echo get_permalink($post_id); ?>">
                        <?php echo get_the_post_thumbnail($post_id, 'large'); ?>
                    </a>
                </div>
            <?php endif; ?>
            <div class="portfolio-content">
                <h3><a href="<?php echo get_permalink($post_id); ?>"><?php echo get_the_title($post_id); ?></a></h3>
                <?php if ($location): ?>
                    <p class="portfolio-location"><?php echo esc_html($location); ?></p>
                <?php endif; ?>
                <?php if ($year): ?>
                    <p class="portfolio-year">Year: <?php echo esc_html($year); ?></p>
                <?php endif; ?>
                <?php if ($short_desc): ?>
                    <p class="portfolio-description"><?php echo esc_html($short_desc); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
    
    public function ajax_filter_portfolio() {
        $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : 'all';
        
        $args = array(
            'post_type' => 'portfolio',
            'posts_per_page' => -1
        );
        
        if ($category != 'all') {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'portfolio_category',
                    'field' => 'slug',
                    'terms' => $category
                )
            );
        }
        
        $query = new WP_Query($args);
        
        ob_start();
        while ($query->have_posts()): $query->the_post();
            $this->render_portfolio_card(get_the_ID());
        endwhile;
        wp_reset_postdata();
        
        echo ob_get_clean();
        wp_die();
    }
    
    public function portfolio_template($template) {
        if (is_singular('portfolio')) {
            $plugin_template = plugin_dir_path(__FILE__) . 'templates/single-portfolio.php';
            if (file_exists($plugin_template)) {
                return $plugin_template;
            }
        }
        return $template;
    }
}

new PortfolioManager();

// Create assets directory and files on activation
register_activation_hook(__FILE__, function() {
    $plugin_dir = plugin_dir_path(__FILE__);
    $assets_dir = $plugin_dir . 'assets/';
    $templates_dir = $plugin_dir . 'templates/';
    
    if (!file_exists($assets_dir)) {
        mkdir($assets_dir, 0755, true);
    }
    
    if (!file_exists($templates_dir)) {
        mkdir($templates_dir, 0755, true);
    }
    
    // Create single portfolio template
    $single_template = '<?php get_header(); ?>

<div class="single-portfolio-wrapper">
    <?php while (have_posts()): the_post(); 
        $location = get_post_meta(get_the_ID(), \'_portfolio_location\', true);
        $year = get_post_meta(get_the_ID(), \'_portfolio_year\', true);
        $gallery_ids = get_post_meta(get_the_ID(), \'_portfolio_gallery\', true);
        $images = $gallery_ids ? explode(\',\', $gallery_ids) : array();
    ?>
    
    <div class="portfolio-header">
        <div class="portfolio-header-content">
            <h1 class="portfolio-title"><?php the_title(); ?></h1>
            <?php if ($location): ?>
                <p class="portfolio-subtitle"><?php echo esc_html($location); ?></p>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="portfolio-main-image">
        <?php if (!empty($images) && $images[0]): 
            $main_img = wp_get_attachment_image_src($images[0], \'full\');
            if ($main_img): ?>
                <img src="<?php echo esc_url($main_img[0]); ?>" alt="<?php the_title(); ?>" />
            <?php endif;
        elseif (has_post_thumbnail()): ?>
            <?php the_post_thumbnail(\'full\'); ?>
        <?php endif; ?>
    </div>
    
    <div class="portfolio-details-section">
        <div class="portfolio-sidebar">
            <h2>PROJECT OVERVIEW</h2>
            <div class="portfolio-meta">
                <?php if ($location): ?>
                    <div class="meta-item">
                        <strong>Location</strong>
                        <span><?php echo esc_html($location); ?></span>
                    </div>
                <?php endif; ?>
                <?php if ($year): ?>
                    <div class="meta-item">
                        <strong>Year</strong>
                        <span><?php echo esc_html($year); ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="portfolio-content-area">
            <?php the_content(); ?>
        </div>
    </div>
    
    <?php if (!empty($images) && count($images) > 1): ?>
        <div class="portfolio-gallery-section">
            <div class="gallery-grid">
                <?php 
                // Skip first image as it\'s already shown as main
                for ($i = 1; $i < count($images); $i++): 
                    $img = wp_get_attachment_image_src($images[$i], \'large\');
                    if ($img): ?>
                        <div class="gallery-item">
                            <img src="<?php echo esc_url($img[0]); ?>" alt="Gallery image" />
                        </div>
                    <?php endif;
                endfor; ?>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="portfolio-navigation">
        <?php
        $prev = get_previous_post();
        $next = get_next_post();
        ?>
        <?php if ($prev): ?>
            <a href="<?php echo get_permalink($prev); ?>" class="nav-prev">
                <span>←</span> Prev Project
            </a>
        <?php endif; ?>
        <?php if ($next): ?>
            <a href="<?php echo get_permalink($next); ?>" class="nav-next">
                Next Project <span>→</span>
            </a>
        <?php endif; ?>
    </div>
    
    <?php endwhile; ?>
</div>

<?php get_footer(); ?>';
    
    file_put_contents($templates_dir . 'single-portfolio.php', $single_template);
    
    // Create CSS file
    $css = "/* Portfolio Manager Styles */

/* Slider Styles */
.portfolio-slider {
    position: relative;
    max-width: 1200px;
    margin: 40px auto;
    overflow: hidden;
}

.slider-container {
    display: flex;
    transition: transform 0.5s ease;
}

.slide {
    min-width: 100%;
    position: relative;
}

.slide img {
    width: 100%;
    height: 500px;
    object-fit: cover;
}

.slide-caption {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(transparent, rgba(0,0,0,0.8));
    color: white;
    padding: 30px;
}

.slide-caption h3 {
    margin: 0 0 10px;
    font-size: 28px;
}

.slider-dots {
    text-align: center;
    padding: 20px;
}

.slider-dot {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #ddd;
    margin: 0 5px;
    cursor: pointer;
}

.slider-dot.active {
    background: #333;
}

/* Portfolio Filter Section */
.portfolio-filter-wrapper {
    max-width: 1400px;
    margin: 0 auto;
    padding: 80px 40px;
    background: #f5f5f5;
}

.portfolio-main-title {
    text-align: center;
    font-size: 72px;
    font-weight: 700;
    margin: 0 0 80px;
    color: #1a1a1a;
    letter-spacing: -2px;
}

.filter-buttons {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    gap: 60px;
    margin-bottom: 80px;
    flex-wrap: wrap;
}

.filter-btn {
    background: transparent;
    border: none;
    padding: 0;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    transition: all 0.3s ease;
    position: relative;
}

.filter-btn:hover {
    opacity: 0.6;
}

.filter-icon {
    width: 70px;
    height: 70px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.filter-icon img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: none;
}

.filter-icon svg {
    width: 100%;
    height: 100%;
    color: #1a1a1a;
    stroke-width: 1.5;
}

.filter-label {
    font-size: 18px;
    font-weight: 400;
    color: #1a1a1a;
    position: relative;
    padding-bottom: 8px;
}

.filter-btn.active .filter-label::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: #1a1a1a;
}

/* Portfolio Grid */
.portfolio-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
    gap: 40px;
    margin-top: 40px;
}

.portfolio-card {
    background: white;
    overflow: hidden;
    transition: all 0.4s ease;
    position: relative;
}

.portfolio-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 25px 50px rgba(0,0,0,0.2);
}

.portfolio-card.hidden {
    display: none;
}

.portfolio-thumbnail {
    position: relative;
    overflow: hidden;
    background: #e0e0e0;
}

.portfolio-thumbnail img {
    width: 100%;
    height: 450px;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.portfolio-card:hover .portfolio-thumbnail img {
    transform: scale(1.08);
}

.portfolio-thumbnail a {
    display: block;
}

.portfolio-content {
    padding: 30px;
    background: white;
}

.portfolio-content h3 {
    margin: 0 0 12px;
    font-size: 26px;
    font-weight: 600;
    color: #1a1a1a;
}

.portfolio-content h3 a {
    color: #1a1a1a;
    text-decoration: none;
    transition: color 0.3s;
}

.portfolio-content h3 a:hover {
    color: #666;
}

.portfolio-location {
    color: #a0826d;
    font-size: 15px;
    margin: 8px 0;
    font-weight: 500;
}

.portfolio-year {
    color: #666;
    font-size: 14px;
    margin: 5px 0;
}

.portfolio-description {
    color: #555;
    line-height: 1.7;
    margin: 15px 0 0;
    font-size: 15px;
}

/* Single Portfolio Page */
.single-portfolio-wrapper {
    max-width: 100%;
    margin: 0;
    background: #f8f8f8;
}

.portfolio-header {
    background: white;
    padding: 80px 40px 60px;
    text-align: center;
}

.portfolio-header-content {
    max-width: 800px;
    margin: 0 auto;
}

.portfolio-title {
    font-size: 56px;
    font-weight: 700;
    margin: 0 0 15px;
    color: #1a1a1a;
    letter-spacing: -1px;
}

.portfolio-subtitle {
    font-size: 20px;
    color: #a0826d;
    font-weight: 500;
    margin: 0;
}

.portfolio-main-image {
    width: 100%;
    max-height: 700px;
    overflow: hidden;
    margin-bottom: 60px;
}

.portfolio-main-image img {
    width: 100%;
    height: auto;
    object-fit: cover;
}

.portfolio-details-section {
    max-width: 1200px;
    margin: 0 auto 80px;
    padding: 0 40px;
    display: grid;
    grid-template-columns: 350px 1fr;
    gap: 80px;
}

.portfolio-sidebar h2 {
    font-size: 20px;
    font-weight: 700;
    margin: 0 0 30px;
    color: #1a1a1a;
    letter-spacing: 1px;
}

.portfolio-meta {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.meta-item {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.meta-item strong {
    font-size: 14px;
    font-weight: 600;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.meta-item span {
    font-size: 16px;
    color: #1a1a1a;
}

.portfolio-content-area {
    font-size: 16px;
    line-height: 1.8;
    color: #333;
}

.portfolio-content-area p {
    margin-bottom: 20px;
}

.portfolio-gallery-section {
    max-width: 1400px;
    margin: 0 auto 80px;
    padding: 0 40px;
}

.gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 30px;
}

.gallery-item img {
    width: 100%;
    height: auto;
    object-fit: cover;
}

.portfolio-navigation {
    max-width: 1200px;
    margin: 0 auto;
    padding: 60px 40px 100px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.portfolio-navigation a {
    color: #1a1a1a;
    text-decoration: none;
    font-size: 16px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
    transition: all 0.3s;
}

.portfolio-navigation a:hover {
    color: #a0826d;
}

.portfolio-navigation a span {
    font-size: 20px;
}

.nav-prev {
    text-align: left;
}

.nav-next {
    text-align: right;
}

@media (max-width: 1024px) {
    .portfolio-details-section {
        grid-template-columns: 1fr;
        gap: 40px;
    }
    
    .gallery-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .portfolio-main-title {
        font-size: 42px;
        margin-bottom: 40px;
    }
    
    .filter-buttons {
        gap: 35px;
        margin-bottom: 50px;
    }
    
    .filter-icon {
        width: 55px;
        height: 55px;
    }
    
    .filter-label {
        font-size: 15px;
    }
    
    .portfolio-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    
    .portfolio-thumbnail img {
        height: 350px;
    }
    
    .portfolio-title {
        font-size: 36px;
    }
    
    .portfolio-subtitle {
        font-size: 16px;
    }
    
    .portfolio-filter-wrapper {
        padding: 50px 20px;
    }
    
    .portfolio-details-section,
    .portfolio-gallery-section,
    .portfolio-navigation {
        padding: 0 20px;
    }
    
    .slide img {
        height: 300px;
    }
}";
    
    file_put_contents($assets_dir . 'style.css', $css);
    
    // Create JS file
    $js = "jQuery(document).ready(function($) {
    // Slider functionality
    $('.portfolio-slider').each(function() {
        var slider = $(this);
        var container = slider.find('.slider-container');
        var slides = container.find('.slide');
        var totalSlides = slides.length;
        var currentSlide = 0;
        
        if (totalSlides === 0) return;
        
        // Create dots
        var dotsContainer = slider.find('.slider-dots');
        for (var i = 0; i < totalSlides; i++) {
            dotsContainer.append('<span class=\"slider-dot\" data-slide=\"' + i + '\"></span>');
        }
        dotsContainer.find('.slider-dot').first().addClass('active');
        
        function goToSlide(n) {
            currentSlide = (n + totalSlides) % totalSlides;
            container.css('transform', 'translateX(-' + (currentSlide * 100) + '%)');
            slider.find('.slider-dot').removeClass('active').eq(currentSlide).addClass('active');
        }
        
        slider.find('.slider-next').on('click', function() {
            goToSlide(currentSlide + 1);
        });
        
        slider.find('.slider-prev').on('click', function() {
            goToSlide(currentSlide - 1);
        });
        
        slider.find('.slider-dot').on('click', function() {
            goToSlide($(this).data('slide'));
        });
        
        // Auto-play
        setInterval(function() {
            goToSlide(currentSlide + 1);
        }, 5000);
    });
    
    // Filter functionality
    $('.filter-btn').on('click', function() {
        var btn = $(this);
        var category = btn.data('category');
        
        btn.addClass('active').siblings().removeClass('active');
        
        $.ajax({
            url: portfolioAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'filter_portfolio',
                category: category
            },
            success: function(response) {
                $('.portfolio-grid').html(response);
            }
        });
    });
});";
    
    file_put_contents($assets_dir . 'script.js', $js);
    
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function() {
    flush_rewrite_rules();
});