<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import Toastify from 'toastify-js'
import 'toastify-js/src/toastify.css'

const router = useRouter()

const formData = ref({
  identifier: '',
  password: ''
})

const isLoading = ref(false)
const showParticles = ref(false)
const isSubmitting = ref(false) // New flag to prevent multiple submissions

// Toastify helper functions
const showToast = (message, type = 'info') => {
  const background = {
    success: 'linear-gradient(to right, #00b09b, #96c93d)',
    error: 'linear-gradient(to right, #ff5f6d, #ffc371)',
    warning: 'linear-gradient(to right, #f46b45, #eea849)',
    info: 'linear-gradient(to right, #4facfe, #00f2fe)'
  }[type]

  Toastify({
    text: message,
    duration: 3000,
    gravity: "top",
    position: "right",
    style: {
      background: background,
      borderRadius: '8px',
      boxShadow: '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)',
      fontWeight: '500',
      fontSize: '14px'
    },
    onClick: function(){} // Callback after click
  }).showToast()
}

const handleLogin = async (e) => {
  e.preventDefault()
  
  // Prevent multiple submissions
  if (isSubmitting.value || isLoading.value) {
    showToast('Please wait...', 'warning')
    return
  }
  
  if (!formData.value.identifier || !formData.value.password) {
    // Enhanced error feedback with Toastify
    const inputs = document.querySelectorAll('input')
    let hasEmptyFields = false
    
    inputs.forEach(input => {
      if (!input.value) {
        input.classList.add('shake-animation')
        setTimeout(() => input.classList.remove('shake-animation'), 600)
        hasEmptyFields = true
      }
    })
    
    if (hasEmptyFields) {
      showToast('Please fill in all required fields', 'warning')
    }
    return
  }

  // Set submitting flags to prevent multiple clicks
  isSubmitting.value = true
  isLoading.value = true
  showParticles.value = true

  try {
    const response = await fetch('http://localhost:8000/api/login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(formData.value)
    })

    const data = await response.json()

    if (!response.ok) {
      throw new Error(data.message || 'Login failed')
    }

    // Store user data and token
    localStorage.setItem('auth_token', data.token)
    localStorage.setItem('user', JSON.stringify(data.user))

    // Show success message
    showToast(`Welcome back, ${data.user.full_name || data.user.username}!`, 'success')

    // Keep loading state until redirect
    // Redirect based on role
    setTimeout(() => {
      if (data.user.role === 'treasury') {
        router.push('/treasury/dashboard')
      } else if (data.user.role === 'admin' || data.user.role === 'accountant') {
        router.push('/accounting/dashboard')
      } else {
        router.push('/') // fallback to login for unknown roles
      }
    }, 1500)
    
  } catch (error) {
    console.error('Login error:', error)
    showToast(error.message || 'Login failed. Please check your credentials and try again.', 'error')
    // Reset states on error
    isLoading.value = false
    isSubmitting.value = false
    setTimeout(() => showParticles.value = false, 1000)
  }
  // Note: We don't reset states in finally block for successful login
  // because we want to maintain loading state until page redirects
}

onMounted(() => {
  // Check if user is already logged in
  const token = localStorage.getItem('auth_token')
  const user = JSON.parse(localStorage.getItem('user') || '{}')
  
  if (token && user.role) {
    showToast(`Welcome back, ${user.full_name || user.username}!`, 'info')
    
    setTimeout(() => {
      if (user.role === 'treasury') {
        router.push('/treasury/dashboard')
      } else if (user.role === 'admin' || user.role === 'accountant') {
        router.push('/accounting/dashboard')
      } else {
        router.push('/') // fallback for unknown roles
      }
    }, 1000)
  }

  setTimeout(() => {
    const elements = document.querySelectorAll('[data-animate]')
    elements.forEach((el, index) => {
      setTimeout(() => {
        el.classList.add('opacity-100', 'transform-none')
      }, index * 200)
    })
  }, 100)
})
</script>

<template>
  <div class="min-h-screen relative bg-gradient-to-br from-blue-900 via-purple-900 to-indigo-900 overflow-hidden">
    <!-- Animated Background Elements -->
    <div class="absolute inset-0 overflow-hidden">
      <!-- Floating Shapes -->
      <div class="absolute top-1/4 left-1/4 w-8 h-8 bg-yellow-400 rounded-full opacity-20 animate-float"></div>
      <div class="absolute top-1/3 right-1/4 w-12 h-12 bg-pink-400 rounded-full opacity-15 animate-float-delayed"></div>
      <div class="absolute bottom-1/4 left-1/3 w-6 h-6 bg-green-400 rounded-full opacity-25 animate-float-slow"></div>
      <div class="absolute top-2/3 right-1/3 w-10 h-10 bg-blue-300 rounded-full opacity-20 animate-float-delayed-slow"></div>
      
      <!-- Gradient Orbs -->
      <div class="absolute -top-32 -left-32 w-64 h-64 bg-gradient-to-r from-blue-500 to-purple-500 rounded-full opacity-20 blur-3xl animate-pulse-slow"></div>
      <div class="absolute -bottom-32 -right-32 w-64 h-64 bg-gradient-to-r from-pink-500 to-red-500 rounded-full opacity-20 blur-3xl animate-pulse-slower"></div>
    </div>

    <!-- Main Background Image -->
    <img 
      src="../images/001.png" 
      alt="Background" 
      class="absolute inset-0 w-full h-full object-cover object-center z-0 transform scale-105 hover:scale-100 transition-transform duration-7000"
    />

    <!-- Animated Overlay -->
    <div class="absolute inset-0 bg-gradient-to-br from-blue-900/40 via-purple-900/30 to-indigo-900/50 backdrop-blur-sm z-0"></div>

    <!-- Floating Particles Animation -->
    <div v-if="showParticles" class="absolute inset-0 z-5">
      <div v-for="i in 15" :key="i" 
           class="absolute w-2 h-2 bg-white rounded-full animate-particle"
           :style="{
             left: Math.random() * 100 + '%',
             top: Math.random() * 100 + '%',
             animationDelay: Math.random() * 2 + 's'
           }">
      </div>
    </div>

    <!-- Main Content -->
    <div class="relative z-10 min-h-screen flex items-center justify-center p-4">
      <!-- Enhanced Login Card with Glass Morphism -->
      <div class="bg-white/95 backdrop-blur-lg rounded-3xl shadow-2xl w-full max-w-md transform scale-95 hover:scale-100 transition-all duration-500 p-8 border border-white/20 relative overflow-hidden">
        
        <!-- Card Background Effect -->
        <div class="absolute -top-20 -right-20 w-40 h-40 bg-gradient-to-r from-blue-400 to-purple-500 rounded-full opacity-10 blur-xl"></div>
        <div class="absolute -bottom-20 -left-20 w-40 h-40 bg-gradient-to-r from-pink-400 to-red-500 rounded-full opacity-10 blur-xl"></div>

        <!-- Logo with Enhanced Animation -->
        <div 
          data-animate
          class="opacity-0 transform -translate-y-4 transition-all duration-500 mx-auto mb-6 w-24 h-24 rounded-2xl overflow-hidden border-4 border-white shadow-2xl hover:rotate-3 hover:scale-105 transition-transform duration-300 relative group"
        >
          <div class="absolute inset-0 bg-gradient-to-br from-blue-500 to-purple-600 opacity-0 group-hover:opacity-20 transition-opacity duration-300"></div>
          <img 
            src="../images/logo.jpg"  
            alt="School Logo" 
            class="w-full h-full object-cover relative z-10"
          />
          <div class="absolute inset-0 border-2 border-white/30 rounded-2xl"></div>
        </div>

        <!-- Enhanced Title Section -->
        <div class="text-center mb-8">
          <h2 
            data-animate
            class="opacity-0 transform -translate-y-4 transition-all duration-500 delay-100 text-3xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent mb-2"
          >
            Welcome Back
          </h2>
          
          <p 
            data-animate
            class="opacity-0 transform -translate-y-4 transition-all duration-500 delay-100 text-gray-600 mb-2 text-lg"
          >
            Ready to continue your work journey?
          </p>
          
          <!-- Animated Dots -->
          <div class="flex justify-center space-x-1">
            <div class="w-2 h-2 bg-blue-400 rounded-full animate-bounce" style="animation-delay: 0.1s"></div>
            <div class="w-2 h-2 bg-yellow-400 rounded-full animate-bounce" style="animation-delay: 0.2s"></div>
            <div class="w-2 h-2 bg-red-400 rounded-full animate-bounce" style="animation-delay: 0.3s"></div>
          </div>
        </div>

        <!-- Enhanced Login Form -->
        <form 
          data-animate
          class="opacity-0 transform translate-y-4 transition-all duration-500 delay-200 space-y-6"
          @submit="handleLogin"
        >
          <!-- Student ID/Email Field -->
          <div class="relative group">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-blue-600 transition-all duration-300 group-focus-within:text-purple-600 group-focus-within:scale-110">
              <i class="fas fa-user text-lg"></i>
            </div>
            <input
              v-model="formData.identifier"
              type="text"
              placeholder="Student ID or Email"
              class="w-full pl-12 pr-4 py-4 bg-white/80 border-2 border-gray-200 rounded-2xl focus:outline-none focus:ring-4 focus:ring-blue-200 focus:border-blue-400 transition-all duration-300 text-gray-800 placeholder-gray-500 shadow-lg hover:shadow-xl hover:border-blue-300"
              :disabled="isLoading || isSubmitting"
            />
          </div>

          <!-- Password Field -->
          <div class="relative group">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-blue-600 transition-all duration-300 group-focus-within:text-purple-600 group-focus-within:scale-110">
              <i class="fas fa-lock text-lg"></i>
            </div>
            <input
              v-model="formData.password"
              type="password"
              placeholder="Password"
              class="w-full pl-12 pr-12 py-4 bg-white/80 border-2 border-gray-200 rounded-2xl focus:outline-none focus:ring-4 focus:ring-blue-200 focus:border-blue-400 transition-all duration-300 text-gray-800 placeholder-gray-500 shadow-lg hover:shadow-xl hover:border-blue-300"
              :disabled="isLoading || isSubmitting"
            />
            <div class="absolute inset-y-0 right-0 pr-4 flex items-center text-blue-600 opacity-60 hover:opacity-100 transition-opacity duration-300">
              <i class="fas fa-eye cursor-pointer" @click="togglePasswordVisibility"></i>
            </div>
          </div>

          <!-- Enhanced Login Button -->
          <button
            type="submit"
            :disabled="isLoading || isSubmitting"
            class="w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-4 px-6 rounded-2xl font-bold text-lg hover:from-blue-700 hover:to-purple-700 transform hover:-translate-y-1 active:translate-y-0 transition-all duration-300 shadow-2xl hover:shadow-3xl relative overflow-hidden disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none group"
          >
            <!-- Animated Background -->
            <div class="absolute inset-0 bg-gradient-to-r from-purple-600 to-pink-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
            
            <span class="relative z-10 flex items-center justify-center">
              <i v-if="isLoading || isSubmitting" class="fas fa-spinner fa-spin mr-3 text-xl"></i>
              <i v-else class="fas fa-rocket mr-3 group-hover:rotate-45 transition-transform duration-300"></i>
              <span class="text-lg">{{ (isLoading || isSubmitting) ? 'Launching...' : 'Log In Now!' }}</span>
            </span>
            
            <!-- Ripple Effect -->
            <span class="absolute inset-0 overflow-hidden rounded-2xl">
              <span class="absolute top-1/2 left-1/2 w-4 h-4 bg-white bg-opacity-30 rounded-full opacity-0 transform -translate-x-1/2 -translate-y-1/2 scale-0 transition-all duration-600 ease-out group-hover:scale-100 group-hover:opacity-100"></span>
            </span>
          </button>
        </form>

        <!-- Enhanced Links Section -->
        <div 
          data-animate
          class="opacity-0 transform translate-y-4 transition-all duration-500 delay-300 mt-8 text-center space-y-4"
        >
          <div class="flex justify-center space-x-6 text-sm">
            <a 
              href="#" 
              class="relative text-blue-600 hover:text-purple-600 transition-colors duration-300 group"
              @click.prevent="showToast('Please contact administrator to reset your password', 'info')"
            >
              <i class="fas fa-key mr-2"></i>
              Forgot Password?
              <span class="absolute bottom-0 left-0 w-0 h-0.5 bg-purple-600 group-hover:w-full transition-all duration-300"></span>
            </a>
            <a 
              href="#"
              class="relative text-blue-600 hover:text-purple-600 transition-colors duration-300 group"
              @click.prevent="showToast('Contact admin at: admin@ncst.edu.ph', 'info')"
            >
              <i class="fas fa-headset mr-2"></i>
              Contact Admin
              <span class="absolute bottom-0 left-0 w-0 h-0.5 bg-purple-600 group-hover:w-full transition-all duration-300"></span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Enhanced Ripple effect for button */
button:focus:not(:active) span.absolute span {
  animation: ripple 1s ease-out;
}

@keyframes ripple {
  0% {
    transform: scale(0);
    opacity: 0.5;
  }
  100% {
    transform: scale(40);
    opacity: 0;
  }
}

/* Floating animations */
@keyframes float {
  0%, 100% { transform: translateY(0px) rotate(0deg); }
  50% { transform: translateY(-20px) rotate(180deg); }
}

@keyframes float-delayed {
  0%, 100% { transform: translateY(0px) rotate(0deg); }
  50% { transform: translateY(-15px) rotate(90deg); }
}

@keyframes float-slow {
  0%, 100% { transform: translateY(0px); }
  50% { transform: translateY(-10px); }
}

@keyframes float-delayed-slow {
  0%, 100% { transform: translateY(0px) rotate(0deg); }
  50% { transform: translateY(-25px) rotate(-90deg); }
}

.animate-float {
  animation: float 6s ease-in-out infinite;
}

.animate-float-delayed {
  animation: float-delayed 8s ease-in-out infinite;
}

.animate-float-slow {
  animation: float-slow 10s ease-in-out infinite;
}

.animate-float-delayed-slow {
  animation: float-delayed-slow 12s ease-in-out infinite;
}

/* Pulse animations */
@keyframes pulse-slow {
  0%, 100% { opacity: 0.2; transform: scale(1); }
  50% { opacity: 0.3; transform: scale(1.1); }
}

@keyframes pulse-slower {
  0%, 100% { opacity: 0.15; transform: scale(1); }
  50% { opacity: 0.25; transform: scale(1.05); }
}

.animate-pulse-slow {
  animation: pulse-slow 8s ease-in-out infinite;
}

.animate-pulse-slower {
  animation: pulse-slower 12s ease-in-out infinite;
}

/* Particle animation */
@keyframes particle {
  0% {
    transform: translateY(0) translateX(0) scale(0);
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
  100% {
    transform: translateY(-100px) translateX(20px) scale(1);
    opacity: 0;
  }
}

.animate-particle {
  animation: particle 2s ease-out forwards;
}

/* Shake animation for empty fields */
@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-5px); }
  75% { transform: translateX(5px); }
}

.shake-animation {
  animation: shake 0.3s ease-in-out;
  border-color: #ef4444 !important;
}

/* Custom scrollbar */
::-webkit-scrollbar {
  width: 8px;
}

::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 10px;
}

::-webkit-scrollbar-thumb {
  background: linear-gradient(to bottom, #3b82f6, #8b5cf6);
  border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(to bottom, #2563eb, #7c3aed);
}
</style>

<script>
// Additional methods for password visibility toggle
export default {
  methods: {
    togglePasswordVisibility() {
      const passwordInput = this.$el.querySelector('input[type="password"]')
      if (passwordInput.type === 'password') {
        passwordInput.type = 'text'
      } else {
        passwordInput.type = 'password'
      }
    }
  }
}
</script>