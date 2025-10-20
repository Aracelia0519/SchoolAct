<script setup>
import { ref, onMounted, computed } from 'vue'

// API Configuration
const API_BASE = 'http://127.0.0.1:8000/api';

// SVG Icons
const AuditIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
</svg>`

const HistoryIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
</svg>`

const FilterIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
</svg>`

const SearchIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
</svg>`

const DownloadIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
</svg>`

const UserIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
</svg>`

const CalendarIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
</svg>`

const CheckIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
</svg>`

const EditIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
</svg>`

// Reactive data
const searchQuery = ref('')
const selectedPeriod = ref('all')
const currentPage = ref(1)
const itemsPerPage = ref(10)
const totalEntries = ref(0)
const loading = ref(false)
const auditEntries = ref([])

// Stats
const dashboardStats = ref({
  total_entries: 0,
  active_users: 0,
  this_month_entries: 0,
  modifications: 0
})

const periodOptions = [
  { value: 'all', label: 'All Time' },
  { value: 'today', label: 'Today' },
  { value: 'week', label: 'This Week' },
  { value: 'month', label: 'This Month' },
  { value: 'quarter', label: 'This Quarter' }
]

const actionTypes = [
  { value: 'all', label: 'All Actions', color: 'gray' },
  { value: 'income', label: 'Income', color: 'green' },
  { value: 'expense', label: 'Expense', color: 'red' }
]

const selectedAction = ref('all')

// Methods
const formatCurrency = (amount) => {
  if (amount === null || amount === undefined) return '-'
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 2
  }).format(amount)
}

const formatDate = (dateString) => {
  if (!dateString) return '-'
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}

const getActionColor = (action) => {
  const actionType = actionTypes.find(a => a.value === action.toLowerCase())
  return actionType ? actionType.color : 'gray'
}

const getActionLabel = (action) => {
  const actionType = actionTypes.find(a => a.value === action.toLowerCase())
  return actionType ? actionType.label : action
}

const fetchAuditEntries = async () => {
  loading.value = true
  try {
    const params = new URLSearchParams({
      search: searchQuery.value,
      period: selectedPeriod.value,
      action: selectedAction.value,
      page: currentPage.value,
      per_page: itemsPerPage.value
    })

    const response = await fetch(`${API_BASE}/accountant-history/entries?${params}`)
    if (!response.ok) throw new Error('Failed to fetch audit entries')
    
    const data = await response.json()
    auditEntries.value = data.entries
    totalEntries.value = data.total
  } catch (error) {
    console.error('Error fetching audit entries:', error)
    alert('Failed to load audit entries')
  } finally {
    loading.value = false
  }
}

const fetchDashboardStats = async () => {
  try {
    const response = await fetch(`${API_BASE}/accountant-history/stats`)
    if (!response.ok) throw new Error('Failed to fetch dashboard stats')
    
    const data = await response.json()
    dashboardStats.value = data
  } catch (error) {
    console.error('Error fetching dashboard stats:', error)
  }
}

const exportAuditLog = async () => {
  try {
    const response = await fetch(`${API_BASE}/accountant-history/export`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      }
    })
    
    if (!response.ok) throw new Error('Failed to export audit log')
    
    const data = await response.json()
    alert(`Export completed! Total entries: ${data.total_entries}`)
    
    // In a real application, you might want to download a file
    console.log('Export data:', data)
  } catch (error) {
    console.error('Error exporting audit log:', error)
    alert('Failed to export audit log')
  }
}

const clearFilters = () => {
  searchQuery.value = ''
  selectedPeriod.value = 'all'
  selectedAction.value = 'all'
  currentPage.value = 1
  fetchAuditEntries()
}

const handleSearch = () => {
  currentPage.value = 1
  fetchAuditEntries()
}

const handlePageChange = (page) => {
  currentPage.value = page
  fetchAuditEntries()
}

// Computed properties
const totalPages = computed(() => {
  return Math.ceil(totalEntries.value / itemsPerPage.value)
})

const paginationRange = computed(() => {
  const current = currentPage.value
  const total = totalPages.value
  const range = []
  
  if (total <= 5) {
    for (let i = 1; i <= total; i++) {
      range.push(i)
    }
  } else {
    if (current <= 3) {
      range.push(1, 2, 3, 4, '...', total)
    } else if (current >= total - 2) {
      range.push(1, '...', total - 3, total - 2, total - 1, total)
    } else {
      range.push(1, '...', current - 1, current, current + 1, '...', total)
    }
  }
  
  return range
})

// Lifecycle
onMounted(() => {
  fetchDashboardStats()
  fetchAuditEntries()
})
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 p-4">
    <div class="max-w-7xl mx-auto">
      <!-- Header -->
      <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-6 gap-4">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 mb-2">Audit Trail & History</h1>
          <p class="text-lg text-gray-600">Private College School - Complete accounting activity log for compliance</p>
        </div>
        <div class="flex items-center space-x-3">
          <button 
            @click="exportAuditLog"
            class="flex items-center space-x-2 bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors duration-200"
          >
            <span v-html="DownloadIcon"></span>
            <span>Export Log</span>
          </button>
        </div>
      </div>

      <!-- Stats Cards -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-blue-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Total Entries</p>
              <p class="text-2xl font-bold text-gray-900">{{ dashboardStats.total_entries.toLocaleString() }}</p>
            </div>
            <div class="text-blue-500" v-html="AuditIcon"></div>
          </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-green-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Active Users</p>
              <p class="text-2xl font-bold text-gray-900">{{ dashboardStats.active_users }}</p>
            </div>
            <div class="text-green-500" v-html="UserIcon"></div>
          </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-purple-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">This Month</p>
              <p class="text-2xl font-bold text-gray-900">{{ dashboardStats.this_month_entries }}</p>
            </div>
            <div class="text-purple-500" v-html="HistoryIcon"></div>
          </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-orange-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-gray-600">Expenses</p>
              <p class="text-2xl font-bold text-gray-900">{{ dashboardStats.modifications }}</p>
            </div>
            <div class="text-orange-500" v-html="EditIcon"></div>
          </div>
        </div>
      </div>

      <!-- Filters and Search -->
      <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
        <div class="flex flex-col lg:flex-row gap-4 items-end">
          <div class="flex-1">
            <label class="block text-sm font-medium text-gray-700 mb-2">Search Entries</label>
            <div class="relative">
              <input 
                v-model="searchQuery"
                @input="handleSearch"
                type="text" 
                placeholder="Search by user, description, or student name..."
                class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              >
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <span v-html="SearchIcon" class="text-gray-400"></span>
              </div>
            </div>
          </div>

          <div class="w-full lg:w-48">
            <label class="block text-sm font-medium text-gray-700 mb-2">Time Period</label>
            <select 
              v-model="selectedPeriod"
              @change="fetchAuditEntries"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
              <option v-for="period in periodOptions" :key="period.value" :value="period.value">
                {{ period.label }}
              </option>
            </select>
          </div>

          <div class="w-full lg:w-48">
            <label class="block text-sm font-medium text-gray-700 mb-2">Action Type</label>
            <select 
              v-model="selectedAction"
              @change="fetchAuditEntries"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
              <option v-for="action in actionTypes" :key="action.value" :value="action.value">
                {{ action.label }}
              </option>
            </select>
          </div>

          <button 
            @click="clearFilters"
            class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors duration-200"
          >
            Clear Filters
          </button>
        </div>
      </div>

      <!-- Audit Table -->
      <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timestamp</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Module</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr 
                v-if="loading"
                class="hover:bg-gray-50 transition-colors duration-150"
              >
                <td colspan="7" class="px-6 py-8 text-center">
                  <div class="flex justify-center items-center">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
                    <span class="ml-2 text-gray-600">Loading audit entries...</span>
                  </div>
                </td>
              </tr>
              <tr 
                v-else-if="auditEntries.length === 0"
                class="hover:bg-gray-50 transition-colors duration-150"
              >
                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                  No audit entries found matching your criteria.
                </td>
              </tr>
              <tr 
                v-for="entry in auditEntries" 
                v-else
                :key="entry.id"
                class="hover:bg-gray-50 transition-colors duration-150"
              >
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">{{ formatDate(entry.timestamp) }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <div class="flex-shrink-0 h-8 w-8 bg-blue-100 rounded-full flex items-center justify-center">
                      <span v-html="UserIcon" class="text-blue-600"></span>
                    </div>
                    <div class="ml-4">
                      <div class="text-sm font-medium text-gray-900">{{ entry.user }}</div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-${getActionColor(entry.action)}-100 text-${getActionColor(entry.action)}-800`">
                    {{ getActionLabel(entry.action) }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">{{ entry.module }}</div>
                </td>
                <td class="px-6 py-4">
                  <div class="text-sm text-gray-900">{{ entry.description }}</div>
                  <div v-if="entry.previousValue || entry.newValue" class="text-xs text-gray-500 mt-1">
                    <span v-if="entry.previousValue">From: {{ entry.previousValue }}</span>
                    <span v-if="entry.newValue"> → To: {{ entry.newValue }}</span>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm font-medium" :class="{
                    'text-green-600': entry.amount > 0,
                    'text-red-600': entry.amount < 0,
                    'text-gray-500': entry.amount === null
                  }">
                    {{ formatCurrency(entry.amount) }}
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                    entry.status === 'completed' || entry.status === 'approved' 
                      ? 'bg-green-100 text-green-800' 
                      : entry.status === 'pending'
                      ? 'bg-yellow-100 text-yellow-800'
                      : 'bg-red-100 text-red-800'
                  }`">
                    {{ entry.status }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div class="bg-white px-6 py-3 border-t border-gray-200">
          <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
              Showing 
              <span class="font-medium">{{ ((currentPage - 1) * itemsPerPage) + 1 }}</span> 
              to 
              <span class="font-medium">{{ Math.min(currentPage * itemsPerPage, totalEntries) }}</span> 
              of 
              <span class="font-medium">{{ totalEntries.toLocaleString() }}</span> 
              entries
            </div>
            <div class="flex space-x-2">
              <button 
                @click="handlePageChange(currentPage - 1)"
                :disabled="currentPage === 1"
                class="px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                Previous
              </button>
              
              <button 
                v-for="page in paginationRange"
                :key="page"
                @click="page !== '...' && handlePageChange(page)"
                :class="[
                  'px-3 py-1 border rounded-md text-sm font-medium',
                  page === currentPage
                    ? 'border-blue-500 bg-blue-50 text-blue-600'
                    : 'border-gray-300 text-gray-700 hover:bg-gray-50',
                  page === '...' ? 'cursor-default' : 'cursor-pointer'
                ]"
                :disabled="page === '...'"
              >
                {{ page }}
              </button>
              
              <button 
                @click="handlePageChange(currentPage + 1)"
                :disabled="currentPage === totalPages"
                class="px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                Next
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Compliance Notice -->
      <div class="mt-6 bg-yellow-50 border border-yellow-200 rounded-xl p-4">
        <div class="flex">
          <div class="flex-shrink-0">
            <span v-html="CheckIcon" class="text-yellow-400"></span>
          </div>
          <div class="ml-3">
            <h3 class="text-sm font-medium text-yellow-800">Compliance Notice</h3>
            <div class="mt-2 text-sm text-yellow-700">
              <p>This audit trail is maintained for regulatory compliance purposes. All entries are immutable and timestamped for integrity.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>