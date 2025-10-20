<script setup>
import { ref, reactive, computed, onMounted } from 'vue'

const API_BASE = 'http://127.0.0.1:8000/api';

// SVG Icons (unchanged)
const icons = {
  dashboard: `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
  </svg>`,
  approve: `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
  </svg>`,
  reject: `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
  </svg>`,
  review: `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
  </svg>`,
  filter: `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.207A1 1 0 013 6.5V4z"></path>
  </svg>`,
  deposit: `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
  </svg>`,
  transfer: `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
  </svg>`,
  withdrawal: `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
  </svg>`,
  account: `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
  </svg>`
}

// Reactive data (unchanged)
const pendingRequests = ref([])
const requestStats = reactive({
  pending: 0,
  approved: 0,
  rejected: 0
})

const selectedRequest = ref(null)
const reviewStatus = ref('')
const remarks = ref('')
const loading = ref(false)
const currentUser = ref(null)

// Computed properties (unchanged)
const pendingRequestsCount = computed(() => pendingRequests.value.length)
const isRequestSelected = computed(() => selectedRequest.value !== null)

const getRequestIcon = (type) => {
  const iconMap = {
    deposit: icons.deposit,
    transfer: icons.transfer,
    withdrawal: icons.withdrawal
  }
  return iconMap[type] || icons.account
}

const getRequestTypeText = (type) => {
  const textMap = {
    deposit: 'Deposit',
    transfer: 'Money Transfer',
    withdrawal: 'Withdrawal'
  }
  return textMap[type] || 'Unknown'
}

const getStatusColor = (status) => {
  const colorMap = {
    pending: 'bg-yellow-100 text-yellow-800',
    approved: 'bg-green-100 text-green-800',
    rejected: 'bg-red-100 text-red-800'
  }
  return colorMap[status] || 'bg-gray-100 text-gray-800'
}

const selectRequest = (request) => {
  selectedRequest.value = request
  reviewStatus.value = ''
  remarks.value = ''
}

// Toastify functions (unchanged)
const showToast = (message, type = 'info') => {
  const toast = document.createElement('div')
  toast.className = `fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-lg text-white font-medium transform transition-all duration-300 ease-in-out ${
    type === 'success' ? 'bg-green-500' :
    type === 'error' ? 'bg-red-500' :
    type === 'warning' ? 'bg-yellow-500' :
    'bg-blue-500'
  }`
  
  toast.textContent = message
  document.body.appendChild(toast)
  
  // Animate in
  setTimeout(() => {
    toast.style.transform = 'translateX(0)'
  }, 10)
  
  // Remove after 3 seconds
  setTimeout(() => {
    toast.style.transform = 'translateX(100%)'
    setTimeout(() => {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast)
      }
    }, 300)
  }, 3000)
}

// Load current user data from localStorage (unchanged)
const loadCurrentUser = () => {
  try {
    const storedUser = localStorage.getItem('user')
    if (storedUser) {
      currentUser.value = JSON.parse(storedUser)
    } else {
      // Fallback to default user if none stored
      currentUser.value = {
        user_id: 1,
        full_name: 'Accounting User',
        email: 'accounting@ncst.edu',
        role: 'accountant'
      }
    }
  } catch (error) {
    console.error('Failed to load user data:', error)
    // Fallback to default user
    currentUser.value = {
      user_id: 1,
      full_name: 'Accounting User',
      email: 'accounting@ncst.edu',
      role: 'accountant'
    }
  }
}

// API Functions
const fetchPendingRequests = async () => {
  try {
    loading.value = true
    const response = await fetch(`${API_BASE}/bank-requests/pending`)
    const data = await response.json()
    
    if (data.success) {
      pendingRequests.value = data.data
    } else {
      console.error('Failed to fetch pending requests:', data.message)
      showToast('Failed to load pending requests', 'error')
    }
  } catch (error) {
    console.error('Error fetching pending requests:', error)
    showToast('Failed to load pending requests', 'error')
  } finally {
    loading.value = false
  }
}

const fetchRequestStats = async () => {
  try {
    const response = await fetch(`${API_BASE}/bank-requests/stats`)
    const data = await response.json()
    
    if (data.success) {
      Object.assign(requestStats, data.data)
    }
  } catch (error) {
    console.error('Error fetching request stats:', error)
  }
}

const approveRequest = async () => {
  if (!selectedRequest.value) {
    showToast('No request selected for approval', 'warning')
    return
  }

  if (!currentUser.value) {
    showToast('User information not available', 'error')
    return
  }

  try {
    loading.value = true
    const response = await fetch(`${API_BASE}/bank-requests/approve`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        id: selectedRequest.value.id,
        type: selectedRequest.value.type,
        remarks: remarks.value,
        approved_by: currentUser.value.user_id
      })
    })
    
    const data = await response.json()
    
    if (data.success) {
      showToast('Request approved successfully!', 'success')
      resetReviewForm()
      // Refresh data
      await fetchPendingRequests()
      await fetchRequestStats()
    } else {
      showToast(data.message || 'Failed to approve request', 'error')
    }
  } catch (error) {
    console.error('Error approving request:', error)
    showToast('Failed to approve request', 'error')
  } finally {
    loading.value = false
  }
}

const rejectRequest = async () => {
  if (!selectedRequest.value) {
    showToast('No request selected for rejection', 'warning')
    return
  }

  if (!currentUser.value) {
    showToast('User information not available', 'error')
    return
  }

  try {
    loading.value = true
    const response = await fetch(`${API_BASE}/bank-requests/reject`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        id: selectedRequest.value.id,
        type: selectedRequest.value.type,
        remarks: remarks.value,
        approved_by: currentUser.value.user_id
      })
    })
    
    const data = await response.json()
    
    if (data.success) {
      showToast('Request rejected successfully!', 'success')
      resetReviewForm()
      // Refresh data
      await fetchPendingRequests()
      await fetchRequestStats()
    } else {
      showToast(data.message || 'Failed to reject request', 'error')
    }
  } catch (error) {
    console.error('Error rejecting request:', error)
    showToast('Failed to reject request', 'error')
  } finally {
    loading.value = false
  }
}

const resetReviewForm = () => {
  selectedRequest.value = null
  reviewStatus.value = ''
  remarks.value = ''
}

const formatCurrency = (amount) => {
  if (!amount) return '-'
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD'
  }).format(amount)
}

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

// Initialize (unchanged)
onMounted(async () => {
  loadCurrentUser()
  await fetchPendingRequests()
  await fetchRequestStats()
})
</script>

<template>
  <div class="h-screen bg-gradient-to-br from-blue-50 to-indigo-100 p-6 flex flex-col">
    <!-- Header (unchanged) -->
    <div class="flex-shrink-0">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">Bank Request Dashboard</h1>
          <p class="text-gray-600">Manage and approve banking transactions</p>
          <p v-if="currentUser" class="text-sm text-gray-500 mt-1">
            Logged in as: <span class="font-medium">{{ currentUser.full_name }}</span> 
            (User ID: {{ currentUser.user_id }})
          </p>
        </div>
        <div class="flex items-center space-x-4">
          <div class="bg-white rounded-lg p-3 shadow-sm">
            <div class="flex items-center space-x-2 text-green-600">
              <span v-html="icons.dashboard"></span>
              <span class="font-semibold">Live Dashboard</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Stats Cards (unchanged) -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-yellow-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-600">Pending Requests</p>
              <p class="text-xl font-bold text-gray-900">{{ requestStats.pending }}</p>
            </div>
            <div class="text-yellow-500" v-html="icons.dashboard"></div>
          </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-green-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-600">Approved This Month</p>
              <p class="text-xl font-bold text-gray-900">{{ requestStats.approved }}</p>
            </div>
            <div class="text-green-500" v-html="icons.approve"></div>
          </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-red-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-600">Rejected This Month</p>
              <p class="text-xl font-bold text-gray-900">{{ requestStats.rejected }}</p>
            </div>
            <div class="text-red-500" v-html="icons.reject"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content Area -->
    <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-3 gap-4">
      <!-- Request Review Section -->
      <div class="lg:col-span-1 flex flex-col space-y-4">
        <!-- Request Review Section -->
        <div class="bg-gradient-to-br from-purple-50 to-indigo-100 rounded-xl shadow-lg p-4 flex flex-col border-2 border-purple-200">
          <div class="flex items-center space-x-2 mb-4">
            <div class="text-purple-600" v-html="icons.review"></div>
            <h2 class="text-lg font-bold text-gray-900">Request Review</h2>
          </div>
          
          <!-- Selected Request Details (unchanged) -->
          <div v-if="isRequestSelected" class="bg-white p-4 rounded-lg mb-4 border border-purple-200 shadow-sm">
            <h3 class="font-semibold text-gray-800 mb-2 flex items-center">
              <span class="w-2 h-2 bg-purple-500 rounded-full mr-2"></span>
              Selected Request:
            </h3>
            <div class="space-y-2 text-sm">
            
              <div class="flex justify-between">
                <span class="text-gray-600">Type:</span>
                <span class="font-medium text-blue-600">{{ getRequestTypeText(selectedRequest.type) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Amount:</span>
                <span class="font-medium text-green-600">{{ formatCurrency(selectedRequest.amount) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Description:</span>
                <span class="font-medium">{{ selectedRequest.description }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Date:</span>
                <span class="font-medium">{{ formatDate(selectedRequest.created_at) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Status:</span>
                <span class="font-medium text-yellow-600 capitalize">{{ selectedRequest.status }}</span>
              </div>
            </div>
          </div>

          <!-- Empty State (unchanged) -->
          <div v-else class="bg-white/80 p-6 rounded-lg mb-4 border-2 border-dashed border-purple-300 text-center">
            <div class="text-purple-400 mb-3 mx-auto w-12 h-12" v-html="icons.review"></div>
            <p class="text-gray-600 text-sm font-medium">No Request Selected</p>
            <p class="text-xs text-gray-500 mt-1">Click on a pending request from the list to review</p>
          </div>

          <!-- Review Form -->
          <div class="space-y-4">
            <!-- Remarks -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Remarks (Optional)</label>
              <textarea v-model="remarks"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent text-sm transition-all duration-200 hover:border-purple-300"
                rows="3"
                placeholder="Add remarks for approval or rejection (optional)..."
                :disabled="!isRequestSelected"></textarea>
            </div>

            <!-- Action Buttons -->
            <div class="flex space-x-3">
              <button type="button" @click="resetReviewForm"
                class="flex-1 bg-gradient-to-r from-gray-400 to-gray-500 text-white py-2 px-4 rounded-lg font-semibold hover:from-gray-500 hover:to-gray-600 transition-all transform hover:scale-105 shadow-md text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="!isRequestSelected">
                Cancel
              </button>
              <button type="button" @click="rejectRequest"
                class="flex-1 bg-gradient-to-r from-red-500 to-red-600 text-white py-2 px-4 rounded-lg font-semibold hover:from-red-600 hover:to-red-700 transition-all transform hover:scale-105 shadow-md text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="!isRequestSelected || loading">
                <span v-if="loading" class="flex items-center justify-center">
                  <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  Processing...
                </span>
                <span v-else class="flex items-center justify-center">
                  <span v-html="icons.reject" class="mr-2"></span>
                  Reject
                </span>
              </button>
              <button type="button" @click="approveRequest"
                class="flex-1 bg-gradient-to-r from-green-500 to-green-600 text-white py-2 px-4 rounded-lg font-semibold hover:from-green-600 hover:to-green-700 transition-all transform hover:scale-105 shadow-md text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="!isRequestSelected || loading">
                <span v-if="loading" class="flex items-center justify-center">
                  <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  Processing...
                </span>
                <span v-else class="flex items-center justify-center">
                  <span v-html="icons.approve" class="mr-2"></span>
                  Approve
                </span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Pending Requests List -->
      <div class="lg:col-span-2 flex flex-col">
        <div class="bg-white rounded-xl shadow-lg p-4 flex-1 flex flex-col min-h-0">
          <div class="flex items-center justify-between mb-4">
            <div class="flex items-center space-x-2">
              <div class="text-yellow-600" v-html="icons.filter"></div>
              <h2 class="text-lg font-bold text-gray-900">Pending Requests</h2>
              <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full text-xs font-medium">
                {{ pendingRequestsCount }} requests
              </span>
            </div>
            <button @click="fetchPendingRequests"
              class="bg-gradient-to-r from-blue-500 to-blue-600 text-white px-4 py-2 rounded-lg font-semibold hover:from-blue-600 hover:to-blue-700 transition-all transform hover:scale-105 shadow-md text-sm flex items-center space-x-2">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
              </svg>
              <span>Refresh</span>
            </button>
          </div>

          <!-- Loading State -->
          <div v-if="loading" class="flex-1 flex items-center justify-center">
            <div class="text-center">
              <svg class="animate-spin h-8 w-8 text-blue-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              <p class="text-gray-600 text-sm">Loading requests...</p>
            </div>
          </div>

          <!-- Empty State -->
          <div v-else-if="pendingRequestsCount === 0" class="flex-1 flex items-center justify-center">
            <div class="text-center">
              <div class="text-gray-400 mb-3 mx-auto w-12 h-12" v-html="icons.dashboard"></div>
              <p class="text-gray-600 text-sm font-medium">No Pending Requests</p>
              <p class="text-xs text-gray-500 mt-1">All requests have been processed</p>
            </div>
          </div>

          <!-- Requests List -->
          <div v-else class="flex-1 overflow-y-auto space-y-3 pr-2">
            <div v-for="request in pendingRequests" :key="`${request.type}-${request.id}`"
              @click="selectRequest(request)"
              class="bg-gradient-to-r from-white to-gray-50 border-2 border-gray-200 rounded-xl p-4 cursor-pointer transition-all duration-200 hover:border-purple-400 hover:shadow-md transform"
              :class="{ 'border-purple-400 bg-purple-50 shadow-md': selectedRequest?.id === request.id && selectedRequest?.type === request.type }">
              <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                  <div class="text-blue-600" v-html="getRequestIcon(request.type)"></div>
                  <div>
                    <h3 class="font-semibold text-gray-900 text-sm">{{ getRequestTypeText(request.type) }}</h3>
                    <p class="text-xs text-gray-600">{{ request.description }}</p>
                  </div>
                </div>
                <div class="text-right">
                  <p class="font-bold text-green-600 text-sm">{{ formatCurrency(request.amount) }}</p>
                  <p class="text-xs text-gray-500">{{ formatDate(request.created_at) }}</p>
                </div>
              </div>
              <div class="mt-2 flex items-center justify-between">
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                  Pending Review
                </span>
                <span class="text-xs text-gray-500">Click to review</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Custom scrollbar */
::-webkit-scrollbar {
  width: 6px;
}

::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 3px;
}

::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 3px;
}

::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
</style>