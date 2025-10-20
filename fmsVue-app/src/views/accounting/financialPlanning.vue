<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import Toastify from 'toastify-js'
import "toastify-js/src/toastify.css"

const showToast = (message, type = 'info') => {
  const bgColors = {
    success: "linear-gradient(to right, #00b09b, #96c93d)",
    error: "linear-gradient(to right, #ff5f6d, #ffc371)",
    info: "linear-gradient(to right, #2193b0, #6dd5ed)"
  }

  Toastify({
    text: message,
    duration: 3000,
    close: true,
    gravity: "top", // top or bottom
    position: "right", // left, center, or right
    backgroundColor: bgColors[type] || bgColors.info,
    stopOnFocus: true,
  }).showToast()
}


const API_BASE = 'http://127.0.0.1:8000/api';

// SVG Icons (inline to avoid CDN)
const icons = {
  budget: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
  </svg>`,
  planning: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
  </svg>`,
  department: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
  </svg>`,
  expense: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v1m0 6v1m0-1v1" />
  </svg>`,
  add: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
  </svg>`,
  trendUp: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
  </svg>`,
  trendDown: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6" />
  </svg>`,
  calendar: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
  </svg>`,
  chart: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
  </svg>`,
  download: `<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
  </svg>`,
  eye: `<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
  </svg>`,
  edit: `<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
  </svg>`,
  close: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
  </svg>`
}

// Reactive data
const activeTab = ref('overview')
const budgets = ref([])
const stats = ref({
  totalBudget: 0,
  totalSpent: 0,
  remainingBudget: 0,
  availableFunds: 0,
  departments: 0,
  activeSemesters: 0
})
const loading = ref(false)

// Modal state
const showBudgetModal = ref(false)
const budgetForm = ref({
  category: '',
  planned_amount: '',
  school_year: '',
  semester: '1st'
})
const formLoading = ref(false)

// Computed properties
const budgetUtilization = computed(() => {
  return stats.value.totalBudget > 0 ? (stats.value.totalSpent / stats.value.totalBudget) * 100 : 0
})

const onTrackBudgets = computed(() => {
  return budgets.value.filter(budget => budget.status === 'on-track').length
})

const overBudgetCount = computed(() => {
  return budgets.value.filter(budget => budget.status === 'over-budget').length
})

// Methods
const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'PHP' }).format(amount)
}

const getStatusColor = (status) => {
  const colors = {
    'on-track': 'bg-emerald-100 text-emerald-800 border-emerald-200',
    'watch': 'bg-amber-100 text-amber-800 border-amber-200',
    'over-budget': 'bg-rose-100 text-rose-800 border-rose-200',
    'planning': 'bg-blue-100 text-blue-800 border-blue-200',
    'approved': 'bg-emerald-100 text-emerald-800 border-emerald-200',
    'in-progress': 'bg-amber-100 text-amber-800 border-amber-200',
    'completed': 'bg-gray-100 text-gray-800 border-gray-200'
  }
  return colors[status] || 'bg-gray-100 text-gray-800 border-gray-200'
}

const getProgressColor = (progress) => {
  if (progress <= 80) return 'bg-emerald-500'
  if (progress <= 95) return 'bg-amber-500'
  return 'bg-rose-500'
}

// Modal Methods
const openBudgetModal = () => {
  // Set default values
  budgetForm.value = {
    category: '',
    planned_amount: '',
    school_year: '2025-2026',
    semester: '1st'
  }
  showBudgetModal.value = true
}

const closeBudgetModal = () => {
  showBudgetModal.value = false
  budgetForm.value = {
    category: '',
    planned_amount: '',
    school_year: '',
    semester: '1st'
  }
  formLoading.value = false
}

const submitBudgetForm = async () => {
  if (!budgetForm.value.category || !budgetForm.value.planned_amount || !budgetForm.value.school_year) {
    showToast('Please fill in all required fields', 'error')
    return
  }

  try {
    formLoading.value = true
    const response = await fetch(`${API_BASE}/financial-planning/create-budget`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(budgetForm.value)
    })

    const result = await response.json()
    
    if (!response.ok) {
      throw new Error(result.error || 'Failed to create budget')
    }

    showToast('Budget created successfully!', 'success')
    closeBudgetModal()
    await fetchDepartmentBudgets()
    await fetchOverviewStats()
  } catch (error) {
    console.error('Error creating budget:', error)
    showToast('Failed to create budget: ' + error.message, 'error')
  } finally {
    formLoading.value = false
  }
}


// API Functions
const fetchOverviewStats = async () => {
  try {
    loading.value = true
    const response = await fetch(`${API_BASE}/financial-planning/overview-stats`)
    if (!response.ok) throw new Error('Failed to fetch overview stats')
    
    const data = await response.json()
    stats.value = data
  } catch (error) {
    console.error('Error fetching overview stats:', error)
    showToast('Failed to load overview statistics', 'error')

  } finally {
    loading.value = false
  }
}

const fetchDepartmentBudgets = async () => {
  try {
    loading.value = true
    const response = await fetch(`${API_BASE}/financial-planning/department-budgets`)
    if (!response.ok) throw new Error('Failed to fetch department budgets')
    
    const data = await response.json()
    budgets.value = data
  } catch (error) {
    console.error('Error fetching department budgets:', error)
    showToast('Failed to load department budgets', 'error')

  } finally {
    loading.value = false
  }
}

const exportFinancialReport = async () => {
  try {
    const response = await fetch(`${API_BASE}/financial-planning/export-report`, {
      method: 'POST'
    })

    if (!response.ok) throw new Error('Failed to export report')
    
    const result = await response.json()
    showToast('Report export initiated!', 'success')

    // In a real implementation, you would trigger download
  } catch (error) {
    console.error('Error exporting report:', error)
    showToast('Failed to export financial report', 'error')

  }
}

// Load data when component mounts
onMounted(async () => {
  await fetchOverviewStats()
  await fetchDepartmentBudgets()
})

// Watch active tab to load data when switching tabs
watch(activeTab, (newTab) => {
  if (newTab === 'plans') {
    fetchDepartmentBudgets()
  }
})

const blockMathSymbols = (event) => {
  const allowedKeys = [
    'Backspace',
    'Delete',
    'ArrowLeft',
    'ArrowRight',
    'Tab',
    'Home',
    'End'
  ]
  const invalidChars = /[eE+\-*/]/g

  // ✅ Allow navigation and editing keys
  if (allowedKeys.includes(event.key)) return

  // 🚫 Block unwanted symbols
  if (invalidChars.test(event.key)) {
    event.preventDefault()
    showToast('Invalid character: mathematical symbols not allowed', 'error')
  }
}

const limitTwoDecimals = (event) => {
  const value = event.target.value
  // Allow up to two digits after the decimal point
  if (value.includes('.') && value.split('.')[1].length > 2) {
    event.target.value = parseFloat(value).toFixed(2)
    event.preventDefault()
    toast('Only two decimal places allowed', 'warning')
  }
}

</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-green-50 to-blue-50 p-6">
    <!-- Header -->
    <div class="mb-8">
      <div class="flex justify-between items-start">
        <div>
          <h1 class="text-4xl font-bold bg-gradient-to-r from-green-600 to-blue-600 bg-clip-text text-transparent">
            Budget & Financial Planning
          </h1>
          <p class="text-gray-600 mt-2 text-lg">Set departmental/semester budgets and plan expenditures for your private college</p>
        </div>
        <div class="flex space-x-3">
          
          <button 
            @click="openBudgetModal"
            class="flex items-center px-4 py-2 bg-gradient-to-r from-green-500 to-blue-500 text-white rounded-xl hover:from-green-600 hover:to-blue-600 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5"
          >
            <span v-html="icons.add" class="mr-2"></span>
            New Budget
          </button>
        </div>
      </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="mb-8">
      <div class="flex space-x-1 bg-white/80 backdrop-blur-sm rounded-2xl p-1 shadow-sm inline-flex">
        <button 
          @click="activeTab = 'overview'"
          :class="activeTab === 'overview' ? 'bg-white shadow-md text-green-600' : 'text-gray-600 hover:text-gray-900'"
          class="px-6 py-3 rounded-xl font-medium transition-all duration-200 flex items-center"
        >
          <span v-html="icons.chart" class="mr-2"></span>
          Overview
        </button>
        <button 
          @click="activeTab = 'plans'"
          :class="activeTab === 'plans' ? 'bg-white shadow-md text-green-600' : 'text-gray-600 hover:text-gray-900'"
          class="px-6 py-3 rounded-xl font-medium transition-all duration-200 flex items-center"
        >
          <span v-html="icons.planning" class="mr-2"></span>
          Financial Plans
        </button>
        <button 
          @click="activeTab = 'analytics'"
          :class="activeTab === 'analytics' ? 'bg-white shadow-md text-green-600' : 'text-gray-600 hover:text-gray-900'"
          class="px-6 py-3 rounded-xl font-medium transition-all duration-200 flex items-center"
        >
          <span v-html="icons.trendUp" class="mr-2"></span>
          Analytics
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center py-12">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-green-500"></div>
    </div>

    <!-- Overview Tab Content -->
    <div v-else-if="activeTab === 'overview'" class="space-y-6">
      <!-- Key Metrics -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white/90 backdrop-blur-sm rounded-2xl p-6 shadow-lg border border-white/20">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Total Budget</p>
              <p class="text-2xl font-bold text-gray-900 mt-1">{{ formatCurrency(stats.totalBudget) }}</p>
            </div>
            <div class="p-3 bg-green-100 rounded-xl">
              <span v-html="icons.budget" class="text-green-600"></span>
            </div>
          </div>
          <div class="mt-4">
            <div class="flex justify-between text-sm text-gray-600 mb-1">
              <span>Utilization</span>
              <span>{{ budgetUtilization.toFixed(1) }}%</span>
            </div>
            <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
              <div :class="getProgressColor(budgetUtilization)" class="h-full rounded-full transition-all duration-500" 
                   :style="{ width: Math.min(budgetUtilization, 100) + '%' }"></div>
            </div>
          </div>
        </div>

        <div class="bg-white/90 backdrop-blur-sm rounded-2xl p-6 shadow-lg border border-white/20">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Amount Spent</p>
              <p class="text-2xl font-bold text-blue-600 mt-1">{{ formatCurrency(stats.totalSpent) }}</p>
            </div>
            <div class="p-3 bg-blue-100 rounded-xl">
              <span v-html="icons.expense" class="text-blue-600"></span>
            </div>
          </div>
          <div class="mt-4 text-sm text-gray-600">
            <div class="flex justify-between">
              <span>Remaining</span>
              <span class="font-semibold text-green-600">{{ formatCurrency(stats.remainingBudget) }}</span>
            </div>
          </div>
        </div>

        <div class="bg-white/90 backdrop-blur-sm rounded-2xl p-6 shadow-lg border border-white/20">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Available Funds</p>
              <p class="text-2xl font-bold text-purple-600 mt-1">{{ formatCurrency(stats.availableFunds) }}</p>
            </div>
            <div class="p-3 bg-purple-100 rounded-xl">
              <span v-html="icons.trendUp" class="text-purple-600"></span>
            </div>
          </div>
          <div class="mt-4 text-sm text-gray-600">
            <span>Current cash available for budgeting</span>
          </div>
        </div>

        <div class="bg-white/90 backdrop-blur-sm rounded-2xl p-6 shadow-lg border border-white/20">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Active Semesters</p>
              <p class="text-2xl font-bold text-purple-600 mt-1">{{ stats.activeSemesters }}</p>
            </div>
            <div class="p-3 bg-purple-100 rounded-xl">
              <span v-html="icons.calendar" class="text-purple-600"></span>
            </div>
          </div>
          <div class="mt-4 text-sm text-gray-600">
            <span>Managing {{ stats.departments }} departments</span>
          </div>
        </div>
      </div>

      <!-- Budget Status Overview -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white/90 backdrop-blur-sm rounded-2xl p-6 shadow-lg border border-white/20">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Budget Status by Department</h3>
          <div class="space-y-4">
            <div v-for="budget in budgets.slice(0, 4)" :key="budget.id" class="space-y-2">
              <div class="flex justify-between items-center">
                <span class="font-medium text-gray-900">{{ budget.category }}</span>

                <span :class="getStatusColor(budget.status)" class="px-2 py-1 rounded-full text-xs font-medium border">
                  {{ budget.status.replace('-', ' ') }}
                </span>
              </div>
              <div class="flex justify-between text-sm text-gray-600">
                <span>Spent: {{ formatCurrency(budget.spent) }}</span>
                <span>Allocated: {{ formatCurrency(budget.allocated) }}</span>
              </div>
              <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
                <div :class="getProgressColor(budget.progress)" class="h-full rounded-full transition-all duration-500" 
                     :style="{ width: Math.min(budget.progress, 100) + '%' }"></div>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white/90 backdrop-blur-sm rounded-2xl p-6 shadow-lg border border-white/20">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
          <div class="grid grid-cols-2 gap-4">
            <button @click="openBudgetModal" class="p-4 bg-green-50 rounded-xl hover:bg-green-100 transition-colors duration-200 text-center">
              <span v-html="icons.add" class="mx-auto text-green-600 mb-2 block"></span>
              <p class="font-medium text-green-900">Create Budget</p>
            </button>
            <button @click="activeTab = 'plans'" class="p-4 bg-blue-50 rounded-xl hover:bg-blue-100 transition-colors duration-200 text-center">
              <span v-html="icons.planning" class="mx-auto text-blue-600 mb-2 block"></span>
              <p class="font-medium text-blue-900">View Plans</p>
            </button>
            <button @click="exportFinancialReport" class="p-4 bg-purple-50 rounded-xl hover:bg-purple-100 transition-colors duration-200 text-center">
              <span v-html="icons.download" class="mx-auto text-purple-600 mb-2 block"></span>
              <p class="font-medium text-purple-900">Export Data</p>
            </button>
            <button @click="activeTab = 'analytics'" class="p-4 bg-amber-50 rounded-xl hover:bg-amber-100 transition-colors duration-200 text-center">
              <span v-html="icons.chart" class="mx-auto text-amber-600 mb-2 block"></span>
              <p class="font-medium text-amber-900">View Reports</p>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Financial Plans Tab Content -->
    <div v-else-if="activeTab === 'plans'" class="space-y-6">
      <div class="bg-white/90 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
          <div class="flex justify-between items-center">
            <h3 class="text-lg font-semibold text-gray-900">Financial Plans</h3>
            <button @click="openBudgetModal" class="px-4 py-2 bg-gradient-to-r from-green-500 to-blue-500 text-white rounded-xl hover:from-green-600 hover:to-blue-600 transition-all duration-200">
              New Financial Plan
            </button>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="bg-gray-50/80 border-b border-gray-200">
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">School Year</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Semester</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Allocated</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Spent</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remaining</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Progress</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200/60">
              <tr v-for="budget in budgets" :key="budget.id" class="hover:bg-gray-50/50 transition-colors duration-150">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="font-medium text-gray-900">{{ budget.category }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ budget.school_year || '2024-2025' }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ budget.semester }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ formatCurrency(budget.allocated) }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ formatCurrency(budget.spent) }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium" 
                    :class="budget.remaining >= 0 ? 'text-green-600' : 'text-rose-600'">
                  {{ formatCurrency(budget.remaining) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <div class="w-16 bg-gray-200 rounded-full h-2 mr-2">
                      <div :class="getProgressColor(budget.progress)" class="h-2 rounded-full transition-all duration-500" 
                           :style="{ width: Math.min(budget.progress, 100) + '%' }"></div>
                    </div>
                    <span class="text-xs text-gray-600">{{ budget.progress }}%</span>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="getStatusColor(budget.status)" class="px-2 py-1 rounded-full text-xs font-medium border">
                    {{ budget.status.replace('-', ' ') }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <div class="flex space-x-2">
                    <button class="text-blue-600 hover:text-blue-900 transition-colors duration-200">
                      <span v-html="icons.eye" class="w-4 h-4"></span>
                    </button>
                    <button class="text-green-600 hover:text-green-900 transition-colors duration-200">
                      <span v-html="icons.edit" class="w-4 h-4"></span>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Analytics Tab Content -->
    <div v-else-if="activeTab === 'analytics'" class="space-y-6">
      <div class="bg-white/90 backdrop-blur-sm rounded-2xl p-6 shadow-lg border border-white/20">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Budget Analytics</h3>
        <div class="text-center py-12">
          <span v-html="icons.chart" class="mx-auto text-gray-400 mb-4 block" style="width: 48px; height: 48px;"></span>
          <p class="text-gray-600">Analytics dashboard coming soon...</p>
          <p class="text-sm text-gray-500 mt-2">This section will include charts and detailed analysis of budget performance.</p>
        </div>
      </div>
    </div>

    <!-- Budget Creation Modal -->
    <div v-if="showBudgetModal" class="fixed inset-0 z-50 overflow-y-auto">
      <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <!-- Background overlay -->
        <div 
          class="fixed inset-0 backdrop-blur-md transition-opacity" 
          @click="closeBudgetModal">
        </div>

        <!-- Modal panel -->
        <div class="relative inline-block w-full max-w-md p-6 my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-xl rounded-2xl">
          <!-- Header -->
          <div class="flex items-center justify-between mb-6">
            <div>
              <h3 class="text-2xl font-bold bg-gradient-to-r from-green-600 to-blue-600 bg-clip-text text-transparent">
                Create New Budget
              </h3>
              <p class="text-gray-600 text-sm mt-1">Set up a new departmental or semester budget</p>
              <p class="text-sm text-blue-600 mt-1 font-medium">
                Available Funds: {{ formatCurrency(stats.availableFunds) }}
              </p>
            </div>
            <button @click="closeBudgetModal" class="p-2 hover:bg-gray-100 rounded-xl transition-colors duration-200">
              <span v-html="icons.close" class="w-5 h-5 text-gray-500"></span>
            </button>
          </div>

          <!-- Form -->
          <form @submit.prevent="submitBudgetForm" class="space-y-6">
            <!-- Category -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Budget Category <span class="text-rose-500">*</span>
              </label>
              <select 
                v-model="budgetForm.category"
                required
                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200 bg-white appearance-none"
              >
                <option value="">Select Category</option>
                <option value="Departments">Departments</option>
                <option value="Utilities">Utilities</option>
                <option value="Administration">Administration</option>
                <option value="Facilities">Facilities</option>
                <option value="Student Services">Student Services</option>
                <option value="Library">Library</option>
                <option value="IT Services">IT Services</option>
                <option value="Research">Research</option>
                <option value="Athletics">Athletics</option>
              </select>
            </div>

            <!-- Planned Amount -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Planned Amount <span class="text-rose-500">*</span>
              </label>
              <div class="relative">
                <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500">$</span>
                <input 
                  type="number"
                  v-model="budgetForm.planned_amount"
                  required
                  min="0"
                  step="0.01"
                  placeholder="0.00"
                  @keydown="blockMathSymbols"
                  class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200"
                  @input.prevent="limitTwoDecimals"
                />
              </div>
              <p class="text-xs text-gray-500 mt-1">
                Maximum allowed: {{ formatCurrency(stats.availableFunds) }}
              </p>
            </div>

            <!-- School Year -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                School Year <span class="text-rose-500">*</span>
              </label>
              <select 
                v-model="budgetForm.school_year"
                required
                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200 bg-white appearance-none"
              >
                <option value="">Select School Year</option>
                <option value="2024-2025">2024-2025</option>
                <option value="2025-2026">2025-2026</option>
                <option value="2026-2027">2026-2027</option>
                <option value="2027-2028">2027-2028</option>
              </select>
            </div>

            <!-- Semester -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Semester
              </label>
              <select 
                v-model="budgetForm.semester"
                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200 bg-white appearance-none"
              >
                <option value="1st">1st Semester</option>
                <option value="2nd">2nd Semester</option>
                <option value="Summer">Summer</option>
              </select>
            </div>

            <!-- Action Buttons -->
            <div class="flex space-x-3 pt-4">
              <button 
                type="button"
                @click="closeBudgetModal"
                class="flex-1 px-4 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200 font-medium"
              >
                Cancel
              </button>
              <button 
                type="submit"
                :disabled="formLoading"
                :class="formLoading ? 'opacity-50 cursor-not-allowed' : 'hover:shadow-lg transform hover:-translate-y-0.5'"
                class="flex-1 px-4 py-3 bg-gradient-to-r from-green-500 to-blue-500 text-white rounded-xl transition-all duration-200 font-medium shadow-lg"
              >
                {{ formLoading ? 'Creating...' : 'Create Budget' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.backdrop-blur-md {
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
}
.bg-white\/90 {
  background-color: rgba(255, 255, 255, 0.9);
}
.border-white\/20 {
  border-color: rgba(255, 255, 255, 0.2);
}
.hover\:shadow-xl:hover {
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}
</style>