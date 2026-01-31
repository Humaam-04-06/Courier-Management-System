/**
 * NLP Chat Interface JavaScript
 * Modern chat UI with typing animation and AJAX communication
 */

class NLPChat {
    constructor() {
        this.isOpen = false;
        this.isTyping = false;
        this.messageHistory = [];
        this.maxHistory = 50;
        
        this.init();
    }
    
    /**
     * Initialize the chat interface
     */
    init() {
        this.createChatHTML();
        this.bindEvents();
        this.loadChatHistory();
        this.showWelcomeMessage();
    }
    
    /**
     * Create the chat HTML structure
     */
    createChatHTML() {
        const chatHTML = `
            <div class="nlp-chat-container collapsed" id="nlpChatContainer">
                <div class="chat-toggle" id="chatToggle">
                    🤖
                </div>
                
                <div class="chat-header" id="chatHeader">
                    <div class="chat-title">
                        <span class="ai-icon">🤖</span>
                        <span>AI Assistant</span>
                    </div>
                    <div class="chat-controls">
                        <button class="chat-control-btn" id="chatMinimize" title="Minimize">−</button>
                        <button class="chat-control-btn" id="chatClose" title="Close">×</button>
                    </div>
                </div>
                
                <div class="chat-messages" id="chatMessages">
                    <!-- Messages will be inserted here -->
                </div>
                
                <div class="chat-input" id="chatInput">
                    <form class="chat-input-form" id="chatForm">
                        <textarea 
                            class="chat-input-field" 
                            id="chatInputField" 
                            placeholder="Ask me anything about the system..."
                            rows="1"
                        ></textarea>
                        <button type="submit" class="chat-send-btn" id="chatSendBtn">
                            ➤
                        </button>
                    </form>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', chatHTML);
        this.container = document.getElementById('nlpChatContainer');
        this.messagesContainer = document.getElementById('chatMessages');
        this.inputField = document.getElementById('chatInputField');
        this.sendBtn = document.getElementById('chatSendBtn');
        this.form = document.getElementById('chatForm');
    }
    
    /**
     * Bind event listeners
     */
    bindEvents() {
        // Toggle chat
        document.getElementById('chatToggle').addEventListener('click', () => this.toggleChat());
        document.getElementById('chatHeader').addEventListener('click', () => this.toggleChat());
        
        // Minimize chat
        document.getElementById('chatMinimize').addEventListener('click', (e) => {
            e.stopPropagation();
            this.minimizeChat();
        });
        
        // Close chat
        document.getElementById('chatClose').addEventListener('click', (e) => {
            e.stopPropagation();
            this.closeChat();
        });
        
        // Form submission
        this.form.addEventListener('submit', (e) => this.handleSubmit(e));
        
        // Auto-resize textarea
        this.inputField.addEventListener('input', () => this.autoResizeTextarea());
        
        // Keyboard shortcuts
        this.inputField.addEventListener('keydown', (e) => this.handleKeydown(e));
        
        // Click outside to minimize
        document.addEventListener('click', (e) => {
            if (this.isOpen && !this.container.contains(e.target)) {
                this.minimizeChat();
            }
        });
    }
    
    /**
     * Toggle chat open/closed
     */
    toggleChat() {
        if (this.isOpen) {
            this.minimizeChat();
        } else {
            this.openChat();
        }
    }
    
    /**
     * Open the chat
     */
    openChat() {
        this.container.classList.remove('collapsed');
        this.isOpen = true;
        this.inputField.focus();
        this.scrollToBottom();
    }
    
    /**
     * Minimize the chat
     */
    minimizeChat() {
        this.container.classList.add('collapsed');
        this.isOpen = false;
    }
    
    /**
     * Close the chat completely
     */
    closeChat() {
        this.container.style.display = 'none';
        this.isOpen = false;
    }
    
    /**
     * Handle form submission
     */
    handleSubmit(e) {
        e.preventDefault();
        
        const message = this.inputField.value.trim();
        if (!message || this.isTyping) return;
        
        this.sendMessage(message);
        this.inputField.value = '';
        this.autoResizeTextarea();
    }
    
    /**
     * Handle keyboard events
     */
    handleKeydown(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            this.form.dispatchEvent(new Event('submit'));
        }
    }
    
    /**
     * Auto-resize textarea based on content
     */
    autoResizeTextarea() {
        this.inputField.style.height = 'auto';
        this.inputField.style.height = Math.min(this.inputField.scrollHeight, 100) + 'px';
    }
    
    /**
     * Send message to NLP handler
     */
    async sendMessage(message) {
        // Add user message to chat
        this.addMessage(message, 'user');
        
        // Show typing indicator
        this.showTypingIndicator();
        
        try {
            // Determine the correct path based on current location
            let ajaxUrl = 'ajax/nlp-handler.php';
            
            // If we're in a subdirectory (admin, agent, customer), adjust the path
            if (window.location.pathname.includes('/admin/') || 
                window.location.pathname.includes('/agent/') || 
                window.location.pathname.includes('/customer/')) {
                ajaxUrl = '../ajax/nlp-handler.php';
            }
            
            console.log('NLP Chat - Sending request to:', ajaxUrl);
            console.log('NLP Chat - User role:', window.userRole);
            console.log('NLP Chat - User ID:', window.userId);
            
            const response = await fetch(ajaxUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ query: message }),
                credentials: 'same-origin' // Include cookies for session
            });
            
            console.log('NLP Chat - Response status:', response.status);
            console.log('NLP Chat - Response headers:', response.headers);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            console.log('NLP Chat - Response data:', data);
            
            // Hide typing indicator
            this.hideTypingIndicator();
            
            if (data.success) {
                this.addMessage(data.reply, 'assistant', data.link);
            } else {
                // Show more detailed error information
                let errorMessage = 'Sorry, I encountered an error. Please try again.';
                if (data.debug_info) {
                    console.error('NLP Chat - Debug info:', data.debug_info);
                    errorMessage += ` (Error: ${data.debug_info.error})`;
                }
                this.addMessage(errorMessage, 'assistant');
            }
            
        } catch (error) {
            console.error('NLP Chat Error:', error);
            this.hideTypingIndicator();
            
            // Show more specific error message
            let errorMessage = 'Sorry, I\'m having trouble connecting. ';
            if (error.message.includes('HTTP error')) {
                errorMessage += 'Server error occurred.';
            } else if (error.message.includes('Failed to fetch')) {
                errorMessage += 'Network error. Please check your connection.';
            } else {
                errorMessage += 'Please try again.';
            }
            
            this.addMessage(errorMessage, 'assistant');
        }
    }
    
    /**
     * Add message to chat
     */
    addMessage(content, sender, link = null) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${sender}`;
        
        const bubbleDiv = document.createElement('div');
        bubbleDiv.className = 'message-bubble';
        bubbleDiv.textContent = content;
        
        messageDiv.appendChild(bubbleDiv);
        
        // Add link if provided
        if (link) {
            const linkDiv = document.createElement('a');
            linkDiv.className = 'message-link';
            linkDiv.href = link;
            linkDiv.textContent = 'Open ' + this.getPageName(link);
            linkDiv.target = '_blank';
            messageDiv.appendChild(linkDiv);
        }
        
        // Add timestamp
        const timeDiv = document.createElement('div');
        timeDiv.className = 'message-time';
        timeDiv.textContent = new Date().toLocaleTimeString();
        messageDiv.appendChild(timeDiv);
        
        this.messagesContainer.appendChild(messageDiv);
        this.scrollToBottom();
        
        // Store in history
        this.messageHistory.push({
            content,
            sender,
            link,
            timestamp: new Date().toISOString()
        });
        
        // Limit history size
        if (this.messageHistory.length > this.maxHistory) {
            this.messageHistory.shift();
        }
        
        // Save to localStorage
        this.saveChatHistory();
    }
    
    /**
     * Show typing indicator
     */
    showTypingIndicator() {
        if (this.isTyping) return;
        
        this.isTyping = true;
        this.sendBtn.disabled = true;
        
        const typingDiv = document.createElement('div');
        typingDiv.className = 'typing-indicator';
        typingDiv.id = 'typingIndicator';
        typingDiv.innerHTML = `
            <div class="typing-dot"></div>
            <div class="typing-dot"></div>
            <div class="typing-dot"></div>
        `;
        
        this.messagesContainer.appendChild(typingDiv);
        this.scrollToBottom();
    }
    
    /**
     * Hide typing indicator
     */
    hideTypingIndicator() {
        this.isTyping = false;
        this.sendBtn.disabled = false;
        
        const typingIndicator = document.getElementById('typingIndicator');
        if (typingIndicator) {
            typingIndicator.remove();
        }
    }
    
    /**
     * Scroll to bottom of messages
     */
    scrollToBottom() {
        this.messagesContainer.scrollTop = this.messagesContainer.scrollHeight;
    }
    
    /**
     * Get page name from URL
     */
    getPageName(url) {
        const parts = url.split('/');
        const filename = parts[parts.length - 1];
        return filename.replace('.php', '').replace('-', ' ').replace('_', ' ');
    }
    
    /**
     * Show welcome message
     */
    showWelcomeMessage() {
        const welcomeMessages = [
            "Hello! I'm your AI assistant. How can I help you today?",
            "Hi there! I can help you navigate the system and answer questions.",
            "Welcome! Ask me anything about the courier management system.",
            "Hello! I'm here to help you with system navigation and support."
        ];
        
        const randomMessage = welcomeMessages[Math.floor(Math.random() * welcomeMessages.length)];
        this.addMessage(randomMessage, 'assistant');
    }
    
    /**
     * Load chat history from localStorage
     */
    loadChatHistory() {
        try {
            const saved = localStorage.getItem('nlpChatHistory');
            if (saved) {
                this.messageHistory = JSON.parse(saved);
                
                // Only show last 10 messages to avoid clutter
                const recentMessages = this.messageHistory.slice(-10);
                recentMessages.forEach(msg => {
                    this.addMessage(msg.content, msg.sender, msg.link);
                });
            }
        } catch (error) {
            console.error('Error loading chat history:', error);
        }
    }
    
    /**
     * Save chat history to localStorage
     */
    saveChatHistory() {
        try {
            localStorage.setItem('nlpChatHistory', JSON.stringify(this.messageHistory));
        } catch (error) {
            console.error('Error saving chat history:', error);
        }
    }
    
    /**
     * Clear chat history
     */
    clearHistory() {
        this.messageHistory = [];
        this.messagesContainer.innerHTML = '';
        localStorage.removeItem('nlpChatHistory');
        this.showWelcomeMessage();
    }
    
    /**
     * Get conversation statistics
     */
    getStats() {
        const userMessages = this.messageHistory.filter(msg => msg.sender === 'user').length;
        const assistantMessages = this.messageHistory.filter(msg => msg.sender === 'assistant').length;
        
        return {
            totalMessages: this.messageHistory.length,
            userMessages,
            assistantMessages,
            conversationDuration: this.messageHistory.length > 0 ? 
                new Date() - new Date(this.messageHistory[0].timestamp) : 0
        };
    }
}

// Initialize chat when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    // Always initialize chat (for both logged-in and guest users)
    window.nlpChat = new NLPChat();
});

// Export for global access
window.NLPChat = NLPChat;
