<script setup>
import { ref, computed, onMounted } from 'vue'
import Toastify from 'toastify-js'
import "toastify-js/src/toastify.css"

const showToast = (message, type = 'info') => {
  Toastify({
    text: message,
    duration: 3000,
    gravity: 'top',
    position: 'right',
    style: {
      background:
        type === 'success'
          ? 'linear-gradient(to right, #22c55e, #16a34a)' // green
          : type === 'error'
          ? 'linear-gradient(to right, #ef4444, #b91c1c)' // red
          : type === 'warning'
          ? 'linear-gradient(to right, #facc15, #ca8a04)' // yellow
          : 'linear-gradient(to right, #3b82f6, #1d4ed8)', // blue
    },
  }).showToast()
}


const API_BASE = 'http://127.0.0.1:8000/api';

// SVG Icons
const icons = {
  income: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
  </svg>`,
  expense: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
  </svg>`,
  treasury: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1" />
  </svg>`,
  dashboard: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
  </svg>`,
  add: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
  </svg>`,
  filter: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
  </svg>`,
  review: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
  </svg>`
}

// Form data for new transaction
const transactionType = ref('income')
const amount = ref('')
const description = ref('')
const date = ref(new Date().toISOString().split('T')[0])
const category = ref('')
const isTreasury = ref(false)
const treasuryReference = ref('')

// Transaction review data
const selectedTransaction = ref(null)
const reviewStatus = ref('')
const remarks = ref('')

const categories = ref([])
const transactions = ref([])
const stats = ref({
  total_income: 0,
  total_expenses: 0,
  net_balance: 0
})
const loading = ref(false)

// Computed properties - Now using stats from API instead of client-side calculation
const totalIncome = computed(() => stats.value.total_income || 0)
const totalExpenses = computed(() => stats.value.total_expenses || 0)
const netBalance = computed(() => stats.value.net_balance || 0)

// Filter transactions to show only pending ones
const pendingTransactions = computed(() => {
  return transactions.value.filter(t => t.status === 'Pending')
})

// Check if a transaction is selected for review
const isTransactionSelected = computed(() => {
  return selectedTransaction.value !== null
})

// API Functions
const fetchCategories = async () => {
  try {
    const response = await fetch(`${API_BASE}/record-transaction/categories`)
    if (!response.ok) throw new Error('Failed to fetch categories')
    
    const data = await response.json()
    if (data.success) {
      categories.value = data.categories
    }
  } catch (error) {
    console.error('Error fetching categories:', error)
    showToast('Failed to load categories', 'error')
  }
}

const fetchTransactions = async () => {
  try {
    loading.value = true
    const response = await fetch(`${API_BASE}/record-transaction/transactions`)
    if (!response.ok) throw new Error('Failed to fetch transactions')
    
    const data = await response.json()
    if (data.success) {
      transactions.value = data.transactions
    }
  } catch (error) {
    console.error('Error fetching transactions:', error)
    showToast('Failed to load transactions', 'error')

  } finally {
    loading.value = false
  }
}

const fetchStats = async () => {
  try {
    const response = await fetch(`${API_BASE}/record-transaction/stats`)
    if (!response.ok) throw new Error('Failed to fetch stats')
    
    const data = await response.json()
    if (data.success) {
      stats.value = data.stats
    }
  } catch (error) {
    console.error('Error fetching stats:', error)
  }
}

const fetchTransactionDetails = async (transactionId) => {
  try {
    const response = await fetch(`${API_BASE}/record-transaction/transaction/${transactionId}`)
    if (!response.ok) throw new Error('Failed to fetch transaction details')
    
    const data = await response.json()
    if (data.success) {
      selectedTransaction.value = data.transaction
      reviewStatus.value = data.transaction.status
      remarks.value = data.transaction.remarks || ''
    }
  } catch (error) {
    console.error('Error fetching transaction details:', error)
    showToast('Failed to load transaction details', 'error')

  }
}

const addTransaction = async () => {
  if (!amount.value || !description.value || !category.value) {
    showToast('Please fill in all required fields', 'warning')

    return
  }

  try {
    const response = await fetch(`${API_BASE}/record-transaction/add`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        type: transactionType.value,
        amount: parseFloat(amount.value),
        description: description.value,
        category: category.value,
        date: date.value,
        is_treasury: isTreasury.value,
        treasury_reference: treasuryReference.value
      })
    })

    const data = await response.json()
    
    if (!response.ok) {
      throw new Error(data.message || 'Failed to add transaction')
    }

    if (data.success) {
      showToast('Transaction recorded successfully!', 'success')

      
      // Reset form
      resetForm()
      
      // Refresh transactions list and stats
      fetchTransactions()
      fetchStats()
    } else {
      showToast(data.message || 'Failed to record transaction', 'error')

    }
  } catch (error) {
    console.error('Error adding transaction:', error)
    showToast('Failed to record transaction: ' + error.message, 'error')

  }
}

const updateTransactionStatus = async () => {
  if (!reviewStatus.value) {
    showToast('Please select a status (Approved or Rejected)', 'warning')

    return
  }

  if (!selectedTransaction.value) {
    showToast('No transaction selected for review', 'warning')

    return
  }

  try {
    const response = await fetch(`${API_BASE}/record-transaction/update-status/${selectedTransaction.value.transaction_id}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        status: reviewStatus.value,
        remarks: remarks.value
      })
    })

    const data = await response.json()
    
    if (!response.ok) {
      throw new Error(data.message || 'Failed to update transaction status')
    }

    if (data.success) {
      showToast('Transaction status updated successfully!', 'success')

      
      // Reset review form
      resetReviewForm()
      
      // Refresh transactions list and stats
      fetchTransactions()
      fetchStats()
    } else {
      showToast(data.message || 'Failed to update transaction status', 'error')

    }
  } catch (error) {
    console.error('Error updating transaction status:', error)
    showToast('Failed to update transaction status: ' + error.message, 'error')

  }
}

const resetForm = () => {
  amount.value = ''
  description.value = ''
  category.value = ''
  isTreasury.value = false
  treasuryReference.value = ''
}

const resetReviewForm = () => {
  selectedTransaction.value = null
  reviewStatus.value = ''
  remarks.value = ''
}

const selectTransaction = async (transaction) => {
  await fetchTransactionDetails(transaction.transaction_id)
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'PHP'
  }).format(amount)
}

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

// Initialize
onMounted(() => {
  fetchCategories()
  fetchTransactions()
  fetchStats()
})
</script>

<template>
  <div class="h-screen bg-gradient-to-br from-blue-50 to-indigo-100 p-6 flex flex-col">
    <!-- Header -->
    <div class="flex-shrink-0">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">College Accounting System</h1>
          <p class="text-gray-600">Private College School Financial Management</p>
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

      <!-- Stats Cards -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-green-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-600">Total Income</p>
              <p class="text-xl font-bold text-gray-900">{{ formatCurrency(totalIncome) }}</p>
            </div>
            <div class="text-green-500" v-html="icons.income"></div>
          </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-red-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-600">Total Expenses</p>
              <p class="text-xl font-bold text-gray-900">{{ formatCurrency(totalExpenses) }}</p>
            </div>
            <div class="text-red-500" v-html="icons.expense"></div>
          </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg p-4 border-l-4 border-blue-500">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-600">Net Balance</p>
              <p class="text-xl font-bold" :class="netBalance >= 0 ? 'text-green-600' : 'text-red-600'">
                {{ formatCurrency(netBalance) }}
              </p>
            </div>
            <div class="text-blue-500" v-html="icons.treasury"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content Area -->
    <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-3 gap-4">
      <!-- Transaction Form & Review Section -->
      <div class="lg:col-span-1 flex flex-col space-y-4">

        <!-- Transaction Review Section - Always Visible -->
        <div class="bg-gradient-to-br from-purple-50 to-indigo-100 rounded-xl shadow-lg p-4 flex flex-col border-2 border-purple-200">
          <div class="flex items-center space-x-2 mb-4">
            <div class="text-purple-600" v-html="icons.review"></div>
            <h2 class="text-lg font-bold text-gray-900">Transaction Review</h2>
          </div>
          
          <!-- Selected Transaction Details -->
          <div v-if="isTransactionSelected" class="bg-white p-4 rounded-lg mb-4 border border-purple-200 shadow-sm">
            <h3 class="font-semibold text-gray-800 mb-2 flex items-center">
              <span class="w-2 h-2 bg-purple-500 rounded-full mr-2"></span>
              Selected Transaction:
            </h3>
            <div class="space-y-2 text-sm">
              <div class="flex justify-between">
                <span class="text-gray-600">ID:</span>
                <span class="font-medium text-purple-700">{{ selectedTransaction.transaction_id }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Type:</span>
                <span class="font-medium capitalize" :class="selectedTransaction.type === 'income' ? 'text-green-600' : 'text-red-600'">
                  {{ selectedTransaction.type }}
                </span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Amount:</span>
                <span :class="selectedTransaction.type === 'income' ? 'text-green-600' : 'text-red-600'" class="font-medium">
                  {{ formatCurrency(selectedTransaction.amount) }}
                </span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Description:</span>
                <span class="font-medium text-right">{{ selectedTransaction.description }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Date:</span>
                <span class="font-medium">{{ formatDate(selectedTransaction.date_recorded) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600">Current Status:</span>
                <span class="font-medium" :class="{
                  'text-yellow-600': selectedTransaction.status === 'Pending',
                  'text-green-600': selectedTransaction.status === 'Approved',
                  'text-red-600': selectedTransaction.status === 'Rejected'
                }">
                  {{ selectedTransaction.status }}
                </span>
              </div>
            </div>
          </div>

          <!-- Empty State -->
          <div v-else class="bg-white/80 p-6 rounded-lg mb-4 border-2 border-dashed border-purple-300 text-center">
            <div class="text-purple-400 mb-3 mx-auto w-12 h-12" v-html="icons.review"></div>
            <p class="text-gray-600 text-sm font-medium">No Transaction Selected</p>
            <p class="text-xs text-gray-500 mt-1">Click on a pending transaction from the list to review</p>
          </div>

          <!-- Review Form -->
          <form @submit.prevent="updateTransactionStatus" class="space-y-4">
            <!-- Status Selection -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Update Status</label>
              <div class="grid grid-cols-2 gap-3">
                <label class="flex items-center space-x-2 p-3 border-2 rounded-lg cursor-pointer transition-all duration-200 hover:scale-105"
                  :class="reviewStatus === 'Approved' 
                    ? 'bg-gradient-to-r from-green-100 to-emerald-100 border-green-500 text-green-700 shadow-md' 
                    : 'bg-white border-gray-300 text-gray-700 hover:border-green-300'">
                  <input type="radio" v-model="reviewStatus" value="Approved" class="hidden">
                  <div class="w-4 h-4 rounded-full border-2 flex items-center justify-center transition-all"
                    :class="reviewStatus === 'Approved' ? 'border-green-500 bg-green-500 shadow-inner' : 'border-gray-400'">
                    <div v-if="reviewStatus === 'Approved'" class="w-2 h-2 rounded-full bg-white"></div>
                  </div>
                  <span class="font-medium">Approved</span>
                </label>
                <label class="flex items-center space-x-2 p-3 border-2 rounded-lg cursor-pointer transition-all duration-200 hover:scale-105"
                  :class="reviewStatus === 'Rejected' 
                    ? 'bg-gradient-to-r from-red-100 to-pink-100 border-red-500 text-red-700 shadow-md' 
                    : 'bg-white border-gray-300 text-gray-700 hover:border-red-300'">
                  <input type="radio" v-model="reviewStatus" value="Rejected" class="hidden">
                  <div class="w-4 h-4 rounded-full border-2 flex items-center justify-center transition-all"
                    :class="reviewStatus === 'Rejected' ? 'border-red-500 bg-red-500 shadow-inner' : 'border-gray-400'">
                    <div v-if="reviewStatus === 'Rejected'" class="w-2 h-2 rounded-full bg-white"></div>
                  </div>
                  <span class="font-medium">Rejected</span>
                </label>
              </div>
            </div>

            <!-- Remarks -->
            

            <!-- Action Buttons -->
            <div class="flex space-x-3">
              <button type="button" @click="resetReviewForm"
                class="flex-1 bg-gradient-to-r from-gray-400 to-gray-500 text-white py-2 px-4 rounded-lg font-semibold hover:from-gray-500 hover:to-gray-600 transition-all transform hover:scale-105 shadow-md text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="!isTransactionSelected">
                Clear
              </button>
              <button type="submit"
                class="flex-1 bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-2 px-4 rounded-lg font-semibold hover:from-purple-700 hover:to-indigo-700 transition-all transform hover:scale-105 shadow-lg text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="!isTransactionSelected || !reviewStatus">
                Update Transaction
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Transactions List -->
      <div class="lg:col-span-2 flex flex-col">
        <div class="bg-white rounded-xl shadow-lg p-4 flex flex-col h-full">
          <div class="flex items-center justify-between mb-4 flex-shrink-0">
            <h2 class="text-lg font-bold text-gray-900 flex items-center space-x-2">
              <span v-html="icons.filter"></span>
              <span>Pending Transactions</span>
              <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full text-xs font-medium">
                {{ pendingTransactions.length }} pending
              </span>
            </h2>
            <div class="flex items-center space-x-2">
              <button @click="fetchTransactions" 
                class="bg-gradient-to-r from-blue-500 to-purple-500 text-white px-3 py-1 rounded-lg text-sm hover:from-blue-600 hover:to-purple-600 transition-all transform hover:scale-105 shadow-md">
                Refresh
              </button>
              <span class="bg-gray-100 text-gray-600 px-2 py-1 rounded-full text-xs font-medium">
                {{ transactions.length }} total records
              </span>
            </div>
          </div>

          <div class="flex-1 overflow-y-auto">
            <div v-if="loading" class="text-center py-8">
              <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-purple-600"></div>
              <p class="text-gray-500 mt-2">Loading transactions...</p>
            </div>
            
            <div v-else class="space-y-3">
              <div v-for="transaction in pendingTransactions" :key="transaction.transaction_id"
                @click="selectTransaction(transaction)"
                :class="[
                  'border-2 rounded-lg p-3 hover:shadow-lg transition-all duration-200 cursor-pointer transform',
                  selectedTransaction && selectedTransaction.transaction_id === transaction.transaction_id
                    ? 'ring-2 ring-purple-500 bg-gradient-to-r from-purple-50 to-blue-50 border-purple-300 shadow-md'
                    : 'border-yellow-200 bg-gradient-to-r from-yellow-50 to-amber-50 hover:border-yellow-300'
                ]">
                <div class="flex items-center justify-between">
                  <div class="flex items-center space-x-3">
                    <div :class="transaction.type === 'income' 
                      ? 'bg-gradient-to-br from-green-100 to-emerald-100 text-green-600 shadow-sm' 
                      : 'bg-gradient-to-br from-red-100 to-pink-100 text-red-600 shadow-sm'"
                      class="p-2 rounded-lg">
                      <span v-html="transaction.type === 'income' ? icons.income : icons.expense"></span>
                    </div>
                    <div class="min-w-0 flex-1">
                      <p class="font-semibold text-gray-900 text-sm truncate">{{ transaction.description }}</p>
                      <div class="flex flex-wrap items-center gap-2 text-xs text-gray-600 mt-1">
                        <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded capitalize font-medium shadow-sm">
                          {{ transaction.status }}
                        </span>
                        <span class="bg-blue-50 text-blue-600 px-2 py-1 rounded font-medium">
                          {{ formatDate(transaction.date_recorded) }}
                        </span>
                        <span v-if="transaction.recorded_by" class="bg-green-50 text-green-600 px-2 py-1 rounded font-medium">
                          By: {{ transaction.recorded_by }}
                        </span>
                      </div>
                    </div>
                  </div>
                  <div class="text-right ml-3">
                    <p :class="transaction.type === 'income' 
                      ? 'text-green-600' 
                      : 'text-red-600'" 
                      class="font-bold text-base">
                      {{ transaction.type === 'income' ? '+' : '-' }}{{ formatCurrency(transaction.amount) }}
                    </p>
                    <p class="text-xs text-gray-500 capitalize font-medium">{{ transaction.type }}</p>
                  </div>
                </div>
              </div>
            </div>

            <div v-if="!loading && pendingTransactions.length === 0" class="text-center py-8">
              <div class="text-green-400 mb-3 mx-auto w-16 h-16" v-html="icons.dashboard"></div>
              <p class="text-gray-500 text-sm font-medium">No pending transactions</p>
              <p class="text-xs text-gray-400 mt-1">All transactions have been reviewed</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>