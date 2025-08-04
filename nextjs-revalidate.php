<?php

/**
 * Plugin Name: Next.js Revalidate on Update
 * Description: Notifica Next.js quando un post/pagina viene aggiornato o creato.
 * Version: 1.0.0
 * Author: Annalisa Antonioli
 * Text Domain: nextjs-revalidate
 */

// Blocca l’accesso diretto
if (!defined('ABSPATH')) {
  exit;
}


add_action('admin_menu', 'nextjs_revalidate_add_admin_menu');
add_action('admin_init', 'nextjs_revalidate_settings_init');

function nextjs_revalidate_add_admin_menu()
{
  add_options_page(
    'Next.js Revalidate',
    'Next.js Revalidate',
    'manage_options',
    'nextjs_revalidate',
    'nextjs_revalidate_options_page'
  );
}


function nextjs_revalidate_settings_init()
{
  register_setting('nextjs_revalidate', 'nextjs_revalidate_options');

  add_settings_section(
    'nextjs_revalidate_section',
    'Configurazione Webhook',
    null,
    'nextjs_revalidate'
  );

  add_settings_field(
    'nextjs_revalidate_url',
    'Webhook URL',
    'nextjs_revalidate_url_render',
    'nextjs_revalidate',
    'nextjs_revalidate_section'
  );

  add_settings_field(
    'nextjs_revalidate_token',
    'Token',
    'nextjs_revalidate_token_render',
    'nextjs_revalidate',
    'nextjs_revalidate_section'
  );
}

function nextjs_revalidate_url_render()
{
  $options = get_option('nextjs_revalidate_options');
?>
  <input type="text" name="nextjs_revalidate_options[nextjs_revalidate_url]"
    value="<?php echo esc_attr($options['nextjs_revalidate_url'] ?? ''); ?>" class="regular-text">
<?php
}

function nextjs_revalidate_token_render()
{
  $options = get_option('nextjs_revalidate_options');
?>
  <input type="text" name="nextjs_revalidate_options[nextjs_revalidate_token]"
    value="<?php echo esc_attr($options['nextjs_revalidate_token'] ?? ''); ?>" class="regular-text">
<?php
}

function nextjs_revalidate_options_page()
{
?>
  <div class="wrap">
    <h1>Revalidate settings</h1>
    <form action="options.php" method="post">
      <?php
      settings_fields('nextjs_revalidate');
      do_settings_sections('nextjs_revalidate');
      submit_button();
      ?>
    </form>
  </div>
<?php
}


add_action('post_updated', 'notify_nextjs_on_update', 10, 3);

function notify_nextjs_on_update($post_id, $post, $update)
{
  // Evita di triggerare su revisioni o salvataggi automatici
  if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
    return;
  }

  $options = get_option('nextjs_revalidate_options');
  $next_webhook_url = $options['nextjs_revalidate_url'] ?? '';
  error_log("Next.js Revalidate: Webhook URL: $next_webhook_url");
  $token = $options['nextjs_revalidate_token'] ?? '';

  if (empty($next_webhook_url)) {
    error_log('Next.js Revalidate: URL non configurato.');
    return;
  }



  $post_type = get_post_type($post_id);
  $full_url = get_permalink($post_id);
  $root = home_url();
  // $post_slug = get_post_field('post_name', $post_id);
  $post_slug = str_replace($root, '', $full_url);

  $body = [
    'slug' => $post_slug,
    'type' => $post_type,
  ];

  error_log("Next.js Revalidate: Body: " . json_encode($body));

  if ($post_type !== 'wgg_preview' && $post_type !== 'product') {

    $headers = [
      'Content-Type'  => 'application/json',
    ];

    if (!empty($token)) {
      $headers['Authorization'] = 'Bearer ' . $token;
    }

    $response = wp_remote_post($next_webhook_url, [
      'body'    => json_encode($body),
      'headers' => $headers,
      'method'  => 'POST',
      'timeout' => 10,
      'data_format' => 'body',
    ]);

    if (is_wp_error($response)) {
      error_log('Notification error: ' . $response->get_error_message());
    } else {
      error_log('Next.js revalidation triggered for slug: ' . $post_slug);
      error_log('Next.js Revalidation Response: ' . wp_remote_retrieve_body($response));
    }
  }
}
