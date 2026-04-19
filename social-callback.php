<?php
/**
 * LUXEHOME - Social Login Callback Handler
 * Handles Google and Facebook OAuth callbacks
 */

require_once 'includes/config.php';
require_once 'includes/social-auth.php';

// Get provider from URL
$provider = $_GET['provider'] ?? '';
$code = $_GET['code'] ?? '';
$error = $_GET['error'] ?? '';

// Check for errors
if ($error) {
    setError('Social login failed: ' . $error);
    redirect('login.php');
    exit;
}

// Check if code is present
if (!$code) {
    setError('Authorization code not received');
    redirect('login.php');
    exit;
}

// Handle Google OAuth
if ($provider === 'google') {
    // Check if credentials are configured
    if (empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_CLIENT_SECRET)) {
        setError('Google login is not configured. Please contact admin.');
        redirect('login.php');
        exit;
    }
    
    // Exchange code for access token
    $tokenData = getGoogleAccessToken($code);
    
    if (!$tokenData || isset($tokenData['error'])) {
        setError('Failed to get access token from Google: ' . ($tokenData['error_description'] ?? 'Unknown error'));
        redirect('login.php');
        exit;
    }
    
    $accessToken = $tokenData['access_token'] ?? '';
    
    if (!$accessToken) {
        setError('Access token not received from Google');
        redirect('login.php');
        exit;
    }
    
    // Get user profile
    $userData = getGoogleUserProfile($accessToken);
    
    if (!$userData || isset($userData['error'])) {
        setError('Failed to get user profile from Google: ' . ($userData['error']['message'] ?? 'Unknown error'));
        redirect('login.php');
        exit;
    }
    
    // Handle login/register
    $result = handleSocialAuth('google', $userData);
    
    if ($result['success']) {
        if ($result['is_new']) {
            setSuccess('Welcome! Your account has been created successfully.');
        } else {
            setSuccess('Welcome back! You have logged in successfully.');
        }
        redirect('account.php');
    } else {
        setError($result['message']);
        redirect('login.php');
    }
    exit;
}

// Handle Facebook OAuth
if ($provider === 'facebook') {
    // Check if credentials are configured
    if (empty(FACEBOOK_APP_ID) || empty(FACEBOOK_APP_SECRET)) {
        setError('Facebook login is not configured. Please contact admin.');
        redirect('login.php');
        exit;
    }
    
    // Exchange code for access token
    $tokenData = getFacebookAccessToken($code);
    
    if (!$tokenData || isset($tokenData['error'])) {
        setError('Failed to get access token from Facebook: ' . ($tokenData['error']['message'] ?? 'Unknown error'));
        redirect('login.php');
        exit;
    }
    
    $accessToken = $tokenData['access_token'] ?? '';
    
    if (!$accessToken) {
        setError('Access token not received from Facebook');
        redirect('login.php');
        exit;
    }
    
    // Get user profile
    $userData = getFacebookUserProfile($accessToken);
    
    if (!$userData || isset($userData['error'])) {
        setError('Failed to get user profile from Facebook: ' . ($userData['error']['message'] ?? 'Unknown error'));
        redirect('login.php');
        exit;
    }
    
    // Handle login/register
    $result = handleSocialAuth('facebook', $userData);
    
    if ($result['success']) {
        if ($result['is_new']) {
            setSuccess('Welcome! Your account has been created successfully.');
        } else {
            setSuccess('Welcome back! You have logged in successfully.');
        }
        redirect('account.php');
    } else {
        setError($result['message']);
        redirect('login.php');
    }
    exit;
}

// Invalid provider
setError('Invalid social login provider');
redirect('login.php');
exit;
