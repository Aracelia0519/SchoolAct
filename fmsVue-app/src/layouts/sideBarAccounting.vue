<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { authAPI } from '@/utils/api'
import Toastify from 'toastify-js'
import 'toastify-js/src/toastify.css'

const route = useRoute()
const router = useRouter()
const isSidebarOpen = ref(false)
const user = ref(null)
const isLoading = ref(false)

const navItems = ref([
    {
        link: '/accounting/dashboard',
        label: 'Dashboard',
        icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        hoverColor: 'indigo'
    },
    {
        link: '/accounting/record-transaction',
        label: 'Record Transactions',
        icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        hoverColor: 'emerald'
    },
    {
        link: '/accounting/bank-request',
        label: 'Bank Request',
        icon: 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
        hoverColor: 'blue'
    },
    {
        link: '/accounting/invoices-receipts',
        label: 'Invoices & Receipts',
        icon: 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        hoverColor: 'teal'
    },
    {
        link: '/accounting/financial-planning',
        label: 'Budgets / Financial Planning',
        icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1',
        hoverColor: 'amber'
    },
    {
        link: '/accounting/financial-reports',
        label: 'Financial Reports',
        icon: 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        hoverColor: 'violet'
    },
    {
        link: '/accounting/audit-history',
        label: 'Audit / History',
        icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        hoverColor: 'rose'
    }
])

// Toastify helper function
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

const activeItem = computed(() => {
    const currentPath = route.path
    const item = navItems.value.find(navItem => navItem.link === currentPath)
    return item ? item.label : ''
})

const getHoverColorClass = (color) => {
    const colorMap = {
        indigo: 'bg-indigo-400',
        emerald: 'bg-emerald-400',
        teal: 'bg-teal-400',
        amber: 'bg-amber-400',
        violet: 'bg-violet-400',
        rose: 'bg-rose-400'
    }
    return colorMap[color] || 'bg-indigo-400'
}

const getTextColorClass = (color) => {
    const colorMap = {
        indigo: 'text-indigo-200',
        emerald: 'text-emerald-200',
        teal: 'text-teal-200',
        amber: 'text-amber-200',
        violet: 'text-violet-200',
        rose: 'text-rose-200'
    }
    return colorMap[color] || 'text-indigo-200'
}

const toggleSidebar = () => {
    isSidebarOpen.value = !isSidebarOpen.value
}

const handleNavClick = () => {
    if (window.innerWidth < 768) {
        isSidebarOpen.value = false
    }
}

const getUserInitials = (fullName) => {
    if (!fullName) return 'U'
    return fullName.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2)
}

const loadUserData = async () => {
    try {
        const token = localStorage.getItem('auth_token')
        if (!token) {
            throw new Error('No authentication token found')
        }
        
        const response = await authAPI.getUser()
        user.value = response.data.user
        
        // Also store in localStorage for persistence
        localStorage.setItem('user', JSON.stringify(response.data.user))
    } catch (error) {
        console.error('Failed to load user data:', error)
        
        // Try to get user from localStorage as fallback
        const storedUser = localStorage.getItem('user')
        if (storedUser) {
            user.value = JSON.parse(storedUser)
            return
        }
        
        // Redirect to login if unauthorized
        if (error.response?.status === 401 || !localStorage.getItem('auth_token')) {
            localStorage.removeItem('auth_token')
            localStorage.removeItem('user')
            router.push('/')
        }
    }
}

const handleLogout = async () => {
    try {
        isLoading.value = true
        await authAPI.logout()
        showToast('Successfully logged out!', 'success')
    } catch (error) {
        console.error('Logout error:', error)
        showToast('Logout completed', 'info')
    } finally {
        // Clear local storage and redirect
        localStorage.removeItem('auth_token')
        localStorage.removeItem('user')
        user.value = null
        
        setTimeout(() => {
            router.push('/')
        }, 1000)
    }
}

onMounted(() => {
    // Try to get user from localStorage first for immediate display
    const storedUser = localStorage.getItem('user')
    if (storedUser) {
        user.value = JSON.parse(storedUser)
    }
    
    // Then load fresh data from API
    loadUserData()
})
</script>

<template>
    <button 
        @click="toggleSidebar"
        class="md:hidden fixed top-4 left-4 z-50 p-2 bg-indigo-700 rounded-lg text-white shadow-lg"
    >
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path 
                stroke-linecap="round" 
                stroke-linejoin="round" 
                stroke-width="2" 
                :d="isSidebarOpen ? 'M6 18L18 6M6 6l12 12' : 'M4 6h16M4 12h16M4 18h16'"
            />
        </svg>
    </button>

    <!-- Overlay for mobile -->
    <div 
        v-if="isSidebarOpen"
        @click="toggleSidebar"
        class="md:hidden fixed inset-0 bg-black bg-opacity-50 z-40"
    ></div>

    <!-- Sidebar -->
    <div 
        class="w-64 bg-gradient-to-b from-indigo-900 to-indigo-800 text-white h-screen flex flex-col shadow-2xl fixed md:sticky top-0 z-40 transition-transform duration-300 ease-in-out"
        :class="isSidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
    >
        <div class="p-6 border-b border-indigo-700">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 flex items-center justify-center rounded-lg shadow-lg bg-white overflow-hidden border border-gray-200">
                    <img 
                        src="../images/ncst-logo.png" 
                        alt="School Logo"
                        class="object-contain w-10 h-10"
                    />
                </div>
                <div>
                    <h1 class="text-xl font-bold bg-gradient-to-r from-indigo-200 to-purple-200 bg-clip-text text-transparent">NCST Finance</h1>
                    <p class="text-indigo-300 text-xs">Accounting System</p>
                </div>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-2">
            <router-link 
                v-for="(item, index) in navItems" 
                :key="index"
                :to="item.link" 
                @click="handleNavClick"
                class="flex items-center space-x-3 p-3 rounded-lg transition-all duration-200 hover:bg-indigo-700 hover:shadow-lg group"
                :class="{ 'bg-indigo-700': activeItem === item.label }"
            >
                <div 
                    class="p-2 rounded-lg transition-colors"
                    :class="activeItem === item.label 
                        ? getHoverColorClass(item.hoverColor)
                        : 'bg-indigo-700 group-hover:' + getHoverColorClass(item.hoverColor)"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                    </svg>
                </div>
                <span 
                    class="font-medium transition-colors"
                    :class="activeItem === item.label 
                        ? getTextColorClass(item.hoverColor)
                        : 'group-hover:' + getTextColorClass(item.hoverColor)"
                >
                    {{ item.label }}
                </span>
            </router-link>
        </nav>

        <div class="p-4 border-t border-indigo-700">
            <div class="flex items-center space-x-3 p-3 rounded-lg bg-indigo-800/50 hover:bg-indigo-700 transition-colors cursor-pointer group relative">
                <div class="w-8 h-8 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-full flex items-center justify-center">
                    <span class="font-bold text-white text-sm">{{ getUserInitials(user?.full_name) }}</span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium truncate">{{ user?.full_name || 'Loading...' }}</p>
                    <p class="text-xs text-indigo-300 truncate">{{ user?.email || 'Loading email...' }}</p>
                </div>
                <svg class="w-4 h-4 text-indigo-400 transition-transform group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
                
                <!-- Dropdown Menu -->
                <div class="absolute bottom-full left-0 right-0 mb-2 bg-indigo-800 rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
                    <div class="p-2">
                        <div class="px-3 py-2 text-sm text-indigo-200 border-b border-indigo-700">
                            Role: <span class="font-medium capitalize">{{ user?.role || 'User' }}</span>
                        </div>
                        <button 
                            @click="handleLogout"
                            :disabled="isLoading"
                            class="w-full text-left px-3 py-2 text-sm text-indigo-200 hover:bg-indigo-700 rounded-md transition-colors flex items-center space-x-2"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>{{ isLoading ? 'Logging out...' : 'Logout' }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>