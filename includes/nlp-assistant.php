<?php
/**
 * NLP Assistant Module - Courier Management System
 * Role-aware Natural Language Processing chatbot
 * 
 * Features:
 * - Role-based intent detection
 * - Dynamic response generation
 * - Direct navigation links
 * - Conversation logging
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

class NLPAssistant {
    private $pdo;
    private $userRole;
    private $userId;
    private $userName;
    
    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        $this->userRole = $_SESSION['role'] ?? 'guest';
        $this->userId = $_SESSION['user_id'] ?? null;
        $this->userName = $_SESSION['full_name'] ?? 'Guest User';
    }
    
    /**
     * Main processing function
     * @param string $query User's natural language query
     * @return array Response with text and navigation
     */
    public function processQuery($query) {
        // Log the conversation
        $this->logConversation($query);
        
        // Clean and normalize the query
        $normalizedQuery = $this->normalizeQuery($query);
        
        // Detect intent based on role
        $intent = $this->detectIntent($normalizedQuery);
        
        // Generate role-specific response
        $response = $this->generateResponse($intent, $normalizedQuery);
        
        // Log the response
        $this->logConversation($response['reply'], true);
        
        return $response;
    }
    
    /**
     * Normalize user query for better processing
     * @param string $query Raw user input
     * @return string Normalized query
     */
    private function normalizeQuery($query) {
        $query = strtolower(trim($query));
        
        // Remove common filler words
        $fillerWords = ['please', 'can you', 'could you', 'i want to', 'i need to', 'help me'];
        foreach ($fillerWords as $filler) {
            $query = str_replace($filler, '', $query);
        }
        
        return trim($query);
    }
    
    /**
     * Detect user intent based on keywords and role
     * @param string $query Normalized query
     * @return array Intent with confidence and parameters
     */
    private function detectIntent($query) {
        $intents = $this->getRoleBasedIntents();
        $bestMatch = ['intent' => 'general_help', 'confidence' => 0, 'params' => []];
        
        foreach ($intents as $intent => $patterns) {
            $confidence = $this->calculateConfidence($query, $patterns);
            if ($confidence > $bestMatch['confidence']) {
                $bestMatch = [
                    'intent' => $intent,
                    'confidence' => $confidence,
                    'params' => $this->extractParameters($query, $intent)
                ];
            }
        }
        
        return $bestMatch;
    }
    
    /**
     * Get role-specific intents and patterns
     * @return array Intent patterns by role
     */
    private function getRoleBasedIntents() {
        $baseIntents = [
            'greeting' => ['hello', 'hi', 'hey', 'good morning', 'good afternoon', 'good evening'],
            'help' => ['help', 'what can you do', 'how to use', 'guide me'],
            'logout' => ['logout', 'sign out', 'exit', 'log out']
        ];
        
        switch ($this->userRole) {
            case 'admin':
                return array_merge($baseIntents, $this->getAdminIntents());
            case 'agent':
                return array_merge($baseIntents, $this->getAgentIntents());
            case 'customer':
                return array_merge($baseIntents, $this->getCustomerIntents());
            case 'guest':
                return array_merge($baseIntents, $this->getGuestIntents());
            default:
                return $baseIntents;
        }
    }
    
    /**
     * Admin-specific intents
     * @return array Admin intent patterns
     */
    private function getAdminIntents() {
        return [
            // Courier Management
            'view_couriers' => ['show couriers', 'view couriers', 'all couriers', 'courier list', 'manage couriers', 'display couriers', 'list couriers', 'see couriers', 'courier management'],
            'create_courier' => ['create courier', 'new courier', 'add courier', 'book courier', 'make courier', 'generate courier', 'how to create courier', 'how create courier', 'how i create courier'],
            'delete_courier' => ['delete courier', 'remove courier', 'cancel courier', 'destroy courier', 'eliminate courier'],
            'courier_status' => ['courier status', 'update status', 'change status', 'modify status', 'shipment status', 'delivery status'],
            'track_courier' => ['track courier', 'find courier', 'locate courier', 'search courier', 'courier tracking'],
            'courier_details' => ['courier details', 'track courier', 'courier info', 'shipment details', 'delivery details'],
            
            // Agent Management
            'manage_agents' => ['agents', 'manage agents', 'agent list', 'show agents', 'agent management', 'display agents', 'list agents', 'see agents', 'all agents'],
            'create_agent' => ['create agent', 'new agent', 'add agent', 'register agent', 'make agent', 'generate agent', 'how to create agent', 'how create agent', 'how i create agent', 'how to add agent', 'how add agent', 'how i add agent', 'how to make agent', 'how make agent', 'how i make agent'],
            'delete_agent' => ['delete agent', 'remove agent', 'deactivate agent', 'destroy agent', 'eliminate agent'],
            'agent_details' => ['agent details', 'agent info', 'agent information', 'agent profile', 'agent data'],
            'assign_agent' => ['assign agent', 'allocate agent', 'give agent', 'provide agent', 'agent assignment'],
            'agent_performance' => ['agent performance', 'agent stats', 'agent analytics', 'agent data', 'agent reports'],
            
            // Customer Management
            'manage_customers' => ['customers', 'customer list', 'manage customers', 'show customers', 'display customers', 'list customers', 'see customers', 'all customers'],
            'customer_details' => ['customer details', 'customer info', 'customer information', 'customer profile', 'customer data'],
            'customer_history' => ['customer history', 'customer bookings', 'customer orders', 'customer shipments', 'customer records'],
            'customer_reports' => ['customer reports', 'customer analytics', 'customer statistics', 'customer data'],
            
            // Reports & Analytics
            'reports' => ['reports', 'download report', 'generate report', 'export data', 'analytics', 'create report', 'make report', 'get report'],
            'daily_report' => ['daily report', 'today report', 'daily statistics', 'today statistics', 'daily analytics'],
            'monthly_report' => ['monthly report', 'month report', 'monthly statistics', 'month statistics', 'monthly analytics'],
            'yearly_report' => ['yearly report', 'year report', 'yearly statistics', 'year statistics', 'yearly analytics'],
            'city_report' => ['city report', 'by city', 'city wise', 'city statistics', 'city analytics'],
            'agent_report' => ['agent report', 'agent performance', 'agent statistics', 'agent analytics', 'agent data'],
            'customer_report' => ['customer report', 'customer statistics', 'customer analytics', 'customer data'],
            
            // Email & Notifications
            'email_notifications' => ['send email', 'notifications', 'email customers', 'bulk email', 'email notification', 'notify customer', 'email courier', 'send notification', 'email alert', 'email update'],
            'bulk_email' => ['bulk email', 'mass email', 'send to all', 'email everyone', 'broadcast email'],
            'email_template' => ['email template', 'email format', 'email design', 'email layout'],
            
            // System Management
            'system_settings' => ['settings', 'configuration', 'system config', 'admin settings', 'system settings', 'config', 'system config', 'admin config'],
            'user_management' => ['user management', 'manage users', 'user admin', 'user control', 'user settings'],
            'security_settings' => ['security settings', 'security', 'security config', 'security management', 'security control'],
            'backup_restore' => ['backup', 'restore', 'backup data', 'restore data', 'data backup', 'data restore'],
            
            // Dashboard & Overview
            'dashboard_stats' => ['dashboard', 'statistics', 'stats', 'overview', 'summary', 'admin dashboard', 'main page', 'home', 'admin home', 'control panel'],
            'quick_stats' => ['quick stats', 'summary', 'overview stats', 'key metrics', 'important numbers'],
            'performance' => ['performance', 'system performance', 'admin performance', 'system stats'],
            
            // Website & System Info
            'about_website' => ['about website', 'tell me about website', 'website', 'what is this website', 'about this site', 'what does this website do', 'website features', 'what can i do here', 'about this platform', 'tell me about this website', 'tell me about some this website', 'about this web', 'what is this site', 'what is this platform', 'about the website', 'about the site', 'about the platform', 'website info', 'site info', 'platform info', 'website details', 'site details', 'platform details'],
            'website_features' => ['features', 'what features', 'website features', 'what can i do', 'capabilities', 'functionality', 'what does this do', 'platform features', 'site features', 'website capabilities', 'site capabilities', 'platform capabilities', 'what features do you have', 'what can this website do', 'what can this site do', 'what can this platform do'],
            'company_info' => ['company', 'about company', 'who are you', 'company details', 'business info', 'about us', 'company background', 'our company', 'company information', 'business details', 'company profile', 'business profile', 'about the company', 'about the business', 'company overview', 'business overview'],
            'how_to_use' => ['how to use', 'how does it work', 'how to get started', 'tutorial', 'guide', 'instructions', 'step by step', 'how to begin', 'getting started guide', 'how to use this website', 'how to use this site', 'how to use this platform', 'how does this work', 'how does this website work', 'how does this site work', 'how does this platform work'],
            'benefits' => ['benefits', 'advantages', 'why choose', 'what makes you different', 'why use this service', 'why choose us', 'our advantages', 'what makes us special', 'why use this website', 'why use this site', 'why use this platform', 'what are the benefits', 'what are the advantages', 'why should i use this', 'why should i choose this'],
            
            // Profile & Account
            'profile' => ['profile', 'my profile', 'account settings', 'personal info', 'admin profile', 'my account'],
            'change_password' => ['change password', 'update password', 'new password', 'password change', 'reset password'],
            'logout' => ['logout', 'sign out', 'exit', 'log out', 'sign off', 'disconnect']
        ];
    }
    
    /**
     * Agent-specific intents
     * @return array Agent intent patterns
     */
    private function getAgentIntents() {
        return [
            // Courier Management
            'my_couriers' => ['my couriers', 'assigned couriers', 'my deliveries', 'courier list', 'my shipments', 'assigned shipments', 'my tasks', 'delivery tasks'],
            'update_status' => ['update status', 'change status', 'mark delivered', 'status update', 'modify status', 'change delivery status', 'update delivery', 'mark as delivered', 'delivery complete'],
            'courier_details' => ['courier details', 'track courier', 'shipment info', 'delivery details', 'courier info', 'shipment details', 'delivery info'],
            'courier_history' => ['courier history', 'delivery history', 'past deliveries', 'completed deliveries', 'delivery records'],
            'pending_deliveries' => ['pending deliveries', 'pending couriers', 'upcoming deliveries', 'scheduled deliveries', 'today deliveries'],
            'completed_deliveries' => ['completed deliveries', 'delivered couriers', 'finished deliveries', 'done deliveries'],
            
            // Communication
            'send_email' => ['send email', 'notify customer', 'email customer', 'contact customer', 'send notification', 'email notification', 'notify about delivery', 'contact about courier'],
            'call_customer' => ['call customer', 'phone customer', 'contact customer', 'customer phone', 'customer contact'],
            'customer_communication' => ['customer communication', 'talk to customer', 'customer interaction', 'customer service'],
            
            // Reports & Analytics
            'branch_report' => ['branch report', 'my report', 'download report', 'export data', 'agent report', 'performance report', 'my performance'],
            'daily_report' => ['daily report', 'today report', 'daily performance', 'today performance', 'daily stats'],
            'weekly_report' => ['weekly report', 'week report', 'weekly performance', 'week performance', 'weekly stats'],
            'monthly_report' => ['monthly report', 'month report', 'monthly performance', 'month performance', 'monthly stats'],
            'delivery_stats' => ['delivery stats', 'delivery statistics', 'delivery performance', 'delivery analytics', 'delivery data'],
            
            // Dashboard & Overview
            'dashboard' => ['dashboard', 'overview', 'my stats', 'performance', 'agent dashboard', 'my dashboard', 'control panel'],
            'quick_stats' => ['quick stats', 'summary', 'overview stats', 'key metrics', 'important numbers', 'my numbers'],
            'performance' => ['performance', 'my performance', 'agent performance', 'delivery performance', 'work performance'],
            
            // Profile & Account Management
            'profile' => ['profile', 'my profile', 'account settings', 'personal info', 'agent profile', 'my account', 'check profile', 'how to check profile', 'view profile', 'profile info', 'account info', 'personal details', 'profile details', 'my details', 'account details'],
            'update_profile' => ['update profile', 'edit profile', 'change profile', 'modify profile', 'update personal info', 'edit personal info', 'change personal info', 'modify personal info', 'update account', 'edit account', 'change account'],
            'change_password' => ['change password', 'update password', 'new password', 'password change', 'reset password', 'change my password', 'update my password', 'new password', 'password reset'],
            'account_settings' => ['account settings', 'settings', 'preferences', 'account preferences', 'user settings', 'my settings', 'agent settings'],
            
            // Help & Support
            'help' => ['help', 'support', 'assistance', 'need help', 'can you help', 'how to use', 'guide', 'customer support', 'agent help', 'help me', 'i need help', 'how can you help'],
            'training' => ['training', 'tutorial', 'how to', 'learning', 'agent training', 'delivery training', 'system training', 'how to use system', 'learn system'],
            'faq' => ['faq', 'frequently asked', 'common questions', 'help questions', 'support questions', 'questions', 'answers'],
            
            // Logout
            'logout' => ['logout', 'sign out', 'exit', 'log out', 'sign off', 'disconnect']
        ];
    }
    
    /**
     * Customer-specific intents
     * @return array Customer intent patterns
     */
    private function getCustomerIntents() {
        return [
            // Package Tracking
            'track_shipment' => ['track', 'tracking', 'where is my package', 'shipment status', 'delivery status', 'find my package', 'locate package', 'package location', 'track my shipment', 'where is my shipment'],
            'tracking_number' => ['tracking number', 'tracking code', 'tracking id', 'shipment number', 'courier number'],
            'delivery_status' => ['delivery status', 'shipment status', 'package status', 'delivery progress', 'shipment progress'],
            
            // Booking & Shipping
            'book_courier' => ['book', 'new booking', 'send package', 'create courier', 'book courier', 'book delivery', 'book shipment', 'new shipment', 'send courier', 'create booking', 'how to book', 'how book', 'how i book'],
            'booking_form' => ['booking form', 'new booking form', 'courier form', 'shipment form', 'delivery form'],
            'booking_help' => ['booking help', 'how to book', 'booking guide', 'booking tutorial', 'booking instructions'],
            'booking_requirements' => ['booking requirements', 'what do i need', 'booking info', 'booking details', 'booking process'],
            
            // My Account
            'my_bookings' => ['my bookings', 'booking history', 'my shipments', 'past orders', 'my deliveries', 'my couriers', 'order history', 'shipment history'],
            'active_bookings' => ['active bookings', 'current bookings', 'ongoing shipments', 'pending deliveries', 'active deliveries'],
            'completed_bookings' => ['completed bookings', 'delivered orders', 'finished shipments', 'completed deliveries'],
            'cancelled_bookings' => ['cancelled bookings', 'cancelled orders', 'cancelled shipments', 'cancelled deliveries'],
            
            // Payment & Invoices
            'invoice' => ['invoice', 'bill', 'receipt', 'payment', 'download invoice', 'my invoice', 'billing', 'payment receipt'],
            'payment_status' => ['payment status', 'payment info', 'payment details', 'billing status', 'payment history'],
            'payment_methods' => ['payment methods', 'how to pay', 'payment options', 'billing options', 'payment ways'],
            'payment_help' => ['payment help', 'payment support', 'billing help', 'payment assistance', 'payment guide'],
            
            // Profile & Account
            'profile' => ['profile', 'my profile', 'account', 'personal info', 'settings', 'my account', 'account settings', 'personal details'],
            'update_profile' => ['update profile', 'edit profile', 'change profile', 'modify profile', 'update personal info'],
            'change_password' => ['change password', 'update password', 'new password', 'password change', 'reset password'],
            'account_settings' => ['account settings', 'settings', 'preferences', 'account preferences', 'user settings'],
            
            // Dashboard & Overview
            'dashboard' => ['dashboard', 'overview', 'my stats', 'summary', 'my dashboard', 'customer dashboard', 'home', 'main page'],
            'quick_stats' => ['quick stats', 'my stats', 'summary', 'overview stats', 'key metrics', 'my numbers'],
            'recent_activity' => ['recent activity', 'recent bookings', 'recent shipments', 'recent deliveries', 'activity history'],
            
            // Profile & Account Management
            'profile' => ['profile', 'my profile', 'account', 'personal info', 'settings', 'my account', 'account settings', 'personal details', 'check profile', 'how to check profile', 'view profile', 'profile info', 'account info', 'profile details', 'my details', 'account details'],
            'update_profile' => ['update profile', 'edit profile', 'change profile', 'modify profile', 'update personal info', 'edit personal info', 'change personal info', 'modify personal info', 'update account', 'edit account', 'change account'],
            'change_password' => ['change password', 'update password', 'new password', 'password change', 'reset password', 'change my password', 'update my password', 'password reset'],
            'account_settings' => ['account settings', 'settings', 'preferences', 'account preferences', 'user settings', 'my settings', 'customer settings'],
            
            // Help & Support
            'help' => ['help', 'support', 'assistance', 'need help', 'can you help', 'how to use', 'guide', 'customer support', 'customer help', 'help me', 'i need help', 'how can you help'],
            'contact_support' => ['contact support', 'support contact', 'customer service', 'get help', 'support team', 'contact customer service', 'reach support'],
            'faq' => ['faq', 'frequently asked', 'common questions', 'help questions', 'support questions', 'questions', 'answers'],
            'tutorial' => ['tutorial', 'how to', 'guide', 'instructions', 'step by step', 'learning', 'how to use', 'user guide'],
            
            // Notifications
            'notifications' => ['notifications', 'alerts', 'updates', 'notify me', 'email notifications', 'sms notifications'],
            'notification_settings' => ['notification settings', 'alert settings', 'notification preferences', 'notification options'],
            
            // Address Management
            'addresses' => ['addresses', 'my addresses', 'delivery addresses', 'pickup addresses', 'address book'],
            'add_address' => ['add address', 'new address', 'create address', 'save address', 'add delivery address'],
            'edit_address' => ['edit address', 'update address', 'modify address', 'change address', 'update delivery address'],
            
            // Logout
            'logout' => ['logout', 'sign out', 'exit', 'log out', 'sign off', 'disconnect']
        ];
    }
    
    /**
     * Guest user intents
     * @return array Guest intent patterns
     */
    private function getGuestIntents() {
        return [
            'track_shipment' => ['track', 'tracking', 'where is my package', 'shipment status', 'delivery status', 'track package', 'find my package', 'locate package'],
            'book_courier' => ['book courier', 'book a courier', 'how can i book a courier', 'book package', 'send package', 'ship package', 'book delivery', 'create booking', 'new booking', 'book shipment', 'how to book', 'booking process'],
            'about_services' => ['services', 'what services', 'courier services', 'delivery services', 'about services', 'service types', 'what do you offer', 'delivery options'],
            'pricing' => ['pricing', 'rates', 'cost', 'price', 'how much', 'charges', 'fee', 'rate calculator', 'calculate cost', 'pricing information'],
            'contact' => ['contact', 'contact us', 'phone', 'email', 'support', 'help', 'customer service', 'support team', 'get in touch', 'reach us'],
            'login' => ['login', 'sign in', 'log in', 'access', 'enter', 'sign into', 'access account'],
            'register' => ['register', 'sign up', 'create account', 'join', 'new account', 'create profile', 'become member', 'open account'],
            'about_website' => ['about website', 'tell me about website', 'website', 'webiste', 'tell me about the website', 'what is this website', 'about this site', 'what does this website do', 'website features', 'what can i do here', 'about this platform', 'tell me about this website', 'tell me about some this website', 'about this web', 'what is this site', 'what is this platform', 'about the website', 'about the site', 'about the platform', 'website info', 'site info', 'platform info', 'website details', 'site details', 'platform details', 'website description', 'site description', 'platform description', 'tell about website', 'tell me about website', 'explain website', 'describe website', 'website purpose', 'what website is this', 'what site is this', 'hey tell me about website', 'hey tell me about the website', 'tell me what is this website'],
            'home' => ['home', 'main page', 'homepage', 'landing page', 'start here', 'main site', 'home page', 'main website', 'start page'],
            'features' => ['features', 'what features', 'website features', 'what can i do', 'capabilities', 'functionality', 'what does this do', 'platform features', 'site features', 'website capabilities', 'site capabilities', 'platform capabilities', 'what features do you have', 'what can this website do', 'what can this site do', 'what can this platform do'],
            'company_info' => ['company', 'about company', 'who are you', 'company details', 'business info', 'about us', 'company background', 'our company', 'company information', 'business details', 'company profile', 'business profile', 'about the company', 'about the business', 'company overview', 'business overview'],
            'how_to_use' => ['how to use', 'how does it work', 'how to get started', 'tutorial', 'guide', 'instructions', 'step by step', 'how to begin', 'getting started guide', 'how to use this website', 'how to use this site', 'how to use this platform', 'how does this work', 'how does this website work', 'how does this site work', 'how does this platform work'],
            'benefits' => ['benefits', 'advantages', 'why choose', 'what makes you different', 'why use this service', 'why choose us', 'our advantages', 'what makes us special', 'why use this website', 'why use this site', 'why use this platform', 'what are the benefits', 'what are the advantages', 'why should i use this', 'why should i choose this'],
            'delivery_info' => ['delivery', 'delivery time', 'how long', 'delivery speed', 'delivery options', 'fast delivery', 'express delivery', 'delivery timeframes'],
            'coverage' => ['coverage', 'cities', 'where do you deliver', 'delivery areas', 'service areas', 'which cities', 'coverage areas'],
            'security' => ['security', 'safe', 'secure', 'protection', 'insurance', 'package safety', 'secure delivery'],
            'payment' => ['payment', 'pay', 'payment methods', 'how to pay', 'payment options', 'billing', 'payment process'],
            'tracking' => ['tracking number', 'tracking code', 'how to track', 'tracking system', 'real time tracking', 'package location'],
            'account' => ['account', 'profile', 'my account', 'user account', 'customer account', 'account management'],
            'help_support' => ['help', 'support', 'assistance', 'need help', 'can you help', 'how can you help', 'support options']
        ];
    }
    
    /**
     * Calculate confidence score for intent matching
     * @param string $query User query
     * @param array $patterns Intent patterns
     * @return float Confidence score (0-1)
     */
    private function calculateConfidence($query, $patterns) {
        $query = strtolower(trim($query));
        $maxScore = 0;
        
        foreach ($patterns as $pattern) {
            $pattern = strtolower(trim($pattern));
            $score = 0;
            
            // Exact match (highest score)
            if ($query === $pattern) {
                $score = 1.0;
            }
            // Contains match (high score)
            elseif (strpos($query, $pattern) !== false) {
                $score = 0.9;
            }
            // Word-based matching (medium-high score)
            elseif ($this->hasWordMatch($query, $pattern)) {
                $score = 0.8;
            }
            // Fuzzy match for typos (medium score)
            else {
                $similarity = $this->calculateSimilarity($query, $pattern);
                if ($similarity > 0.6) {
                    $score = $similarity;
                }
            }
            
            $maxScore = max($maxScore, $score);
        }
        
        return $maxScore;
    }
    
    /**
     * Check if query has word-based match with pattern
     * @param string $query User query
     * @param string $pattern Pattern to match
     * @return bool True if words match
     */
    private function hasWordMatch($query, $pattern) {
        $queryWords = explode(' ', $query);
        $patternWords = explode(' ', $pattern);
        
        $matchCount = 0;
        foreach ($patternWords as $patternWord) {
            foreach ($queryWords as $queryWord) {
                if (strpos($queryWord, $patternWord) !== false || strpos($patternWord, $queryWord) !== false) {
                    $matchCount++;
                    break;
                }
            }
        }
        
        // If more than 50% of pattern words match, consider it a match
        return $matchCount >= ceil(count($patternWords) * 0.5);
    }
    
    /**
     * Calculate similarity between two strings (for typo handling)
     * @param string $str1 First string
     * @param string $str2 Second string
     * @return float Similarity score (0-1)
     */
    private function calculateSimilarity($str1, $str2) {
        // Handle common typos
        $typos = [
            'webiste' => 'website',
            'websit' => 'website',
            'webstie' => 'website',
            'websit' => 'website'
        ];
        
        $str1 = strtolower($str1);
        $str2 = strtolower($str2);
        
        // Check for typo corrections
        foreach ($typos as $typo => $correct) {
            if (strpos($str1, $typo) !== false && strpos($str2, $correct) !== false) {
                return 0.9; // High similarity for corrected typos
            }
        }
        
        // Use levenshtein distance for similarity
        $distance = levenshtein($str1, $str2);
        $maxLength = max(strlen($str1), strlen($str2));
        
        if ($maxLength == 0) return 0;
        
        return 1 - ($distance / $maxLength);
    }
    
    /**
     * Extract parameters from query
     * @param string $query User query
     * @param string $intent Detected intent
     * @return array Extracted parameters
     */
    private function extractParameters($query, $intent) {
        $params = [];
        
        // Extract city names
        if (preg_match('/\b(karachi|lahore|islamabad|rawalpindi|faisalabad|multan|peshawar|quetta|sialkot|gujranwala)\b/', $query, $matches)) {
            $params['city'] = ucfirst($matches[1]);
        }
        
        // Extract status
        if (preg_match('/\b(pending|delivered|in transit|picked up|out for delivery|cancelled)\b/', $query, $matches)) {
            $params['status'] = $matches[1];
        }
        
        // Extract tracking number
        if (preg_match('/\b(cms\d+)/i', $query, $matches)) {
            $params['tracking_number'] = strtoupper($matches[1]);
        }
        
        return $params;
    }
    
    /**
     * Generate role-specific response
     * @param array $intent Detected intent
     * @param string $query Original query
     * @return array Response with text and navigation
     */
    private function generateResponse($intent, $query) {
        $intentType = $intent['intent'];
        $params = $intent['params'];
        
        switch ($intentType) {
            case 'greeting':
                return $this->handleGreeting();
            case 'help':
                return $this->handleHelp();
            case 'logout':
                return $this->handleLogout();
            default:
                return $this->handleRoleSpecificIntent($intentType, $params, $query);
        }
    }
    
    /**
     * Handle greeting intent
     * @return array Greeting response
     */
    private function handleGreeting() {
        $greetings = [
            "Hello {$this->userName}! How can I help you today?",
            "Hi there! What would you like to do?",
            "Good to see you! How can I assist you?",
            "Welcome back! What can I help you with?"
        ];
        
        return [
            'reply' => $greetings[array_rand($greetings)],
            'link' => null,
            'action' => 'greeting'
        ];
    }
    
    /**
     * Handle help intent
     * @return array Help response
     */
    private function handleHelp() {
        $helpText = $this->getRoleSpecificHelp();
        
        return [
            'reply' => $helpText,
            'link' => null,
            'action' => 'help'
        ];
    }
    
    /**
     * Handle logout intent
     * @return array Logout response
     */
    private function handleLogout() {
        return [
            'reply' => "You can logout by clicking the logout button in the top-right corner or use the sidebar menu.",
            'link' => 'logout.php',
            'action' => 'logout'
        ];
    }
    
    /**
     * Handle role-specific intents
     * @param string $intentType Intent type
     * @param array $params Extracted parameters
     * @param string $query Original query
     * @return array Role-specific response
     */
    private function handleRoleSpecificIntent($intentType, $params, $query) {
        switch ($this->userRole) {
            case 'admin':
                return $this->handleAdminIntent($intentType, $params, $query);
            case 'agent':
                return $this->handleAgentIntent($intentType, $params, $query);
            case 'customer':
                return $this->handleCustomerIntent($intentType, $params, $query);
            case 'guest':
                return $this->handleGuestIntent($intentType, $params, $query);
            default:
                return $this->handleGeneralIntent($intentType, $params, $query);
        }
    }
    
    /**
     * Handle admin-specific intents
     * @param string $intentType Intent type
     * @param array $params Parameters
     * @param string $query Query
     * @return array Admin response
     */
    private function handleAdminIntent($intentType, $params, $query) {
        switch ($intentType) {
            case 'view_couriers':
                return [
                    'reply' => "Here's the courier management page where you can view, edit, and manage all couriers.",
                    'link' => 'manage-couriers.php',
                    'action' => 'navigate'
                ];
                
            case 'create_courier':
                return [
                    'reply' => "📦 **Create New Courier:**\n\n**Step 1:** Go to New Courier page\n**Step 2:** Fill in sender details\n**Step 3:** Add receiver information\n**Step 4:** Select service type\n**Step 5:** Set pickup and delivery dates\n**Step 6:** Assign to agent\n**Step 7:** Generate tracking number\n\n**Required Information:**\n• Sender and receiver details\n• Package weight and dimensions\n• Pickup and delivery addresses\n• Service type and pricing\n• Agent assignment\n\n**Need help?** Contact support team!",
                    'link' => 'new-courier.php',
                    'action' => 'navigate'
                ];
                
            case 'create_agent':
                return [
                    'reply' => "👤 **Create New Agent:**\n\n**Step 1:** Go to Agent Management\n**Step 2:** Click 'Add New Agent'\n**Step 3:** Fill in agent details\n**Step 4:** Set branch and city\n**Step 5:** Create login credentials\n**Step 6:** Assign permissions\n**Step 7:** Send welcome email\n\n**Required Information:**\n• Full name and contact details\n• Branch assignment\n• City and area coverage\n• Login credentials\n• Permission levels\n\n**Agent will receive:**\n• Login credentials via email\n• Branch assignment details\n• Training materials\n• System access instructions",
                    'link' => 'agents.php',
                    'action' => 'navigate'
                ];
                
            case 'delete_courier':
                return [
                    'reply' => "⚠️ **Delete Courier:**\n\n**Warning:** This action cannot be undone!\n\n**Steps to Delete:**\n1. Go to Courier Management\n2. Find the courier to delete\n3. Click 'Delete' button\n4. Confirm deletion\n5. Update customer if needed\n\n**Before Deleting:**\n• Check if courier is delivered\n• Notify customer if necessary\n• Update agent assignments\n• Archive important data\n\n**Alternative Options:**\n• Cancel instead of delete\n• Mark as cancelled\n• Update status only",
                    'link' => 'manage-couriers.php',
                    'action' => 'navigate'
                ];
                
            case 'delete_agent':
                return [
                    'reply' => "⚠️ **Delete Agent:**\n\n**Warning:** This will remove agent access permanently!\n\n**Steps to Delete:**\n1. Go to Agent Management\n2. Find the agent to delete\n3. Click 'Delete' button\n4. Confirm deletion\n5. Reassign active couriers\n\n**Before Deleting:**\n• Reassign active couriers\n• Transfer responsibilities\n• Notify affected customers\n• Archive agent data\n\n**Alternative Options:**\n• Deactivate instead of delete\n• Suspend account\n• Change permissions only",
                    'link' => 'agents.php',
                    'action' => 'navigate'
                ];
                
            case 'manage_agents':
                $cityFilter = isset($params['city']) ? " for {$params['city']}" : "";
                return [
                    'reply' => "Here's the agent management page{$cityFilter}. You can create, edit, and manage agent accounts.",
                    'link' => 'agents.php',
                    'action' => 'navigate'
                ];
                
            case 'manage_customers':
                return [
                    'reply' => "Here's the customer management page. You can view and manage all customer accounts.",
                    'link' => 'customers.php',
                    'action' => 'navigate'
                ];
                
            case 'reports':
                return [
                    'reply' => "Here's the reports page. You can generate and download various reports including revenue, agent performance, and customer analytics.",
                    'link' => 'reports.php',
                    'action' => 'navigate'
                ];
                
            case 'dashboard_stats':
                return [
                    'reply' => "Here's your admin dashboard with comprehensive statistics and system overview.",
                    'link' => 'dashboard.php',
                    'action' => 'navigate'
                ];
                
            case 'email_notifications':
                return [
                    'reply' => "📧 **Email Notification System:**\n\n**Send Notifications:**\n• Individual customer emails\n• Bulk email campaigns\n• Automated notifications\n• Status updates\n• Delivery confirmations\n\n**Email Types:**\n• Booking confirmations\n• Status updates\n• Delivery notifications\n• Payment reminders\n• Service announcements\n\n**Features:**\n• Template management\n• Recipient selection\n• Scheduling options\n• Delivery tracking\n• Response monitoring\n\n**Send email notifications now!**",
                    'link' => 'send-email.php',
                    'action' => 'navigate'
                ];
                
            case 'daily_report':
                return [
                    'reply' => "📊 **Daily Report:**\n\n**Today's Statistics:**\n• New bookings received\n• Deliveries completed\n• Revenue generated\n• Agent performance\n• Customer activity\n• System usage\n\n**Report Includes:**\n• Courier statistics\n• Agent performance\n• Revenue breakdown\n• Customer analytics\n• Delivery metrics\n• System health\n\n**Generate daily report now!**",
                    'link' => 'reports.php',
                    'action' => 'navigate'
                ];
                
            case 'monthly_report':
                return [
                    'reply' => "📈 **Monthly Report:**\n\n**Monthly Statistics:**\n• Total bookings\n• Revenue analysis\n• Agent performance\n• Customer growth\n• Delivery success rate\n• System metrics\n\n**Report Features:**\n• Comparative analysis\n• Trend identification\n• Performance metrics\n• Revenue breakdown\n• Customer insights\n• Agent rankings\n\n**Generate monthly report now!**",
                    'link' => 'reports.php',
                    'action' => 'navigate'
                ];
                
            case 'city_report':
                return [
                    'reply' => "🏙️ **City-wise Report:**\n\n**City Statistics:**\n• Bookings by city\n• Delivery performance\n• Agent coverage\n• Revenue by location\n• Customer distribution\n• Service quality\n\n**Available Cities:**\n• Karachi, Lahore, Islamabad\n• Rawalpindi, Faisalabad\n• Multan, Peshawar\n• And many more!\n\n**Generate city report now!**",
                    'link' => 'reports.php',
                    'action' => 'navigate'
                ];
                
            case 'agent_report':
                return [
                    'reply' => "👥 **Agent Performance Report:**\n\n**Agent Statistics:**\n• Individual performance\n• Delivery success rate\n• Customer satisfaction\n• Revenue generated\n• Work efficiency\n• Branch performance\n\n**Report Features:**\n• Performance rankings\n• Success metrics\n• Improvement areas\n• Training needs\n• Recognition opportunities\n• Performance trends\n\n**Generate agent report now!**",
                    'link' => 'reports.php',
                    'action' => 'navigate'
                ];
                
            case 'bulk_email':
                return [
                    'reply' => "📧 **Bulk Email System:**\n\n**Send to Multiple Recipients:**\n• All customers\n• Specific city customers\n• Agent groups\n• Customer segments\n• Custom lists\n\n**Email Types:**\n• Promotional offers\n• Service updates\n• System notifications\n• Holiday greetings\n• Policy changes\n• Maintenance alerts\n\n**Features:**\n• Template selection\n• Recipient filtering\n• Scheduling options\n• Delivery tracking\n• Response monitoring\n\n**Send bulk email now!**",
                    'link' => 'bulk-email.php',
                    'action' => 'navigate'
                ];
                
            case 'user_management':
                return [
                    'reply' => "👤 **User Management:**\n\n**Manage All Users:**\n• Admin accounts\n• Agent accounts\n• Customer accounts\n• User permissions\n• Access controls\n• Account status\n\n**User Operations:**\n• Create new users\n• Edit user details\n• Change permissions\n• Reset passwords\n• Deactivate accounts\n• View user activity\n\n**Security Features:**\n• Role-based access\n• Permission management\n• Activity logging\n• Security monitoring\n• Access controls\n\n**Access user management now!**",
                    'link' => 'users.php',
                    'action' => 'navigate'
                ];
                
            case 'security_settings':
                return [
                    'reply' => "🔒 **Security Settings:**\n\n**Security Features:**\n• Password policies\n• Login restrictions\n• Session management\n• Access controls\n• Security monitoring\n• Audit logging\n\n**Security Options:**\n• Two-factor authentication\n• IP restrictions\n• Session timeout\n• Password requirements\n• Login attempts\n• Security alerts\n\n**Protect your system!**",
                    'link' => 'security.php',
                    'action' => 'navigate'
                ];
                
            case 'backup_restore':
                return [
                    'reply' => "💾 **Backup & Restore:**\n\n**Backup Options:**\n• Full system backup\n• Database backup\n• File backup\n• Scheduled backups\n• Manual backups\n• Cloud backup\n\n**Restore Options:**\n• Restore from backup\n• Point-in-time recovery\n• Selective restore\n• Emergency restore\n• Data recovery\n• System recovery\n\n**Protect your data!**",
                    'link' => 'backup.php',
                    'action' => 'navigate'
                ];
                
            case 'about_website':
                return [
                    'reply' => "🌐 **About This Website:**\n\n**Swift Courier Pakistan** is a comprehensive Courier Management System that provides:\n\n📦 **Package Management:**\n• Real-time tracking system\n• Complete courier lifecycle management\n• Multi-status updates\n• Delivery confirmation\n\n👥 **Multi-Role Platform:**\n• Admin dashboard for system management\n• Agent portal for delivery operations\n• Customer portal for booking and tracking\n• Public tracking for guests\n\n🏢 **Business Features:**\n• Agent and customer management\n• Comprehensive reporting system\n• Email notification system\n• Revenue and analytics tracking\n\n🔒 **Security & Technology:**\n• Secure user authentication\n• Role-based access control\n• Modern responsive design\n• Real-time data updates\n\n**This is your complete courier business solution!**",
                    'link' => 'index.php',
                    'action' => 'navigate'
                ];
                
            case 'website_features':
                return [
                    'reply' => "🌟 **Website Features:**\n\n**For Admins:**\n• Complete system management\n• Agent and customer management\n• Advanced analytics and reports\n• Email notification system\n• Security and backup controls\n• Revenue tracking\n\n**For Agents:**\n• Delivery task management\n• Status update system\n• Customer communication\n• Performance tracking\n• Branch reporting\n\n**For Customers:**\n• Package booking system\n• Real-time tracking\n• Booking history\n• Invoice management\n• Profile management\n\n**For Everyone:**\n• Public package tracking\n• Responsive design\n• Modern interface\n• Secure platform\n• Real-time updates\n\n**Explore all features from your dashboard!**",
                    'link' => 'dashboard.php',
                    'action' => 'navigate'
                ];
                
            case 'company_info':
                return [
                    'reply' => "🏢 **About Swift Courier Pakistan:**\n\n**We are a leading courier and logistics company providing:**\n\n✅ **Fast & Reliable Delivery** across all major cities\n✅ **Secure Package Handling** with insurance options\n✅ **Real-time Tracking** for all shipments\n✅ **Professional Service** with experienced team\n✅ **Modern Technology** for efficient operations\n\n**Our Services:**\n• Same-day delivery in major cities\n• Express delivery options\n• Package insurance\n• Real-time monitoring\n• Professional customer service\n\n**Contact Information:**\n• **Head Office:** 123 Main Boulevard, Gulberg III, Lahore\n• **Phone:** +92-300-1234567\n• **Email:** info@swiftcourier.pk\n• **Website:** www.swiftcourier.pk\n\n**Trusted by thousands of customers across Pakistan!**",
                    'link' => 'about.php',
                    'action' => 'navigate'
                ];
                
            case 'how_to_use':
                return [
                    'reply' => "📖 **How to Use This Website:**\n\n**As an Admin:**\n1. **Dashboard:** View system overview and statistics\n2. **Manage Agents:** Create and manage delivery agents\n3. **Manage Customers:** View and manage customer accounts\n4. **Courier Management:** Create, track, and manage shipments\n5. **Reports:** Generate comprehensive business reports\n6. **Email System:** Send notifications to customers\n\n**Key Admin Functions:**\n• Create new agents and assign branches\n• Monitor all courier activities\n• Generate revenue and performance reports\n• Manage system settings and security\n• Send bulk email notifications\n\n**Navigation:** Use the sidebar menu to access all features\n**Help:** Each page has contextual help and guidance\n\n**Start with your dashboard to explore all features!**",
                    'link' => 'dashboard.php',
                    'action' => 'navigate'
                ];
                
            case 'benefits':
                return [
                    'reply' => "🎯 **Benefits of This System:**\n\n**For Your Business:**\n• **Complete Automation:** Streamline all courier operations\n• **Real-time Tracking:** Monitor every package in real-time\n• **Professional Management:** Organize agents and customers efficiently\n• **Comprehensive Reports:** Track performance and revenue\n• **Email Integration:** Automated customer notifications\n\n**For Your Team:**\n• **Easy-to-Use Interface:** Intuitive design for all users\n• **Role-based Access:** Secure access for different user types\n• **Mobile Responsive:** Works on all devices\n• **Real-time Updates:** Instant status changes\n• **Professional Tools:** Everything needed for courier business\n\n**For Your Customers:**\n• **Easy Booking:** Simple package booking process\n• **Real-time Tracking:** Know exactly where packages are\n• **Professional Service:** Reliable and secure delivery\n• **Customer Portal:** Manage bookings and invoices\n\n**This system will transform your courier business!**",
                    'link' => 'dashboard.php',
                    'action' => 'navigate'
                ];
                
            default:
                return $this->handleGeneralIntent($intentType, $params, $query);
        }
    }
    
    /**
     * Handle agent-specific intents
     * @param string $intentType Intent type
     * @param array $params Parameters
     * @param string $query Query
     * @return array Agent response
     */
    private function handleAgentIntent($intentType, $params, $query) {
        switch ($intentType) {
            case 'my_couriers':
                return [
                    'reply' => "Here are your assigned couriers. You can view and update their status.",
                    'link' => 'my-couriers.php',
                    'action' => 'navigate'
                ];
                
            case 'update_status':
                return [
                    'reply' => "You can update courier status from the courier details page. Click on any courier to update its status.",
                    'link' => 'my-couriers.php',
                    'action' => 'navigate'
                ];
                
            case 'courier_details':
                if (isset($params['tracking_number'])) {
                    return [
                        'reply' => "Let me find the details for tracking number {$params['tracking_number']}.",
                        'link' => 'courier-details.php?tracking=' . $params['tracking_number'],
                        'action' => 'navigate'
                    ];
                }
                return [
                    'reply' => "You can view courier details from your assigned couriers list.",
                    'link' => 'my-couriers.php',
                    'action' => 'navigate'
                ];
                
            case 'send_email':
                return [
                    'reply' => "Here's the email system for your assigned couriers. You can notify customers about status updates.",
                    'link' => 'send-email.php',
                    'action' => 'navigate'
                ];
                
            case 'branch_report':
                return [
                    'reply' => "Here's your branch report. You can download data for your assigned couriers.",
                    'link' => 'my-couriers.php',
                    'action' => 'export'
                ];
                
            case 'dashboard':
                return [
                    'reply' => "Here's your agent dashboard with your performance statistics and assigned tasks.",
                    'link' => 'dashboard.php',
                    'action' => 'navigate'
                ];
                
            case 'profile':
                return [
                    'reply' => "👤 **Your Agent Profile:**\n\n**To view your profile:**\n1. Click on your name in the top-right corner\n2. Select 'Profile' from the dropdown menu\n3. Or go to Profile page directly\n\n**Profile Information:**\n• Personal details and contact info\n• Branch assignment\n• City and area coverage\n• Account settings\n• Performance statistics\n\n**Profile Features:**\n• View personal information\n• Update contact details\n• Change profile picture\n• View performance metrics\n• Account security settings\n\n**Access your profile now!**",
                    'link' => 'profile.php',
                    'action' => 'navigate'
                ];
                
            case 'update_profile':
                return [
                    'reply' => "✏️ **Update Your Profile:**\n\n**Steps to Update:**\n1. Go to Profile page\n2. Click 'Edit Profile' button\n3. Update your information\n4. Save changes\n\n**What You Can Update:**\n• Full name and contact details\n• Phone number and email\n• Address information\n• Profile picture\n• Personal preferences\n\n**Important:**\n• Contact admin for branch changes\n• Some details require admin approval\n• Keep information up to date\n\n**Update your profile now!**",
                    'link' => 'profile.php',
                    'action' => 'navigate'
                ];
                
            case 'account_settings':
                return [
                    'reply' => "⚙️ **Account Settings:**\n\n**Available Settings:**\n• Profile information\n• Password and security\n• Notification preferences\n• Privacy settings\n• Account preferences\n\n**Security Settings:**\n• Change password\n• Two-factor authentication\n• Login history\n• Security alerts\n\n**Notification Settings:**\n• Email notifications\n• SMS alerts\n• System updates\n• Delivery notifications\n\n**Access your account settings!**",
                    'link' => 'settings.php',
                    'action' => 'navigate'
                ];
                
            case 'help':
                return [
                    'reply' => "🆘 **Agent Help & Support:**\n\n**I can help you with:**\n• **Delivery Management:** View and update courier status\n• **Customer Communication:** Send emails and notifications\n• **Reports:** Download branch reports and analytics\n• **Profile:** Manage your account and settings\n• **Navigation:** Find any page or feature\n\n**Common Tasks:**\n• Check assigned deliveries\n• Update delivery status\n• Contact customers\n• Download reports\n• Manage profile\n\n**Need More Help?**\n• Contact admin support\n• Check training materials\n• Ask specific questions\n\n**What would you like help with?**",
                    'link' => 'help.php',
                    'action' => 'navigate'
                ];
                
            case 'training':
                return [
                    'reply' => "📚 **Agent Training:**\n\n**Training Materials:**\n• System user guide\n• Delivery procedures\n• Customer service training\n• Safety protocols\n• Performance guidelines\n\n**Training Topics:**\n• How to use the system\n• Delivery best practices\n• Customer communication\n• Status updates\n• Report generation\n\n**Training Resources:**\n• Video tutorials\n• Step-by-step guides\n• FAQ section\n• Support documentation\n\n**Access training materials!**",
                    'link' => 'training.php',
                    'action' => 'navigate'
                ];
                
            case 'faq':
                return [
                    'reply' => "❓ **Frequently Asked Questions:**\n\n**Common Agent Questions:**\n• How to update delivery status?\n• How to contact customers?\n• How to download reports?\n• How to manage profile?\n• How to view assigned deliveries?\n\n**System Questions:**\n• How to navigate the system?\n• How to use mobile app?\n• How to reset password?\n• How to get help?\n\n**Delivery Questions:**\n• What are delivery procedures?\n• How to handle difficult deliveries?\n• What to do with undelivered packages?\n• How to report issues?\n\n**View complete FAQ!**",
                    'link' => 'faq.php',
                    'action' => 'navigate'
                ];
                
            default:
                return $this->handleGeneralIntent($intentType, $params, $query);
        }
    }
    
    /**
     * Handle customer-specific intents
     * @param string $intentType Intent type
     * @param array $params Parameters
     * @param string $query Query
     * @return array Customer response
     */
    private function handleCustomerIntent($intentType, $params, $query) {
        switch ($intentType) {
            case 'track_shipment':
                if (isset($params['tracking_number'])) {
                    return [
                        'reply' => "Let me track your shipment with tracking number {$params['tracking_number']}.",
                        'link' => 'track-courier.php?tracking=' . $params['tracking_number'],
                        'action' => 'navigate'
                    ];
                }
                return [
                    'reply' => "You can track your shipments here. Enter your tracking number to see the current status.",
                    'link' => 'track-courier.php',
                    'action' => 'navigate'
                ];
                
            case 'book_courier':
                return [
                    'reply' => "You can book a new courier here. Fill in the sender and receiver details to create a booking.",
                    'link' => 'book-courier.php',
                    'action' => 'navigate'
                ];
                
            case 'my_bookings':
                return [
                    'reply' => "Here are all your bookings and their current status.",
                    'link' => 'my-bookings.php',
                    'action' => 'navigate'
                ];
                
            case 'invoice':
                return [
                    'reply' => "You can view and download invoices for your completed deliveries.",
                    'link' => 'invoice.php',
                    'action' => 'navigate'
                ];
                
            case 'dashboard':
                return [
                    'reply' => "Here's your customer dashboard with your booking statistics and recent activity.",
                    'link' => 'dashboard.php',
                    'action' => 'navigate'
                ];
                
            case 'profile':
                return [
                    'reply' => "👤 **Your Customer Profile:**\n\n**To view your profile:**\n1. Click on your name in the top-right corner\n2. Select 'Profile' from the dropdown menu\n3. Or go to Profile page directly\n\n**Profile Information:**\n• Personal details and contact info\n• Delivery addresses\n• Booking history\n• Account settings\n• Payment preferences\n\n**Profile Features:**\n• View personal information\n• Update contact details\n• Manage delivery addresses\n• View booking history\n• Account security settings\n\n**Access your profile now!**",
                    'link' => 'profile.php',
                    'action' => 'navigate'
                ];
                
            case 'update_profile':
                return [
                    'reply' => "✏️ **Update Your Profile:**\n\n**Steps to Update:**\n1. Go to Profile page\n2. Click 'Edit Profile' button\n3. Update your information\n4. Save changes\n\n**What You Can Update:**\n• Full name and contact details\n• Phone number and email\n• Delivery addresses\n• Profile picture\n• Personal preferences\n\n**Important:**\n• Keep information up to date\n• Verify contact details\n• Update addresses for deliveries\n\n**Update your profile now!**",
                    'link' => 'profile.php',
                    'action' => 'navigate'
                ];
                
            case 'account_settings':
                return [
                    'reply' => "⚙️ **Account Settings:**\n\n**Available Settings:**\n• Profile information\n• Password and security\n• Notification preferences\n• Privacy settings\n• Payment preferences\n\n**Security Settings:**\n• Change password\n• Two-factor authentication\n• Login history\n• Security alerts\n\n**Notification Settings:**\n• Email notifications\n• SMS alerts\n• Delivery updates\n• Booking confirmations\n\n**Access your account settings!**",
                    'link' => 'settings.php',
                    'action' => 'navigate'
                ];
                
            case 'help':
                return [
                    'reply' => "🆘 **Customer Help & Support:**\n\n**I can help you with:**\n• **Package Tracking:** Track your shipments in real-time\n• **Booking Management:** Book new couriers and manage orders\n• **Account Management:** Update profile and settings\n• **Payment & Invoices:** Download invoices and manage payments\n• **Navigation:** Find any page or feature\n\n**Common Tasks:**\n• Track your packages\n• Book new couriers\n• View booking history\n• Download invoices\n• Manage profile\n\n**Need More Help?**\n• Contact customer support\n• Check FAQ section\n• Ask specific questions\n\n**What would you like help with?**",
                    'link' => 'help.php',
                    'action' => 'navigate'
                ];
                
            case 'contact_support':
                return [
                    'reply' => "📞 **Contact Customer Support:**\n\n**Support Channels:**\n• **Phone:** +92-300-1234567\n• **Email:** support@swiftcourier.pk\n• **Live Chat:** Available on website\n• **WhatsApp:** +92-300-1234567\n\n**Support Hours:**\n• Monday to Friday: 9 AM - 6 PM\n• Saturday: 9 AM - 2 PM\n• Sunday: Closed\n\n**What We Can Help With:**\n• Package tracking issues\n• Booking problems\n• Account questions\n• Payment issues\n• Delivery concerns\n\n**Contact support now!**",
                    'link' => 'contact.php',
                    'action' => 'navigate'
                ];
                
            case 'faq':
                return [
                    'reply' => "❓ **Frequently Asked Questions:**\n\n**Common Customer Questions:**\n• How to track my package?\n• How to book a courier?\n• How to download invoice?\n• How to update profile?\n• How to change password?\n\n**Booking Questions:**\n• What information do I need to book?\n• How much does delivery cost?\n• What are delivery times?\n• Can I cancel a booking?\n• How to reschedule delivery?\n\n**Tracking Questions:**\n• Where is my package?\n• Why is delivery delayed?\n• How to get delivery updates?\n• What if package is damaged?\n\n**View complete FAQ!**",
                    'link' => '../F_-CMS/contact.php#faq',
                    'action' => 'navigate'
                ];
                
            case 'tutorial':
                return [
                    'reply' => "📚 **Customer Tutorial:**\n\n**Getting Started:**\n• How to create account\n• How to book first courier\n• How to track packages\n• How to manage profile\n\n**Booking Process:**\n• Fill booking form\n• Select service type\n• Add pickup/delivery addresses\n• Make payment\n• Get tracking number\n\n**Tracking Process:**\n• Enter tracking number\n• View real-time updates\n• Get delivery notifications\n• Confirm delivery\n\n**Account Management:**\n• Update personal info\n• Manage addresses\n• View booking history\n• Download invoices\n\n**Start learning now!**",
                    'link' => 'customer/tutorial.php',
                    'action' => 'navigate'
                ];
                
            default:
                return $this->handleGeneralIntent($intentType, $params, $query);
        }
    }
    
    /**
     * Handle guest user intents
     * @param string $intentType Intent type
     * @param array $params Parameters
     * @param string $query Query
     * @return array Guest response
     */
    private function handleGuestIntent($intentType, $params, $query) {
        switch ($intentType) {
            case 'track_shipment':
                return [
                    'reply' => "You can track your shipments here. Enter your tracking number to see the current status.",
                    'link' => 'track.php',
                    'action' => 'navigate'
                ];
                
            case 'about_services':
                return [
                    'reply' => "Here's information about our courier services. We offer fast, reliable delivery across Pakistan.",
                    'link' => 'services.php',
                    'action' => 'navigate'
                ];
                
            case 'pricing':
                return [
                    'reply' => "Our pricing is competitive and based on weight and distance. You can calculate rates on our pricing page.",
                    'link' => 'services.php#pricing',
                    'action' => 'navigate'
                ];
                
            case 'contact':
                return [
                    'reply' => "You can contact us through our contact page. We're here to help with any questions!",
                    'link' => 'contact.php',
                    'action' => 'navigate'
                ];
                
            case 'login':
                return [
                    'reply' => "You can login here to access your account and manage your shipments.",
                    'link' => 'login.php',
                    'action' => 'navigate'
                ];
                
            case 'register':
                return [
                    'reply' => "Create a new account to start using our courier services. Registration is quick and easy!",
                    'link' => 'register.php',
                    'action' => 'navigate'
                ];
                
            case 'about_website':
                return [
                    'reply' => "🌐 **About This Website:**\n\n**Swift Courier Pakistan** is a comprehensive Courier Management System that provides:\n\n📦 **Package Management:**\n• Real-time tracking system\n• Complete courier lifecycle management\n• Multi-status updates\n• Delivery confirmation\n\n👥 **Multi-Role Platform:**\n• Admin dashboard for system management\n• Agent portal for delivery operations\n• Customer portal for booking and tracking\n• Public tracking for guests\n\n🏢 **Business Features:**\n• Agent and customer management\n• Comprehensive reporting system\n• Email notification system\n• Revenue and analytics tracking\n\n🔒 **Security & Technology:**\n• Secure user authentication\n• Role-based access control\n• Modern responsive design\n• Real-time data updates\n\n**This is your complete courier business solution!**",
                    'link' => 'index.php',
                    'action' => 'navigate'
                ];
                
            case 'features':
                return [
                    'reply' => "🌟 **Website Features:**\n\n**For Everyone:**\n• Package tracking without login\n• Real-time status updates\n• Contact and support\n\n**For Customers:**\n• Book new couriers\n• View booking history\n• Download invoices\n• Profile management\n\n**For Agents:**\n• Manage assigned deliveries\n• Update courier status\n• Send notifications\n• Branch reports\n\n**For Admins:**\n• Complete system management\n• Agent and customer management\n• Advanced analytics\n• Email notifications\n• Business reports",
                    'link' => 'services.php',
                    'action' => 'navigate'
                ];
                
            case 'company_info':
                return [
                    'reply' => "🏢 **About Swift Courier Pakistan:**\n\nWe are a leading courier and logistics company in Pakistan, providing:\n\n✅ **Fast & Reliable Delivery** across all major cities\n✅ **Secure Package Handling** with insurance options\n✅ **Real-time Tracking** for all shipments\n✅ **Professional Service** with experienced team\n✅ **Modern Technology** for efficient operations\n\n**Head Office:** 123 Main Boulevard, Gulberg III, Lahore\n**Phone:** +92-300-1234567\n**Email:** info@swiftcourier.pk",
                    'link' => 'about.php',
                    'action' => 'navigate'
                ];
                
            case 'how_to_use':
                return [
                    'reply' => "📖 **How to Use This Website:**\n\n**Step 1:** Create an account (Register)\n**Step 2:** Login to your dashboard\n**Step 3:** Book a courier or track existing shipments\n\n**For Tracking (No Login Required):**\n• Go to Track Package page\n• Enter your tracking number\n• View real-time status\n\n**For Booking:**\n• Login as customer\n• Fill booking form\n• Get tracking number\n• Monitor delivery\n\n**Need Help?** Contact our support team anytime!",
                    'link' => 'register.php',
                    'action' => 'navigate'
                ];
                
            case 'benefits':
                return [
                    'reply' => "🎯 **Why Choose Swift Courier Pakistan?**\n\n**🚀 Speed & Efficiency:**\n• Same-day delivery in major cities\n• Express delivery options\n• Optimized routes\n\n**🔒 Security & Safety:**\n• Package insurance available\n• Secure handling procedures\n• Real-time monitoring\n\n**💻 Technology:**\n• Online tracking system\n• Mobile-friendly platform\n• Email notifications\n\n**👥 Customer Service:**\n• 24/7 support\n• Professional team\n• Quick response time\n\n**💰 Competitive Pricing:**\n• Transparent rates\n• No hidden charges\n• Value for money",
                    'link' => 'services.php',
                    'action' => 'navigate'
                ];
                
            case 'book_courier':
                return [
                    'reply' => "📦 **How to Book a Courier:**\n\n**Step 1:** Create an account (Register)\n**Step 2:** Login to your dashboard\n**Step 3:** Click 'Book New Courier'\n**Step 4:** Fill in package details\n**Step 5:** Get your tracking number\n\n**What you need:**\n• Sender and receiver details\n• Package weight and dimensions\n• Pickup and delivery addresses\n• Service type selection\n\n**Need help?** Contact our support team!",
                    'link' => 'register.php',
                    'action' => 'navigate'
                ];
                
            case 'delivery_info':
                return [
                    'reply' => "🚚 **Delivery Information:**\n\n**Standard Delivery:**\n• 2-3 business days within city\n• 3-5 business days inter-city\n• 5-7 business days remote areas\n\n**Express Delivery:**\n• Same-day delivery (major cities)\n• Next-day delivery (inter-city)\n• Priority handling\n\n**Delivery Time:**\n• Business days: Monday to Friday\n• Time: 9 AM to 6 PM\n• Weekend delivery available (extra charge)\n\n**Free delivery** for packages over 5kg!",
                    'link' => 'services.php',
                    'action' => 'navigate'
                ];
                
            case 'coverage':
                return [
                    'reply' => "🗺️ **Service Coverage Areas:**\n\n**Major Cities:**\n• Karachi, Lahore, Islamabad\n• Rawalpindi, Faisalabad\n• Multan, Peshawar\n• Quetta, Sialkot\n\n**Other Cities:**\n• Hyderabad, Sukkur\n• Gujranwala, Sargodha\n• Bahawalpur, Rahim Yar Khan\n• And many more!\n\n**Rural Areas:**\n• Most rural areas covered\n• Extended delivery time\n• Contact for specific areas\n\n**International:**\n• Limited international service\n• Contact for details",
                    'link' => 'services.php',
                    'action' => 'navigate'
                ];
                
            case 'security':
                return [
                    'reply' => "🔒 **Security & Safety Features:**\n\n**Package Protection:**\n• Insurance coverage available\n• Secure handling procedures\n• Real-time monitoring\n• GPS tracking\n\n**Safety Measures:**\n• Trained delivery personnel\n• Secure storage facilities\n• CCTV monitoring\n• Background checks\n\n**Insurance Options:**\n• Basic coverage included\n• Extended insurance available\n• Full value protection\n• Claims process support\n\n**Your packages are safe with us!**",
                    'link' => 'services.php',
                    'action' => 'navigate'
                ];
                
            case 'payment':
                return [
                    'reply' => "💳 **Payment Methods:**\n\n**Online Payment:**\n• Credit/Debit cards\n• Bank transfers\n• Digital wallets\n• Mobile banking\n\n**Cash on Delivery:**\n• Available for most areas\n• Pay when package arrives\n• Secure cash handling\n• Receipt provided\n\n**Payment Process:**\n• Pay after booking\n• Secure payment gateway\n• Instant confirmation\n• Receipt via email\n\n**No hidden charges!** Transparent pricing.",
                    'link' => 'services.php',
                    'action' => 'navigate'
                ];
                
            case 'tracking':
                return [
                    'reply' => "📍 **Tracking System:**\n\n**How Tracking Works:**\n• Get tracking number after booking\n• Real-time location updates\n• Status notifications\n• Delivery confirmation\n\n**Tracking Features:**\n• GPS location tracking\n• Delivery time estimates\n• Photo proof of delivery\n• Signature confirmation\n\n**Track Your Package:**\n• No login required\n• Enter tracking number\n• View complete history\n• Get notifications\n\n**Track your package now!**",
                    'link' => 'track.php',
                    'action' => 'navigate'
                ];
                
            case 'account':
                return [
                    'reply' => "👤 **Account Management:**\n\n**Create Account:**\n• Quick registration\n• Email verification\n• Profile setup\n• Secure login\n\n**Account Features:**\n• Booking history\n• Track all shipments\n• Download invoices\n• Update profile\n• Manage addresses\n\n**Account Benefits:**\n• Faster booking process\n• Save delivery addresses\n• View past shipments\n• Get notifications\n\n**Create your account today!**",
                    'link' => 'register.php',
                    'action' => 'navigate'
                ];
                
            case 'help_support':
                return [
                    'reply' => "🆘 **Help & Support:**\n\n**24/7 Support Available:**\n• Phone: +92-300-1234567\n• Email: support@swiftcourier.pk\n• Live chat (business hours)\n• WhatsApp support\n\n**Common Issues:**\n• Tracking problems\n• Delivery delays\n• Payment issues\n• Account help\n\n**Support Features:**\n• Quick response time\n• Professional team\n• Problem resolution\n• Follow-up support\n\n**We're here to help you!**",
                    'link' => 'contact.php',
                    'action' => 'navigate'
                ];
                
            case 'home':
                return [
                    'reply' => "Welcome to Swift Courier Pakistan! We provide fast, reliable, and secure delivery services across Pakistan. You can track packages, book couriers, and manage your shipments with us.",
                    'link' => 'index.php',
                    'action' => 'navigate'
                ];
                
            default:
                return $this->handleGeneralIntent($intentType, $params, $query);
        }
    }
    
    /**
     * Handle general intents
     * @param string $intentType Intent type
     * @param array $params Parameters
     * @param string $query Query
     * @return array General response
     */
    private function handleGeneralIntent($intentType, $params, $query) {
        return [
            'reply' => "I'm not sure how to help with that. Try asking me about navigation, help, or specific features available to your role.",
            'link' => null,
            'action' => 'clarify'
        ];
    }
    
    /**
     * Get role-specific help text
     * @return string Help text
     */
    private function getRoleSpecificHelp() {
        switch ($this->userRole) {
            case 'admin':
                return "As an admin, I can help you with:\n• Managing couriers and shipments\n• Creating and managing agents\n• Customer management\n• Generating reports and analytics\n• Email notifications\n• System settings\n\nJust ask me what you'd like to do!";
                
            case 'agent':
                return "As an agent, I can help you with:\n• Viewing your assigned couriers\n• Updating courier status\n• Sending email notifications\n• Downloading branch reports\n• Tracking deliveries\n\nWhat would you like to do?";
                
            case 'customer':
                return "As a customer, I can help you with:\n• Tracking your shipments\n• Booking new couriers\n• Viewing your booking history\n• Downloading invoices\n• Managing your profile\n\nHow can I assist you?";
                
            case 'guest':
                return "Welcome to Swift Courier Pakistan! 🤖\n\nI can help you with:\n\n📦 **Package Services:**\n• Track packages\n• Book couriers\n• Learn about our services\n• Pricing information\n• Delivery information\n• Coverage areas\n\n🏢 **Company Info:**\n• About our company\n• Website features\n• Benefits of using us\n• Security & safety\n• Payment methods\n\n💻 **How to Use:**\n• Getting started guide\n• Account creation\n• Booking process\n• Tracking system\n• Help & support\n\n🔗 **Quick Actions:**\n• Login to your account\n• Register new account\n• Contact us\n• View services\n\nWhat would you like to know?";
                
            default:
                return "I'm here to help! You can ask me about navigation, features, or any questions about the system.";
        }
    }
    
    /**
     * Log conversation to database
     * @param string $message Message content
     * @param bool $isResponse Is this a response from the system
     */
    private function logConversation($message, $isResponse = false) {
        if (!$this->userId) return;
        
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO nlp_conversations (user_id, user_role, message, is_response, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $this->userId,
                $this->userRole,
                $message,
                $isResponse ? 1 : 0
            ]);
        } catch (PDOException $e) {
            // Log error but don't break the flow
            error_log("NLP Conversation logging error: " . $e->getMessage());
        }
    }
}

/**
 * Create conversation logging table if it doesn't exist
 */
function createNLPConversationTable() {
    global $pdo;
    
    try {
        $sql = "
        CREATE TABLE IF NOT EXISTS nlp_conversations (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            user_role VARCHAR(20),
            message TEXT,
            is_response TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_user_role (user_role),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $pdo->exec($sql);
    } catch (PDOException $e) {
        error_log("Error creating nlp_conversations table: " . $e->getMessage());
    }
}

// Create table if it doesn't exist
createNLPConversationTable();
?>
