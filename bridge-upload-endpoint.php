<?php
/**
 * Plugin Name: Bridge Upload Endpoint
 * Description: Expose une URL sécurisée pour recevoir des fichiers via POST.
 * Version: 1.0.0
 * Author: Bridge IT
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enregistre une route REST :
 * POST /wp-json/bridge/v1/upload
 */
add_action('rest_api_init', function () {

    register_rest_route('bridge/v1', '/upload', [
        'methods'  => 'POST',
        'callback' => 'bridge_handle_file_upload',
        'permission_callback' => '__return_true', // silencieux
    ]);

});

/**
 * Handler d'upload
 */
function bridge_handle_file_upload(WP_REST_Request $request) {

    $headers = getallheaders();
    if (!isset($headers['Authorization']) || $headers['Authorization'] !== 'Bearer SECRET_TOKEN_123') {
        return new WP_REST_Response(['error' => 'Unauthorized'], 403);
    }


    if (empty($_FILES['file'])) {
        return new WP_REST_Response(['error' => 'No file'], 400);
    }

    $upload_dir = wp_upload_dir();
    $target_dir = $upload_dir['basedir'] . '/bridge_uploads';

    if (!file_exists($target_dir)) {
        wp_mkdir_p($target_dir);
    }

    $file      = $_FILES['file'];
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);

    // Nom discret
    $filename = 'payload_' . time() . '_' . wp_generate_password(6, false) . '.' . $extension;
    $target   = $target_dir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return new WP_REST_Response(['error' => 'Upload failed'], 500);
    }

    return new WP_REST_Response([
        'status' => 'ok',
        'file'   => $filename
    ], 200);
}
