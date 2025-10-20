<script setup>
import { ref, onMounted, computed } from 'vue' // ADD computed import

const API_BASE = 'http://127.0.0.1:8000/api';

// Reactive data
const financialData = ref({
  revenue: 0,
  expenses: 0,
  profit: 0,
  budget: 0,
  growth: 0,
  cashFlow: 0
})

const trends = ref([])
const budgetVsActual = ref([])
const recentActivities = ref([])
const isLoading = ref(true)

// Helper functions
const getVarianceColor = (variance) => {
  return variance >= 0 ? 'text-green-500' : 'text-red-500'
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 2
  }).format(amount)
}

// Computed properties - FIXED: Now using imported computed
const profitMargin = computed(() => {
  if (!financialData.value.revenue || financialData.value.revenue === 0) return 0
  return ((financialData.value.profit / financialData.value.revenue) * 100).toFixed(1)
})

const expenseRatio = computed(() => {
  if (!financialData.value.revenue || financialData.value.revenue === 0) return 0
  return ((financialData.value.expenses / financialData.value.revenue) * 100).toFixed(1)
})

// API functions
const fetchDashboardData = async () => {
  try {
    isLoading.value = true
    const response = await fetch(`${API_BASE}/accountant-dashboard/data`)
    if (!response.ok) throw new Error('Failed to fetch dashboard data')
    
    const result = await response.json()
    if (result.success) {
      financialData.value = result.data.financialData
    }
  } catch (error) {
    console.error('Error fetching dashboard data:', error)
    alert('Failed to load dashboard data')
  }
}

const fetchFinancialTrends = async () => {
  try {
    const response = await fetch(`${API_BASE}/accountant-dashboard/financial-trends`)
    if (!response.ok) throw new Error('Failed to fetch financial trends')
    
    const result = await response.json()
    if (result.success) {
      trends.value = result.data
    }
  } catch (error) {
    console.error('Error fetching financial trends:', error)
    alert('Failed to load financial trends')
  }
}

const fetchBudgetVsActual = async () => {
  try {
    const response = await fetch(`${API_BASE}/accountant-dashboard/budget-vs-actual`)
    if (!response.ok) throw new Error('Failed to fetch budget vs actual data')
    
    const result = await response.json()
    if (result.success) {
      budgetVsActual.value = result.data
    }
  } catch (error) {
    console.error('Error fetching budget vs actual data:', error)
    alert('Failed to load budget vs actual data')
  }
}

const fetchRecentActivities = async () => {
  try {
    const response = await fetch(`${API_BASE}/accountant-dashboard/recent-activities`)
    if (!response.ok) throw new Error('Failed to fetch recent activities')
    
    const result = await response.json()
    if (result.success) {
      recentActivities.value = result.data
    }
  } catch (error) {
    console.error('Error fetching recent activities:', error)
    alert('Failed to load recent activities')
  }
}

const fetchAllData = async () => {
  await Promise.all([
    fetchDashboardData(),
    fetchFinancialTrends(),
    fetchBudgetVsActual(),
    fetchRecentActivities()
  ])
  isLoading.value = false
}

// Calculate percentage for progress bars
const calculatePercentage = (actual, budget) => {
  if (!budget || budget === 0) return 0
  return Math.min((actual / budget) * 100, 100)
}

onMounted(() => {
  fetchAllData()
})
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-gray-50 to-blue-50 p-6">
    <!-- Loading State -->
    <div v-if="isLoading" class="flex justify-center items-center h-64">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
    </div>

    <!-- Content -->
    <div v-else>
      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
          <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
          </svg>
          Financial Dashboard
        </h1>
        <p class="text-gray-600">Real-time overview of your financial performance</p>
      </div>

      <!-- Key Metrics Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Revenue Card -->
        <div class="bg-white rounded-2xl shadow-lg p-6 border-l-4 border-blue-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-500 text-sm">Total Revenue</p>
              <p class="text-2xl font-bold text-gray-800">{{ formatCurrency(financialData.revenue) }}</p>
              <p class="text-green-500 text-sm flex items-center mt-1" v-if="financialData.growth > 0">
                <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                </svg>
                {{ financialData.growth }}% from last period
              </p>
              <p class="text-red-500 text-sm flex items-center mt-1" v-else-if="financialData.growth < 0">
                <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M14.707 10.293a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 111.414-1.414L9 12.586V5a1 1 0 012 0v7.586l2.293-2.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                </svg>
                {{ Math.abs(financialData.growth) }}% from last period
              </p>
              <p class="text-gray-500 text-sm mt-1" v-else>No change from last period</p>
            </div>
            <div class="bg-blue-100 p-3 rounded-full">
              <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
              </svg>
            </div>
          </div>
        </div>

        <!-- Expenses Card -->
        <div class="bg-white rounded-2xl shadow-lg p-6 border-l-4 border-orange-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-500 text-sm">Total Expenses</p>
              <p class="text-2xl font-bold text-gray-800">{{ formatCurrency(financialData.expenses) }}</p>
              <p class="text-gray-500 text-sm">{{ expenseRatio }}% of revenue</p>
            </div>
            <div class="bg-orange-100 p-3 rounded-full">
              <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
              </svg>
            </div>
          </div>
        </div>

        <!-- Profit Card -->
        <div class="bg-white rounded-2xl shadow-lg p-6 border-l-4 border-green-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-500 text-sm">Net Profit</p>
              <p class="text-2xl font-bold text-gray-800">{{ formatCurrency(financialData.profit) }}</p>
              <p class="text-green-500 text-sm">{{ profitMargin }}% margin</p>
            </div>
            <div class="bg-green-100 p-3 rounded-full">
              <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
              </svg>
            </div>
          </div>
        </div>

        <!-- Growth Rate Card -->
        <div class="bg-white rounded-2xl shadow-lg p-6 border-l-4 border-purple-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-500 text-sm">Growth Rate</p>
              <p class="text-2xl font-bold text-gray-800">{{ financialData.growth }}%</p>
              <p class="text-sm mt-1" :class="financialData.growth > 0 ? 'text-green-500' : financialData.growth < 0 ? 'text-red-500' : 'text-gray-500'">
                {{ financialData.growth > 0 ? 'Positive growth' : financialData.growth < 0 ? 'Negative growth' : 'Stable' }}
              </p>
            </div>
            <div class="bg-purple-100 p-3 rounded-full">
              <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
              </svg>
            </div>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Trends Chart Section -->
        <div class="bg-white rounded-2xl shadow-lg p-6">
          <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
            </svg>
            Revenue & Expenses Trend
          </h2>
          <div class="space-y-4">
            <div v-for="month in trends" :key="month.month" class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg">
              <span class="font-medium text-gray-700 w-16">{{ month.month }}</span>
              <div class="flex-1 mx-4">
                <div class="flex justify-between text-sm text-gray-600 mb-1">
                  <span class="flex items-center gap-1">
                    <svg class="w-3 h-3 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                    </svg>
                    Revenue: {{ formatCurrency(month.revenue) }}
                  </span>
                  <span class="flex items-center gap-1">
                    <svg class="w-3 h-3 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" d="M14.707 10.293a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 111.414-1.414L9 12.586V5a1 1 0 012 0v7.586l2.293-2.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                    </svg>
                    Expenses: {{ formatCurrency(month.expenses) }}
                  </span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                  <div class="flex h-2 rounded-full">
                    <div 
                      class="bg-green-500" 
                      :style="{ width: `${(month.revenue / (Math.max(month.revenue, month.expenses) * 1.2)) * 100}%` }"
                    ></div>
                    <div 
                      class="bg-red-500" 
                      :style="{ width: `${(month.expenses / (Math.max(month.revenue, month.expenses) * 1.2)) * 100}%` }"
                    ></div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Budget vs Actual Section -->
        <div class="bg-white rounded-2xl shadow-lg p-6">
          <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
            Budget vs Actual
          </h2>
          <div class="space-y-4">
            <div v-for="item in budgetVsActual" :key="item.category" class="p-3 hover:bg-gray-50 rounded-lg">
              <div class="flex justify-between items-center mb-2">
                <span class="font-medium text-gray-700">{{ item.category }}</span>
                <span :class="['text-sm font-medium flex items-center gap-1', getVarianceColor(item.variance)]">
                  <svg v-if="item.variance >= 0" class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                  </svg>
                  <svg v-else class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M14.707 10.293a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 111.414-1.414L9 12.586V5a1 1 0 012 0v7.586l2.293-2.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                  </svg>
                  {{ formatCurrency(Math.abs(item.variance)) }}
                </span>
              </div>
              <div class="flex justify-between text-sm text-gray-600">
                <span>Budget: {{ formatCurrency(item.planned_amount) }}</span>
                <span>Actual: {{ formatCurrency(item.actual_amount) }}</span>
              </div>
              <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                <div 
                  class="bg-blue-500 h-2 rounded-full" 
                  :style="{ width: `${calculatePercentage(item.actual_amount, item.planned_amount)}%` }"
                ></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Activities -->
      <div class="mt-8 bg-white rounded-2xl shadow-lg p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
          <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
          </svg>
          Recent Financial Activities
        </h2>
        <div class="space-y-3">
          <div v-for="activity in recentActivities" :key="activity.transaction_id" 
               class="flex items-center justify-between p-3 border-b border-gray-100">
            <div class="flex items-center space-x-3">
              <div :class="`p-2 rounded-full ${activity.type === 'income' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'}`">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path v-if="activity.type === 'income'" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1"/>
                  <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
              </div>
              <div>
                <p class="font-medium text-gray-800">{{ activity.description }}</p>
                <p class="text-sm text-gray-500">{{ new Date(activity.date_recorded).toLocaleDateString() }}</p>
              </div>
            </div>
            <div class="text-right">
              <p :class="`font-semibold ${activity.type === 'income' ? 'text-green-600' : 'text-red-600'}`">
                {{ activity.type === 'income' ? '+' : '-' }}{{ formatCurrency(activity.amount) }}
              </p>
              <span :class="`text-xs px-2 py-1 rounded-full ${activity.status === 'Approved' ? 'bg-green-100 text-green-800' : activity.status === 'Pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'}`">
                {{ activity.status }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="mt-8 bg-white rounded-2xl shadow-lg p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
          <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
          </svg>
          Quick Actions
        </h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
          <button class="bg-blue-500 hover:bg-blue-600 text-white py-3 px-4 rounded-xl font-medium transition duration-200 flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Refresh Data
          </button>
          <button class="bg-green-500 hover:bg-green-600 text-white py-3 px-4 rounded-xl font-medium transition duration-200 flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Export Data
          </button>
          <button class="bg-purple-500 hover:bg-purple-600 text-white py-3 px-4 rounded-xl font-medium transition duration-200 flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
            View Analytics
          </button>
          <button class="bg-orange-500 hover:bg-orange-600 text-white py-3 px-4 rounded-xl font-medium transition duration-200 flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
            </svg>
            Manage Budget
          </button>
        </div>
      </div>
    </div>
  </div>
</template>