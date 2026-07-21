<?php
/**
 * Plugin Name: Math Captcha
 * Description: Custom math captcha using image generation for protecting wp-login page.
 * Version: 1.3.0
 * Author: N3oBlog
 */

if (!defined('ABSPATH')) {
    exit;
}

function math_captcha_init_session() {
    if (!session_id() && !headers_sent()) {
        session_start();
    }
}
add_action('init', 'math_captcha_init_session');

function generate_captcha_data() {
    if (!session_id()) {
        session_start();
    }

    if (empty($_SESSION['captcha_result'])) {
        $num1 = rand(2, 9);
        $num2 = rand(2, 9);
        $_SESSION['captcha_result'] = $num1 * $num2;
        $_SESSION['captcha_string'] = "$num1 x $num2 = ?";
    }
}

function math_captcha_render_image() {
    if (isset($_GET['get_captcha_img'])) {
        if (!session_id()) {
            session_start();
        }

        header('Content-Type: image/png');
        
        $text = isset($_SESSION['captcha_string']) ? $_SESSION['captcha_string'] : "2 x 2 = ?";
        
        $width = 180;
        $height = 50;
        $image = imagecreaterealcolor($width, $height);

        $bg_color = imagecolorallocate($image, 17, 17, 17); 
        $text_color = imagecolorallocate($image, 0, 255, 0); 
        $noise_color = imagecolorallocate($image, 0, 100, 0); 

        imagefill($image, 0, 0, $bg_color);

        for ($i = 0; $i < 5; $i++) {
            imageline($image, rand(0, $width), rand(0, $height), rand(0, $width), rand(0, $height), $noise_color);
        }

        for ($i = 0; $i < 100; $i++) {
            imagesetpixel($image, rand(0, $width), rand(0, $height), $noise_color);
        }

        $font = 5; 
        $text_width = imagefontwidth($font) * strlen($text);
        $text_height = imagefontheight($font);
        
        $x = ($width - $text_width) / 2 + rand(-5, 5);
        $y = ($height - $text_height) / 2 + rand(-3, 3);

        imagestring($image, $font, $x, $y, $text, $text_color);

        $final_image = imagecreaterealcolor($width, $height);
        imagefill($final_image, 0, 0, $bg_color);
        for ($X = 0; $X < $width; $X++) {
            for ($Y = 0; $Y < $height; $Y++) {
                $new_X = $X + round(sin($Y / 5) * 2); 
                if ($new_X >= 0 && $new_X < $width) {
                    $pixel = imagecolorat($image, $new_X, $Y);
                    imagesetpixel($final_image, $X, $Y, $pixel);
                }
            }
        }

        imagepng($final_image);
        imagedestroy($image);
        imagedestroy($final_image);
        exit;
    }
}
add_action('init', 'math_captcha_render_image');

function display_captcha_field() {
    generate_captcha_data();
    
    $img_url = site_url('index.php?get_captcha_img=1&v=' . time());

    echo '<p class="captcha-wrapper">';
    echo '<label style="display:block; margin-bottom: 10px; font-weight: bold; color: #222;">Captcha:</label>';
    echo '<div style="
        background: #111; 
        padding: 10px; 
        text-align: center; 
        border-radius: 4px; 
        margin-bottom: 10px;
        box-shadow: inset 0 0 10px rgba(0,255,0,0.2);
        border: 1px solid #00ff00;
        height: 50px;
        ">';
        echo '<img src="' . esc_url($img_url) . '" alt="captcha" style="vertical-align: middle;" />';
        echo '</div>';
    
        echo '<input type="text" name="captcha_answer" id="captcha_answer" class="input" value="" size="20" style="font-size:18px; text-align:center;" placeholder="Captcha answer..." required />';
        echo '</p><br>';
}
add_action('login_form', 'display_captcha_field');

function verify_captcha($user, $username, $password) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || is_wp_error($user)) {
        return $user;
    }

    if (!session_id()) {
        session_start();
    }

    if (!isset($_POST['captcha_answer']) || $_POST['captcha_answer'] === '') {
        return new WP_Error('captcha_error', '<strong>ERROR</strong>: No answer!.');
    }

    $user_answer = intval($_POST['captcha_answer']);
    $correct_answer = isset($_SESSION['captcha_result']) ? intval($_SESSION['captcha_result']) : 0;

    if ($user_answer !== $correct_answer) {
        unset($_SESSION['captcha_result']);
        unset($_SESSION['captcha_string']);
        return new WP_Error('captcha_error', '<strong>ERROR</strong>: Incorrect answer. Please try again.');
    }

    unset($_SESSION['captcha_result']);
    unset($_SESSION['captcha_string']);
    return $user;
}
add_filter('authenticate', 'verify_captcha', 30, 3);
