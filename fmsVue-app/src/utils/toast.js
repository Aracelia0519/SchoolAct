import Toastify from 'toastify-js'
import 'toastify-js/src/toastify.css'

// SVG Icons for toasts
const toastIcons = {
  success: `<svg class="toast-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
  </svg>`,
  error: `<svg class="toast-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
  </svg>`,
  warning: `<svg class="toast-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.35 16.5c-.77.833.192 2.5 1.732 2.5z"/>
  </svg>`,
  info: `<svg class="toast-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
  </svg>`
}

// Toast configurations with attractive designs
const toastConfig = {
  success: {
    background: 'linear-gradient(135deg, #00b09b 0%, #96c93d 100%)',
    icon: toastIcons.success,
    border: '2px solid #10b981',
    glow: '0 0 20px rgba(16, 185, 129, 0.3)'
  },
  error: {
    background: 'linear-gradient(135deg, #ff5f6d 0%, #ffc371 100%)',
    icon: toastIcons.error,
    border: '2px solid #ef4444',
    glow: '0 0 20px rgba(239, 68, 68, 0.3)'
  },
  warning: {
    background: 'linear-gradient(135deg, #f46b45 0%, #eea849 100%)',
    icon: toastIcons.warning,
    border: '2px solid #f59e0b',
    glow: '0 0 20px rgba(245, 158, 11, 0.3)'
  },
  info: {
    background: 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
    icon: toastIcons.info,
    border: '2px solid #3b82f6',
    glow: '0 0 20px rgba(59, 130, 246, 0.3)'
  }
}

// Main toast function
export const toast = {
  success: (message) => showCustomToast(message, 'success'),
  error: (message) => showCustomToast(message, 'error'),
  warning: (message) => showCustomToast(message, 'warning'),
  info: (message) => showCustomToast(message, 'info')
}

function showCustomToast(message, type = 'info') {
  const config = toastConfig[type]
  
  Toastify({
    text: `${config.icon}<span class="toast-message">${message}</span>`,
    duration: 4000,
    gravity: "top",
    position: "right",
    escapeMarkup: false,
    style: {
      background: config.background,
      borderRadius: '20px', // More rounded corners
      boxShadow: `${config.glow}, 0 10px 25px -5px rgba(0, 0, 0, 0.3)`,
      fontWeight: '600',
      fontSize: '16px',
      padding: '18px 22px',
      minHeight: '70px',
      display: 'flex',
      alignItems: 'center',
      maxWidth: '450px',
      margin: '12px',
      lineHeight: '1.4',
      border: config.border,
      backdropFilter: 'blur(10px)',
      position: 'relative',
      overflow: 'hidden'
    },
    onClick: function() {
      this.hideToast()
    }
  }).showToast()
}

// Add global styles for enhanced toast appearance
const style = document.createElement('style')
style.textContent = `
  .toastify {
    backdrop-filter: blur(10px);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  }
  
  .toastify:hover {
    transform: translateY(-2px) scale(1.02);
    box-shadow: 0 15px 30px -10px rgba(0, 0, 0, 0.4) !important;
  }
  
  .toast-icon {
    width: 22px;
    height: 22px;
    margin-right: 14px;
    display: inline-block;
    vertical-align: middle;
    flex-shrink: 0;
  }
  
  .toast-message {
    display: inline-block;
    vertical-align: middle;
    flex: 1;
  }
  
  /* Add a subtle shine effect */
  .toastify::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
  }
  
  .toastify:hover::before {
    left: 100%;
  }
  
  /* Pulse animation for important toasts */
  .toast-pulse {
    animation: toastPulse 2s infinite;
  }
  
  @keyframes toastPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.02); }
  }
`
document.head.appendChild(style)