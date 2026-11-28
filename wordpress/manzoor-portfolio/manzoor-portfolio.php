<?php
/**
 * Plugin Name: Manzoor Portfolio
 * Description: Edit the Astro portfolio, manage project artwork, and request a static site deployment.
 * Version: 1.0.0
 * Requires PHP: 7.4
 */

defined('ABSPATH') || exit;

const MANZOOR_PROJECT = 'manzoor_project';

function manzoor_seed() {
    static $seed;
    if (!$seed) {
        $seed = json_decode(file_get_contents(__DIR__ . '/seed.json'), true);
    }
    return $seed;
}

add_action('init', function () {
    register_post_type(MANZOOR_PROJECT, [
        'labels' => ['name' => 'Portfolio Projects', 'singular_name' => 'Portfolio Project', 'add_new_item' => 'Add Portfolio Project'],
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-portfolio',
        'supports' => ['title', 'excerpt'],
    ]);
});

function manzoor_image($id, $size = 'large') {
    $src = $id ? wp_get_attachment_image_url($id, $size) : false;
    if (!$src) {
        return null;
    }
    return [
        'src' => set_url_scheme($src, 'https'),
        'alt' => (string) get_post_meta($id, '_wp_attachment_image_alt', true),
    ];
}

function manzoor_profile() {
    $defaults = manzoor_seed()['profile'];
    $saved = get_option('manzoor_profile', []);
    $profile = array_replace($defaults, array_intersect_key($saved, $defaults));
    $profile['portrait'] = manzoor_image($saved['portrait_id'] ?? 0) ?: $defaults['portrait'];
    return $profile;
}

add_action('rest_api_init', function () {
    register_rest_route('manzoor/v1', '/portfolio', [
        'methods' => WP_REST_Server::READABLE,
        'permission_callback' => '__return_true',
        'callback' => function () {
            $seed = manzoor_seed();
            if (!get_option('manzoor_initialized')) {
                return new WP_Error('manzoor_setup', 'Import the starter portfolio in WordPress before building.', ['status' => 503]);
            }
            $projects = [];
            foreach (get_posts([
                'post_type' => MANZOOR_PROJECT,
                'post_status' => 'publish',
                'has_password' => false,
                'numberposts' => -1,
                'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC'],
            ]) as $post) {
                $details = get_post_meta($post->ID, '_manzoor_project', true) ?: [];
                $gallery = $details['gallery'] ?? [];
                $images = array_values(array_filter(array_map(function ($image) {
                    return manzoor_image($image, 'full');
                }, $gallery)));
                $images = $images ?: ($details['starter_gallery'] ?? []);
                $projects[] = [
                    'slug' => $post->post_name,
                    'title' => $post->post_title,
                    'description' => $post->post_excerpt,
                    'category' => $details['category'] ?? $seed['categories'][0],
                    'cover' => manzoor_image($details['cover'] ?? 0) ?: ($details['starter_cover'] ?? ($images[0] ?? null)),
                    'gallery' => $images,
                ];
            }
            $response = rest_ensure_response(['profile' => manzoor_profile(), 'projects' => $projects, 'categories' => $seed['categories']]);
            $response->header('Cache-Control', 'no-store');
            return $response;
        },
    ]);
});

function manzoor_media_field($name, $label, $ids, $multiple = false, $fallback = false) {
    ?>
    <div class="manzoor-media" data-multiple="<?php echo $multiple ? '1' : '0'; ?>" style="margin: 1em 0">
        <strong><?php echo esc_html($label); ?></strong>
        <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr(implode(',', $ids)); ?>">
        <div class="manzoor-images" style="display:flex;flex-wrap:wrap;gap:8px;margin:8px 0">
            <?php foreach ($ids as $id) { echo wp_get_attachment_image($id, 'thumbnail', false, ['style' => 'width:72px;height:72px;object-fit:cover']); } ?>
        </div>
        <button type="button" class="button manzoor-pick"><?php echo $multiple ? 'Choose gallery images' : 'Choose image'; ?></button>
        <button type="button" class="button manzoor-clear">Clear selection</button>
        <?php if ($fallback) { ?><p class="description">The original portfolio artwork is used when this selection is empty.</p><?php } ?>
    </div>
    <?php
}

add_action('admin_enqueue_scripts', function ($hook) {
    $screen = get_current_screen();
    if ($hook !== 'manzoor_project_page_manzoor-profile' &&
        (!$screen || $screen->base !== 'post' || $screen->post_type !== MANZOOR_PROJECT)) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_script('manzoor-media', plugins_url('media.js', __FILE__), ['media-editor'], '1.0.0', true);
});

add_action('add_meta_boxes_' . MANZOOR_PROJECT, function () {
    add_meta_box('manzoor_project_content', 'Project Details', function ($post) {
        wp_nonce_field('manzoor_project', 'manzoor_project_nonce');
        $details = get_post_meta($post->ID, '_manzoor_project', true) ?: [];
        ?>
        <p><label for="manzoor-slug"><strong>Public URL slug</strong></label></p>
        <input id="manzoor-slug" name="manzoor_slug" class="regular-text" value="<?php echo esc_attr($post->post_name); ?>" placeholder="Generated from the title if left blank">
        <p><label for="manzoor-order"><strong>Display order</strong></label></p>
        <input id="manzoor-order" name="manzoor_order" type="number" value="<?php echo esc_attr($post->ID && $post->post_status !== 'auto-draft' ? $post->menu_order : 100); ?>">
        <p><label for="manzoor-category"><strong>Category</strong></label></p>
        <select id="manzoor-category" name="manzoor_category">
        <?php foreach (manzoor_seed()['categories'] as $category) { ?>
            <option <?php selected($details['category'] ?? '', $category); ?>><?php echo esc_html($category); ?></option>
        <?php } ?>
        </select>
        <?php
        manzoor_media_field('manzoor_cover', 'Cover image', empty($details['cover']) ? [] : [$details['cover']], false, !empty($details['starter_cover']));
        manzoor_media_field('manzoor_gallery', 'Project gallery', $details['gallery'] ?? [], true, !empty($details['starter_gallery']));
    }, MANZOOR_PROJECT, 'normal', 'high');
});

function manzoor_media_ids($input) {
    return array_values(array_filter(array_unique(array_map('absint', explode(',', $input))), 'wp_attachment_is_image'));
}

add_filter('wp_insert_post_data', function ($data) {
    if ($data['post_type'] !== MANZOOR_PROJECT || empty($_POST['manzoor_project_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['manzoor_project_nonce'])), 'manzoor_project')) {
        return $data;
    }
    $id = absint($_POST['post_ID'] ?? 0);
    $requested = sanitize_text_field(wp_unslash($_POST['manzoor_slug'] ?? ''));
    $slug = sanitize_title($requested ?: wp_unslash($data['post_title']));
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
        $slug = 'project-' . $id;
    }
    if ($slug !== wp_unslash($data['post_name'])) {
        $data['post_name'] = wp_unique_post_slug($slug, $id, $data['post_status'], MANZOOR_PROJECT, 0);
    }
    $data['menu_order'] = (int) ($_POST['manzoor_order'] ?? 100);
    $data['post_parent'] = 0;
    return $data;
});

add_action('save_post_' . MANZOOR_PROJECT, function ($id) {
    if (!current_user_can('edit_post', $id) || wp_is_post_revision($id) || wp_is_post_autosave($id) ||
        empty($_POST['manzoor_project_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['manzoor_project_nonce'])), 'manzoor_project')) {
        return;
    }
    $details = get_post_meta($id, '_manzoor_project', true) ?: [];
    $category = sanitize_text_field(wp_unslash($_POST['manzoor_category'] ?? ''));
    $categories = manzoor_seed()['categories'];
    $details['category'] = in_array($category, $categories, true) ? $category : $categories[0];
    $details['cover'] = manzoor_media_ids(wp_unslash($_POST['manzoor_cover'] ?? ''))[0] ?? 0;
    $details['gallery'] = manzoor_media_ids(wp_unslash($_POST['manzoor_gallery'] ?? ''));
    update_post_meta($id, '_manzoor_project', $details);
});

add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=' . MANZOOR_PROJECT, 'Portfolio Profile', 'Profile & Publish', 'manage_options', 'manzoor-profile', 'manzoor_profile_page');
});

function manzoor_profile_fields() {
    return [
        'name' => 'Display name', 'role' => 'Professional title', 'tagline' => 'Homepage introduction',
        'location' => 'Location', 'portfolioLabel' => 'Portfolio label', 'workIntro' => 'Work section introduction',
        'bio' => 'Biography', 'experience' => 'Experience (one company | location per line)',
        'contactHeading' => 'Contact heading', 'email' => 'Contact email', 'behance' => 'Behance URL', 'linkedin' => 'LinkedIn URL',
    ];
}

function manzoor_profile_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $profile = manzoor_profile();
    $status = get_option('manzoor_deploy_status', '');
    ?>
    <div class="wrap">
        <h1>Portfolio Profile</h1>
        <?php if (!get_option('manzoor_initialized')) { ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="manzoor_import">
                <?php wp_nonce_field('manzoor_import'); ?>
                <p>Import the existing profile and 16 starter projects before connecting Astro.</p>
                <?php submit_button('Import starter portfolio'); ?>
            </form>
        <?php } ?>
        <?php if (!empty($_GET['manzoor_saved'])) { ?><div class="notice notice-success"><p>Profile saved.</p></div><?php } ?>
        <?php if ($status) { ?><p><strong>Latest deployment request:</strong> <?php echo esc_html($status); ?></p><?php } ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="manzoor_save_profile">
            <?php wp_nonce_field('manzoor_save_profile'); ?>
            <table class="form-table">
            <?php foreach (manzoor_profile_fields() as $key => $label) { ?>
                <tr><th scope="row"><label for="manzoor-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th><td>
                <?php if (in_array($key, ['bio', 'experience', 'contactHeading'], true)) { ?>
                    <textarea id="manzoor-<?php echo esc_attr($key); ?>" name="profile[<?php echo esc_attr($key); ?>]" class="large-text" rows="4"><?php echo esc_textarea($profile[$key]); ?></textarea>
                <?php } else { ?>
                    <input id="manzoor-<?php echo esc_attr($key); ?>" name="profile[<?php echo esc_attr($key); ?>]" class="regular-text" value="<?php echo esc_attr($profile[$key]); ?>">
                <?php } ?>
                </td></tr>
            <?php } ?>
            </table>
            <?php $portrait = absint(get_option('manzoor_profile', [])['portrait_id'] ?? 0);
            manzoor_media_field('manzoor_portrait', 'Profile portrait', $portrait ? [$portrait] : [], false, true);
            submit_button('Save profile'); ?>
        </form>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="manzoor_deploy">
            <?php wp_nonce_field('manzoor_deploy'); ?>
            <?php submit_button('Request site rebuild', 'secondary'); ?>
        </form>
    </div>
    <?php
}

function manzoor_admin_action($action) {
    if (!current_user_can('manage_options')) {
        wp_die('You do not have permission to manage the portfolio.', '', ['response' => 403]);
    }
    check_admin_referer($action);
}

function manzoor_profile_redirect($saved = false) {
    $url = admin_url('edit.php?post_type=' . MANZOOR_PROJECT . '&page=manzoor-profile');
    wp_safe_redirect($saved ? add_query_arg('manzoor_saved', '1', $url) : $url);
    exit;
}

add_action('admin_post_manzoor_import', function () {
    manzoor_admin_action('manzoor_import');
    if (!get_option('manzoor_initialized')) {
        foreach (manzoor_seed()['projects'] as $order => $project) {
            $existing = get_page_by_path($project['slug'], OBJECT, MANZOOR_PROJECT);
            if ($existing && get_post_meta($existing->ID, '_manzoor_project', true)) {
                continue;
            }
            $id = $existing ? $existing->ID : wp_insert_post(wp_slash([
                'post_type' => MANZOOR_PROJECT, 'post_status' => 'publish', 'post_name' => $project['slug'],
                'post_title' => $project['title'], 'post_excerpt' => $project['description'], 'menu_order' => $order,
            ]), true);
            if (is_wp_error($id)) {
                wp_die(esc_html($id->get_error_message()));
            }
            update_post_meta($id, '_manzoor_project', [
                'category' => $project['category'],
                'starter_cover' => $project['cover'],
                'starter_gallery' => $project['gallery'],
            ]);
        }
        update_option('manzoor_initialized', true);
    }
    manzoor_profile_redirect();
});

add_action('admin_post_manzoor_save_profile', function () {
    manzoor_admin_action('manzoor_save_profile');
    $values = wp_unslash($_POST['profile'] ?? []);
    $profile = [];
    foreach (manzoor_profile_fields() as $key => $label) {
        $value = $values[$key] ?? '';
        if ($key === 'email') {
            $profile[$key] = sanitize_email($value);
        } elseif (in_array($key, ['behance', 'linkedin'], true)) {
            $profile[$key] = esc_url_raw($value, ['https']);
        } else {
            $profile[$key] = sanitize_textarea_field($value);
        }
    }
    $profile['portrait_id'] = manzoor_media_ids(wp_unslash($_POST['manzoor_portrait'] ?? ''))[0] ?? 0;
    if (update_option('manzoor_profile', $profile)) {
        manzoor_schedule_deploy();
    }
    manzoor_profile_redirect(true);
});

function manzoor_request_deploy() {
    if (!get_option('manzoor_initialized') || !defined('MANZOOR_GITHUB_TOKEN') || !defined('MANZOOR_GITHUB_REF')) {
        update_option('manzoor_deploy_status', 'Complete the starter import and GitHub deployment configuration first.');
        return;
    }
    $response = wp_remote_post('https://api.github.com/repos/anharkp6/manzoor/actions/workflows/hostinger.yml/dispatches', [
        'timeout' => 10,
        'headers' => [
            'Authorization' => 'Bearer ' . MANZOOR_GITHUB_TOKEN,
            'Accept' => 'application/vnd.github+json',
            'Content-Type' => 'application/json',
            'User-Agent' => 'Manzoor Portfolio',
        ],
        'body' => wp_json_encode(['ref' => MANZOOR_GITHUB_REF]),
    ]);
    $code = wp_remote_retrieve_response_code($response);
    $result = is_wp_error($response) ? 'Could not contact GitHub.' :
        (in_array($code, [200, 204], true) ? 'GitHub accepted the rebuild request.' : 'GitHub rejected the request (HTTP ' . $code . ').');
    update_option('manzoor_deploy_status', current_time('mysql') . ' — ' . $result);
}

function manzoor_schedule_deploy() {
    if (get_option('manzoor_initialized') && defined('MANZOOR_GITHUB_TOKEN') && defined('MANZOOR_GITHUB_REF')) {
        add_action('shutdown', 'manzoor_request_deploy');
    }
}

add_action('transition_post_status', function ($new, $old, $post) {
    if ($post->post_type === MANZOOR_PROJECT && ($new === 'publish' || $old === 'publish')) {
        manzoor_schedule_deploy();
    }
}, 10, 3);

add_action('deleted_post', function ($id, $post) {
    if ($post->post_type === MANZOOR_PROJECT && $post->post_status === 'publish') {
        manzoor_schedule_deploy();
    }
}, 10, 2);

add_action('admin_post_manzoor_deploy', function () {
    manzoor_admin_action('manzoor_deploy');
    manzoor_request_deploy();
    manzoor_profile_redirect();
});
