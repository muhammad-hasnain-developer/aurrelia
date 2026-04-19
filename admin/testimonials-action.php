<?php
// Testimonials Action Handler - Separate file to avoid headers already sent errors
ob_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isAdmin()) {
    redirect('../login.php');
}

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlashMessage('Invalid testimonial ID.', 'danger');
    redirect('testimonials.php');
    exit();
}

switch ($action) {
    case 'delete':
        // Get avatar filename before deleting
        $db->query("SELECT avatar FROM testimonials WHERE id = :id");
        $db->bind(':id', $id);
        $testimonial = $db->single();
        
        // Delete testimonial
        $db->query("DELETE FROM testimonials WHERE id = :id");
        $db->bind(':id', $id);
        
        if ($db->execute()) {
            // Delete image file if exists
            if ($testimonial && !empty($testimonial['avatar'])) {
                $imagePath = '../assets/images/testimonials/' . $testimonial['avatar'];
                if (file_exists($imagePath) && $testimonial['avatar'] !== 'avatar-default.jpg') {
                    unlink($imagePath);
                }
            }
            setFlashMessage('Testimonial deleted successfully!', 'success');
        } else {
            setFlashMessage('Failed to delete testimonial.', 'danger');
        }
        break;
        
    case 'toggle':
        $field = isset($_GET['field']) && $_GET['field'] === 'is_featured' ? 'is_featured' : 'is_active';
        
        $db->query("UPDATE testimonials SET {$field} = NOT {$field} WHERE id = :id");
        $db->bind(':id', $id);
        
        if ($db->execute()) {
            setFlashMessage('Status updated successfully!', 'success');
        } else {
            setFlashMessage('Failed to update status.', 'danger');
        }
        break;
        
    default:
        setFlashMessage('Invalid action.', 'danger');
}

redirect('testimonials.php');
exit();
