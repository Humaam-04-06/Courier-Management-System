/**
 * Customer Invoice JavaScript
 * Handles print, share, download PDF, and copy tracking functions
 * Color Theme: Blue #007BFF
 */

(function() {
    'use strict';

    // Wait for DOM to be fully loaded
    document.addEventListener('DOMContentLoaded', function() {
        
        // Initialize all event listeners
        initPrintButton();
        initShareButton();
        initDownloadPdfButton();
        initKeyboardShortcuts();
        
        console.log('Invoice page initialized successfully!');
    });

    /**
     * Initialize Print Button
     */
    function initPrintButton() {
        const printBtn = document.getElementById('printBtn');
        if (printBtn) {
            printBtn.addEventListener('click', function() {
                window.print();
            });
        }
    }

    /**
     * Initialize Share Button
     * Uses Web Share API if available, fallback to copy link
     */
    function initShareButton() {
        const shareBtn = document.getElementById('shareBtn');
        if (shareBtn) {
            shareBtn.addEventListener('click', function() {
                const invoiceUrl = window.location.href;
                const invoiceNumber = invoiceData.invoice_number || 'Invoice';
                const trackingNumber = invoiceData.tracking_number || '';
                
                const shareData = {
                    title: `${invoiceNumber} - Courier Management System`,
                    text: `Invoice for tracking number: ${trackingNumber}`,
                    url: invoiceUrl
                };

                // Check if Web Share API is supported
                if (navigator.share) {
                    navigator.share(shareData)
                        .then(() => {
                            showToast('Invoice shared successfully!', 'success');
                        })
                        .catch((error) => {
                            if (error.name !== 'AbortError') {
                                console.log('Share failed:', error);
                                copyLinkToClipboard(invoiceUrl);
                            }
                        });
                } else {
                    // Fallback: Copy link to clipboard
                    copyLinkToClipboard(invoiceUrl);
                }
            });
        }
    }

    /**
     * Initialize Download PDF Button
     * Uses browser's print-to-PDF functionality
     */
    function initDownloadPdfButton() {
        const downloadBtn = document.getElementById('downloadPdfBtn');
        if (downloadBtn) {
            downloadBtn.addEventListener('click', function() {
                // Add a class to body for PDF generation
                document.body.classList.add('generating-pdf');
                
                // Show loading state
                const originalHtml = downloadBtn.innerHTML;
                downloadBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating PDF...';
                downloadBtn.disabled = true;

                // Use browser's print dialog (user can choose "Save as PDF")
                setTimeout(function() {
                    window.print();
                    
                    // Restore button state
                    downloadBtn.innerHTML = originalHtml;
                    downloadBtn.disabled = false;
                    document.body.classList.remove('generating-pdf');
                    
                    showToast('📄 In the print dialog, select "Save as PDF" as the destination, then click Save!', 'info');
                }, 500);
            });
        }
    }

    /**
     * Initialize Keyboard Shortcuts
     */
    function initKeyboardShortcuts() {
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + P: Print
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            
            // Ctrl/Cmd + S: Download (trigger print dialog)
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                document.getElementById('downloadPdfBtn')?.click();
            }
            
            // ESC: Go back
            if (e.key === 'Escape') {
                window.location.href = 'my-bookings.php';
            }
        });
    }

    /**
     * Copy Tracking Number to Clipboard
     * Global function called from HTML
     */
    window.copyTracking = function(trackingNumber) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(trackingNumber)
                .then(function() {
                    showToast('Tracking number copied: ' + trackingNumber, 'success');
                })
                .catch(function(err) {
                    console.error('Failed to copy:', err);
                    fallbackCopyText(trackingNumber);
                });
        } else {
            fallbackCopyText(trackingNumber);
        }
    };

    /**
     * Copy Link to Clipboard (for share fallback)
     */
    function copyLinkToClipboard(url) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url)
                .then(function() {
                    showToast('Invoice link copied to clipboard!', 'success');
                })
                .catch(function(err) {
                    console.error('Failed to copy link:', err);
                    showToast('Failed to copy link. Please copy manually.', 'error');
                });
        } else {
            fallbackCopyText(url);
        }
    }

    /**
     * Fallback Copy Text Method
     * For browsers that don't support Clipboard API
     */
    function fallbackCopyText(text) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        textArea.style.top = '-999999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        
        try {
            const successful = document.execCommand('copy');
            if (successful) {
                showToast('Copied to clipboard!', 'success');
            } else {
                showToast('Failed to copy. Please copy manually.', 'error');
            }
        } catch (err) {
            console.error('Fallback copy failed:', err);
            showToast('Failed to copy. Please copy manually.', 'error');
        }
        
        document.body.removeChild(textArea);
    }

    /**
     * Show Toast Notification
     * Simple toast notification system
     */
    function showToast(message, type = 'info') {
        // Remove any existing toast
        const existingToast = document.querySelector('.custom-toast');
        if (existingToast) {
            existingToast.remove();
        }

        // Create toast element
        const toast = document.createElement('div');
        toast.className = `custom-toast toast-${type}`;
        
        // Icon based on type
        let icon = 'fa-info-circle';
        if (type === 'success') icon = 'fa-check-circle';
        if (type === 'error') icon = 'fa-exclamation-circle';
        if (type === 'warning') icon = 'fa-exclamation-triangle';
        
        toast.innerHTML = `
            <i class="fas ${icon} me-2"></i>
            <span>${message}</span>
        `;
        
        // Add to body
        document.body.appendChild(toast);
        
        // Trigger animation
        setTimeout(() => toast.classList.add('show'), 100);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    /**
     * Print Event Listeners
     * Show message after printing
     */
    window.addEventListener('afterprint', function() {
        console.log('Print dialog closed');
    });

    window.addEventListener('beforeprint', function() {
        console.log('Print dialog opened');
    });

})();

/**
 * Toast CSS (injected dynamically)
 */
const toastStyles = `
<style>
.custom-toast {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: #FFFFFF;
    padding: 16px 24px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    display: flex;
    align-items: center;
    font-size: 0.95rem;
    font-weight: 500;
    z-index: 9999;
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.3s ease;
    border-left: 4px solid #007BFF;
}

.custom-toast.show {
    opacity: 1;
    transform: translateY(0);
}

.custom-toast.toast-success {
    border-left-color: #28a745;
    color: #155724;
}

.custom-toast.toast-success i {
    color: #28a745;
}

.custom-toast.toast-error {
    border-left-color: #dc3545;
    color: #721c24;
}

.custom-toast.toast-error i {
    color: #dc3545;
}

.custom-toast.toast-warning {
    border-left-color: #ffc107;
    color: #856404;
}

.custom-toast.toast-warning i {
    color: #ffc107;
}

.custom-toast.toast-info {
    border-left-color: #007BFF;
    color: #004085;
}

.custom-toast.toast-info i {
    color: #007BFF;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .custom-toast {
        bottom: 20px;
        right: 20px;
        left: 20px;
        font-size: 0.85rem;
        padding: 12px 16px;
    }
}

/* Print: Hide toast */
@media print {
    .custom-toast {
        display: none !important;
    }
}
</style>
`;

// Inject toast styles
document.head.insertAdjacentHTML('beforeend', toastStyles);
