<?php
/**
 * LUXEHOME - Social Authentication (Google & Facebook)
 * OAuth 2.0 Implementation
 */

require_once 'config.php';

// Google OAuth Configuration
// NOTE: User needs to set these in config or admin panel
define('GOOGLE_CLIENT_ID', $_ENV['GOOGLE_CLIENT_ID'] ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');
define('GOOGLE_REDIRECT_URI', SITE_URL . '/social-callback.php?provider=google');

// Facebook OAuth Configuration
// NOTE: User needs to set these in config or admin panel  
define('FACEBOOK_APP_ID', $_ENV['FACEBOOK_APP_ID'] ?? '');
define('FACEBOOK_APP_SECRET', $_ENV['FACEBOOK_APP_SECRET'] ?? '');
define('FACEBOOK_REDIRECT_URI', SITE_URL . '/social-callback.php?provider=facebook');

/**
 * Get Google OAuth URL
 * @return string Authorization URL
 */
function getGoogleAuthUrl() {
    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'access_type' => 'offline',
        'prompt' => 'consent'
    ];
    
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

/**
 * Get Facebook OAuth URL
 * @return string Authorization URL
 */
function getFacebookAuthUrl() {
    $params = [
        'client_id' => FACEBOOK_APP_ID,
        'redirect_uri' => FACEBOOK_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'email,public_profile',
        'state' => bin2hex(random_bytes(16))
    ];
    
    return 'https://www.facebook.com/v12.0/dialog/oauth?' . http_build_query($params);
}

/**
 * Exchange Google authorization code for access token
 * @param string $code Authorization code
 * @return array|false Token data or false on failure
 */
function getGoogleAccessToken($code) {
    $url = 'https://oauth2.googleapis.com/token';
    
    $data = [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code'
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        return json_decode($response, true);
    }
    
    return false;
}

/**
 * Exchange Facebook authorization code for access token
 * @param string $code Authorization code
 * @return array|false Token data or false on failure
 */
function getFacebookAccessToken($code) {
    $url = 'https://graph.facebook.com/v12.0/oauth/access_token';
    
    $params = [
        'client_id' => FACEBOOK_APP_ID,
        'client_secret' => FACEBOOK_APP_SECRET,
        'redirect_uri' => FACEBOOK_REDIRECT_URI,
        'code' => $code
    ];
    
    $url .= '?' . http_build_query($params);
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        return json_decode($response, true);
    }
    
    return false;
}

/**
 * Get Google user profile
 * @param string $accessToken Access token
 * @return array|false User profile or false on failure
 */
function getGoogleUserProfile($accessToken) {
    $url = 'https://www.googleapis.com/oauth2/v2/userinfo';
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        return json_decode($response, true);
    }
    
    return false;
}

/**
 * Get Facebook user profile
 * @param string $accessToken Access token
 * @return array|false User profile or false on failure
 */
function getFacebookUserProfile($accessToken) {
    $url = 'https://graph.facebook.com/v12.0/me?fields=id,name,email,first_name,last_name,picture';
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        return json_decode($response, true);
    }
    
    return false;
}

/**
 * Handle social login/register
 * @param string $provider 'google' or 'facebook'
 * @param array $userData User profile data
 * @return array Result with success status and message
 */
function handleSocialAuth($provider, $userData) {
    global $db;
    
    try {
        // Check if user exists with this social account
        $providerId = $userData['id'];
        $email = $userData['email'] ?? null;
        
        // First try to find user by provider ID
        $db->query("SELECT * FROM users WHERE {$provider}_id = :provider_id LIMIT 1");
        $db->bind(':provider_id', $providerId);
        $db->execute();
        $existingUser = $db->single();
        
        if ($existingUser) {
            // User found - log them in
            $_SESSION['user_id'] = $existingUser['id'];
            $_SESSION['user_email'] = $existingUser['email'];
            $_SESSION['user_name'] = $existingUser['first_name'] . ' ' . $existingUser['last_name'];
            $_SESSION['user_role'] = $existingUser['role'];
            
            // Update last login
            $db->query("UPDATE users SET last_login = NOW() WHERE id = :id");
            $db->bind(':id', $existingUser['id']);
            $db->execute();
            
            return ['success' => true, 'message' => 'Login successful', 'is_new' => false];
        }
        
        // If email exists, link social account to existing user
        if ($email) {
            $db->query("SELECT * FROM users WHERE email = :email LIMIT 1");
            $db->bind(':email', $email);
            $db->execute();
            $existingByEmail = $db->single();
            
            if ($existingByEmail) {
                // Link social account
                $db->query("UPDATE users SET {$provider}_id = :provider_id WHERE id = :id");
                $db->bind(':provider_id', $providerId);
                $db->bind(':id', $existingByEmail['id']);
                $db->execute();
                
                // Log them in
                $_SESSION['user_id'] = $existingByEmail['id'];
                $_SESSION['user_email'] = $existingByEmail['email'];
                $_SESSION['user_name'] = $existingByEmail['first_name'] . ' ' . $existingByEmail['last_name'];
                $_SESSION['user_role'] = $existingByEmail['role'];
                
                return ['success' => true, 'message' => 'Social account linked successfully', 'is_new' => false];
            }
        }
        
        // Create new user
        $firstName = $userData['given_name'] ?? $userData['first_name'] ?? explode(' ', $userData['name'])[0] ?? 'User';
        $lastName = $userData['family_name'] ?? $userData['last_name'] ?? '';
        $avatar = $userData['picture'] ?? null;
        
        if (is_array($avatar) && isset($avatar['data']['url'])) {
            $avatar = $avatar['data']['url'];
        }
        
        $db->query("INSERT INTO users (first_name, last_name, email, {$provider}_id, avatar, email_verified, status, role, created_at) 
                    VALUES (:first_name, :last_name, :email, :provider_id, :avatar, 1, 'active', 'customer', NOW())");
        $db->bind(':first_name', $firstName);
        $db->bind(':last_name', $lastName);
        $db->bind(':email', $email ?: $provider . '_' . $providerId . '@placeholder.com');
        $db->bind(':provider_id', $providerId);
        $db->bind(':avatar', $avatar);
        $db->execute();
        
        $newUserId = $db->lastInsertId();
        
        // Log them in
        $_SESSION['user_id'] = $newUserId;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_name'] = $firstName . ' ' . $lastName;
        $_SESSION['user_role'] = 'customer';
        
        return ['success' => true, 'message' => 'Account created successfully', 'is_new' => true];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}
