<?php
/**
 * NLP Chat Widget Component
 * Includes the chat interface in all pages
 * Role-aware initialization (supports guest users)
 */

// Initialize session if not already started
if (!isset($_SESSION)) {
    session_start();
}

// Set default values for guest users
$userRole = $_SESSION['role'] ?? 'guest';
$userName = $_SESSION['full_name'] ?? 'Guest User';
$userId = $_SESSION['user_id'] ?? null;

// Always show chat widget (for both logged-in and guest users)
?>

<!-- NLP Chat Widget -->
<script>
// Set user role for JavaScript
window.userRole = '<?php echo $userRole; ?>';
window.userName = '<?php echo addslashes($userName); ?>';
window.userId = <?php echo $userId ? 'true' : 'false'; ?>;
</script>

<!-- Include NLP Chat Styles -->
<link rel="stylesheet" href="<?php echo CSS_URL; ?>nlp-chat.css">

<!-- Include NLP Chat Script -->
<script src="<?php echo JS_URL; ?>nlp-chat.js"></script>

<!-- Chat Widget HTML will be inserted by JavaScript -->
