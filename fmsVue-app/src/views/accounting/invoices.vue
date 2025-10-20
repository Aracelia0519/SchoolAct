<script setup>
import { ref, computed, onMounted } from 'vue'

import Toastify from 'toastify-js'
import 'toastify-js/src/toastify.css'

const toast = (message, type = 'info') => {
  const bgColors = {
    success: 'linear-gradient(to right, #00b09b, #96c93d)',
    error: 'linear-gradient(to right, #e74c3c, #c0392b)',
    info: 'linear-gradient(to right, #3498db, #2980b9)',
    warning: 'linear-gradient(to right, #f39c12, #e67e22)',
  }

  Toastify({
    text: message,
    duration: 3000,
    close: true,
    gravity: 'top',
    position: 'right',
    stopOnFocus: true,
    style: {
      background: bgColors[type],
      borderRadius: '8px',
      boxShadow: '0 2px 8px rgba(0,0,0,0.15)',
    },
  }).showToast()
}


// SVG Icons (inline to avoid CDN)
const icons = {
  invoice: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
  </svg>`,
  receipt: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5 6h.01M9 10h.01M12 2a10 10 0 100 20 10 10 0 000-20z" />
  </svg>`,
  dollar: `<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v1m0 6v1m0-1v1" />
  </svg>`,
  plus: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
  </svg>`,
  search: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
  </svg>`,
  filter: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
  </svg>`,
  download: `<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
  </svg>`,
  eye: `<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
  </svg>`,
  edit: `<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
  </svg>`,
  trash: `<svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
  </svg>`,
  calendar: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
  </svg>`,
  user: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
  </svg>`,
  mail: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
  </svg>`,
  document: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
  </svg>`,
  clock: `<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
  </svg>`
}

const API_BASE = 'http://127.0.0.1:8000/api';

// Reactive data
const invoices = ref([])
const budgets = ref([])
// In your Vue component, update the stats ref:
const stats = ref({
  totalInvoices: 0,
  paidInvoices: 0,
  sentInvoices: 0,
  draftInvoices: 0,
  overdueInvoices: 0,
  pendingInvoices: 0, // Add this line
  totalAmount: 0,
  paidAmount: 0
})

const searchQuery = ref('')
const statusFilter = ref('all')
const activeTab = ref('overview')
const isLoading = ref(false)
const selectedInvoice = ref(null)
const showInvoiceModal = ref(false)
const showCreateInvoiceModal = ref(false)
const isSubmitting = ref(false)

// Invoice form
const invoiceForm = ref({
  recipient_name: '',
  recipient_address: '',
  recipient_email: '',
  description: '',
  quantity: 1,
  price_per_unit: 0,
  amount: 0,
  category: '',
  budget_id: '',
  invoice_date: new Date().toISOString().split('T')[0],
  due_date: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
  notes: ''
})

// Computed properties
const filteredInvoices = computed(() => {
  return invoices.value.filter(invoice => {
    const matchesSearch = invoice.recipient.toLowerCase().includes(searchQuery.value.toLowerCase()) || 
                         invoice.id.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                         invoice.description.toLowerCase().includes(searchQuery.value.toLowerCase())
    const matchesFilter = statusFilter.value === 'all' || invoice.status === statusFilter.value
    return matchesSearch && matchesFilter
  })
})

const revenueProgress = computed(() => {
  if (stats.value.totalAmount === 0) return 0
  return (stats.value.paidAmount / stats.value.totalAmount) * 100
})

// Budget balances computed property
const budgetBalances = computed(() => {
  const balances = {};
  budgets.value.forEach(budget => {
    balances[budget.budget_id] = {
      planned: parseFloat(budget.planned_amount),
      used: parseFloat(budget.actual_amount || 0),
      available: parseFloat(budget.available_balance || budget.planned_amount)
    };
  });
  return balances;
});

// Methods
const getStatusColor = (status) => {
  const colors = {
    paid: 'bg-emerald-100 text-emerald-800 border-emerald-200',
    sent: 'bg-blue-100 text-blue-800 border-blue-200',
    draft: 'bg-amber-100 text-amber-800 border-amber-200',
    overdue: 'bg-rose-100 text-rose-800 border-rose-200',
    cancelled: 'bg-gray-100 text-gray-800 border-gray-200'
  }
  return colors[status] || 'bg-gray-100 text-gray-800 border-gray-200'
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'PHP' }).format(amount)
}

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

// Calculate amount automatically
const calculateAmount = () => {
  invoiceForm.value.amount = invoiceForm.value.quantity * invoiceForm.value.price_per_unit;
  
  // Check if budget is selected and validate amount
  if (invoiceForm.value.budget_id) {
    const budgetBalance = budgetBalances.value[invoiceForm.value.budget_id];
    if (budgetBalance && invoiceForm.value.amount > budgetBalance.available) {
      toast(`Warning: Amount exceeds available budget balance (${formatCurrency(budgetBalance.available)})`, 'warning');
    }
  }
}

// API Functions
const fetchInvoices = async () => {
  try {
    isLoading.value = true
    console.log('Fetching invoices from API...')
    
    const response = await fetch(`${API_BASE}/invoices`)
    const data = await response.json()
    
    console.log('API Response:', data)
    
    if (!response.ok) {
      throw new Error(data.message || `HTTP error! status: ${response.status}`)
    }
    
    if (data.success) {
      invoices.value = data.data
      console.log(`Successfully loaded ${data.data.length} invoices`)
    } else {
      throw new Error(data.message || 'Failed to load invoices')
    }
  } catch (error) {
    console.error('Error fetching invoices:', error)
    toast('Error loading invoices: ' + error.message, 'error')

  } finally {
    isLoading.value = false
  }
}

const fetchInvoiceStats = async () => {
  try {
    console.log('Fetching invoice stats from API...')
    
    const response = await fetch(`${API_BASE}/invoices/stats`)
    const data = await response.json()
    
    console.log('Stats Response:', data)
    
    if (!response.ok) {
      throw new Error(data.message || `HTTP error! status: ${response.status}`)
    }
    
    if (data.success) {
      stats.value = data.data
    } else {
      throw new Error(data.message || 'Failed to load stats')
    }
  } catch (error) {
    console.error('Error fetching invoice stats:', error)
  }
}

const fetchBudgets = async () => {
  try {
    const response = await fetch(`${API_BASE}/invoices/budgets`)
    const data = await response.json()
    
    if (!response.ok) {
      throw new Error(data.message || `HTTP error! status: ${response.status}`)
    }
    
    if (data.success) {
      budgets.value = data.data
    } else {
      throw new Error(data.message || 'Failed to load budgets')
    }
  } catch (error) {
    console.error('Error fetching budgets:', error)
  }
}

const fetchInvoiceDetails = async (invoiceId) => {
  try {
    console.log('Fetching invoice details for:', invoiceId)
    
    const response = await fetch(`${API_BASE}/invoices/${invoiceId}`)
    const data = await response.json()
    
    if (!response.ok) {
      throw new Error(data.message || `HTTP error! status: ${response.status}`)
    }
    
    if (data.success) {
      selectedInvoice.value = data.data
      showInvoiceModal.value = true
    } else {
      throw new Error(data.message || 'Failed to load invoice details')
    }
  } catch (error) {
    console.error('Error fetching invoice details:', error)
    toast('Failed to load invoice details: ' + error.message, 'error')

  }
}

const createInvoice = async () => {
  try {
    isSubmitting.value = true

    // Check budget balance before submitting
    if (invoiceForm.value.budget_id) {
      const budgetBalance = budgetBalances.value[invoiceForm.value.budget_id];
      if (budgetBalance && invoiceForm.value.amount > budgetBalance.available) {
        toast('Cannot create invoice: Amount exceeds available budget balance', 'error');
        return;
      }
    }

    const response = await fetch(`${API_BASE}/invoices/create`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(invoiceForm.value)
    })
    
    const data = await response.json()
    
    if (!response.ok) {
      throw new Error(data.message || `HTTP error! status: ${response.status}`)
    }
    
    if (data.success) {
      toast('Invoice created successfully!', 'success')

      showCreateInvoiceModal.value = false
      resetInvoiceForm()
      // Refresh the invoices list
      fetchInvoices()
      fetchInvoiceStats()
      fetchBudgets() // Refresh budgets to get updated balances
    } else {
      throw new Error(data.message || 'Failed to create invoice')
    }
  } catch (error) {
    console.error('Error creating invoice:', error)
    toast('Failed to create invoice: ' + error.message, 'error')

  } finally {
    isSubmitting.value = false
  }
}

const updateInvoiceStatus = async (invoiceId, status) => {
  try {
    const response = await fetch(`${API_BASE}/invoices/${invoiceId}/status`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ status })
    })
    
    const data = await response.json()
    
    if (!response.ok) {
      throw new Error(data.message || `HTTP error! status: ${response.status}`)
    }
    
    if (data.success) {
      toast('Invoice status updated successfully!', 'success')

      fetchInvoices()
      fetchInvoiceStats()
    } else {
      throw new Error(data.message || 'Failed to update invoice status')
    }
  } catch (error) {
    console.error('Error updating invoice status:', error)
    toast('Failed to update invoice status: ' + error.message, 'error')

  }
}

const deleteInvoice = async (invoiceId) => {
  if (!confirm('Are you sure you want to delete this invoice? This action cannot be undone.')) {
    return
  }

  try {
    const response = await fetch(`${API_BASE}/invoices/${invoiceId}`, {
      method: 'DELETE'
    })
    
    const data = await response.json()
    
    if (!response.ok) {
      throw new Error(data.message || `HTTP error! status: ${response.status}`)
    }
    
    if (data.success) {
      toast('Invoice deleted successfully!', 'success')

      fetchInvoices()
      fetchInvoiceStats()
      fetchBudgets() // Refresh budgets to get updated balances
    } else {
      throw new Error(data.message || 'Failed to delete invoice')
    }
  } catch (error) {
    console.error('Error deleting invoice:', error)
    toast('Failed to delete invoice: ' + error.message, 'error')

  }
}

const resetInvoiceForm = () => {
  invoiceForm.value = {
    recipient_name: '',
    recipient_address: '',
    recipient_email: '',
    description: '',
    quantity: 1,
    price_per_unit: 0,
    amount: 0,
    category: '',
    budget_id: '',
    invoice_date: new Date().toISOString().split('T')[0],
    due_date: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
    notes: ''
  }
}

const openCreateInvoiceModal = () => {
  resetInvoiceForm()
  showCreateInvoiceModal.value = true
}

const exportReport = async () => {
  try {
    const response = await fetch(`${API_BASE}/invoices/export`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      }
    })
    
    const data = await response.json()
    
    if (!response.ok) {
      throw new Error(data.message || `HTTP error! status: ${response.status}`)
    }
    
    if (data.success) {
      toast('Report export initiated!', 'success')

    } else {
      throw new Error(data.message || 'Failed to export report')
    }
  } catch (error) {
    console.error('Error exporting report:', error)
    toast('Failed to export report: ' + error.message, 'error')

  }
}

const limitTwoDecimals = (event) => {
  const value = event.target.value

  // If there's a decimal and the user already typed 2 digits after it…
  if (value.includes('.')) {
    const [, decimals] = value.split('.')
    if (decimals.length >= 2 && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab'].includes(event.key)) {
      event.preventDefault()
      toast('Only two decimal places allowed', 'warning')
    }
  }
}

// Close modal when clicking outside
const closeModal = (event) => {
  if (event.target.classList.contains('modal-backdrop')) {
    showInvoiceModal.value = false
    showCreateInvoiceModal.value = false
  }
}

// Lifecycle
onMounted(() => {
  fetchInvoices()
  fetchInvoiceStats()
  fetchBudgets()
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
    toast('Invalid character: mathematical symbols not allowed', 'error')
  }
}

const blockDecimalForQuantity = (event) => {
  if (event.key === '.' || event.key === ',') {
    event.preventDefault()
    toast('Quantity must be a whole number', 'warning')
  }
}
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-50 p-6">
    <!-- Header -->
    <div class="mb-8">
      <div class="flex justify-between items-start">
        <div>
          <h1 class="text-4xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
            College Financial Hub
          </h1>
          <p class="text-gray-600 mt-2 text-lg">Manage invoices, track payments, and monitor budget allocations</p>
        </div>
        <div class="flex space-x-3">
          <button 
            @click="openCreateInvoiceModal"
            class="flex items-center px-4 py-2 bg-gradient-to-r from-blue-500 to-purple-500 text-white rounded-xl hover:from-blue-600 hover:to-purple-600 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5"
          >
            <span v-html="icons.plus" class="mr-2"></span>
            Create Invoice
          </button>
        </div>
      </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="mb-8">
      <div class="flex space-x-1 bg-white/80 backdrop-blur-sm rounded-2xl p-1.5 border border-gray-200/50 shadow-sm">
        <button
          @click="activeTab = 'overview'"
          :class="[
            'flex items-center px-6 py-3 rounded-xl font-medium transition-all duration-200',
            activeTab === 'overview' 
              ? 'bg-white text-blue-600 shadow-md border border-blue-100' 
              : 'text-gray-600 hover:text-blue-600 hover:bg-white/50'
          ]"
        >
          <span v-html="icons.receipt" class="mr-2"></span>
          Overview
        </button>
        <button
          @click="activeTab = 'invoices'"
          :class="[
            'flex items-center px-6 py-3 rounded-xl font-medium transition-all duration-200',
            activeTab === 'invoices' 
              ? 'bg-white text-blue-600 shadow-md border border-blue-100' 
              : 'text-gray-600 hover:text-blue-600 hover:bg-white/50'
          ]"
        >
          <span v-html="icons.invoice" class="mr-2"></span>
          All Invoices
        </button>
      </div>
    </div>

    <!-- Overview Tab -->
    <div v-if="activeTab === 'overview'" class="space-y-6">
      <!-- Stats Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm font-medium">Total Invoices</p>
              <h3 class="text-3xl font-bold text-gray-900 mt-2">{{ stats.totalInvoices }}</h3>
            </div>
            <div class="p-3 bg-blue-50 rounded-xl">
              <span v-html="icons.invoice" class="text-blue-600"></span>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm font-medium">Paid Amount</p>
              <h3 class="text-3xl font-bold text-gray-900 mt-2">{{ formatCurrency(stats.paidAmount) }}</h3>
            </div>
            <div class="p-3 bg-emerald-50 rounded-xl">
              <span v-html="icons.dollar" class="text-emerald-600"></span>
            </div>
          </div>
          <div class="mt-4">
            <div class="w-full bg-gray-200 rounded-full h-2">
              <div 
                class="bg-emerald-500 h-2 rounded-full transition-all duration-500" 
                :style="{ width: `${revenueProgress}%` }"
              ></div>
            </div>
            <p class="text-gray-500 text-xs mt-2">{{ Math.round(revenueProgress) }}% collected</p>
          </div>
        </div>

        <div class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-gray-600 text-sm font-medium">Overdue</p>
              <h3 class="text-3xl font-bold text-gray-900 mt-2">{{ stats.overdueInvoices }}</h3>
            </div>
            <div class="p-3 bg-rose-50 rounded-xl">
              <span v-html="icons.invoice" class="text-rose-600"></span>
            </div>
          </div>
          <div class="mt-4">
            <span class="text-rose-600 text-sm font-medium">Needs attention</span>
          </div>
        </div>
      </div>

      <!-- Recent Invoices -->
      <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-200">
          <div class="flex justify-between items-center">
            <h2 class="text-xl font-bold text-gray-900">Recent Invoices</h2>
            <button 
              @click="activeTab = 'invoices'"
              class="text-blue-600 hover:text-blue-700 font-medium text-sm"
            >
              View all
            </button>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="bg-gray-50 border-b border-gray-200">
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Recipient</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <tr v-for="invoice in filteredInvoices.slice(0, 5)" :key="invoice.id" class="hover:bg-gray-50 transition-colors duration-150">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div>
                    <div class="text-sm font-medium text-gray-900">{{ invoice.id }}</div>
                    <div class="text-sm text-gray-500">{{ invoice.description }}</div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">{{ invoice.recipient }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm font-medium text-gray-900">{{ formatCurrency(invoice.amount) }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">{{ invoice.due }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="['px-3 py-1 text-xs font-medium rounded-full border', invoice.status_color]">
                    {{ invoice.status }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <div class="flex space-x-2">
                    <button 
                      @click="fetchInvoiceDetails(invoice.invoice_id)"
                      class="text-blue-600 hover:text-blue-900 transition-colors duration-200"
                      title="View Details"
                    >
                      <span class="inline-flex items-center gap-1">
                        <span v-html="icons.eye"></span>
                        <span>View</span>
                      </span>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- All Invoices Tab -->
    <div v-if="activeTab === 'invoices'" class="space-y-6">
      <!-- Search and Filter Bar -->
      <div class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div class="flex flex-col sm:flex-row gap-4 flex-1">
            <div class="relative flex-1 max-w-md">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <span v-html="icons.search" class="text-gray-400"></span>
              </div>
              <input
                v-model="searchQuery"
                type="text"
                placeholder="Search invoices, recipients, descriptions..."
                class="pl-10 pr-4 py-3 w-full border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
              >
            </div>
            <select
              v-model="statusFilter"
              class="px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
            >
              <option value="all">All Status</option>
              <option value="draft">Draft</option>
              <option value="sent">Sent</option>
              <option value="paid">Paid</option>
              <option value="overdue">Overdue</option>
            </select>
          </div>
          <div class="flex items-center space-x-3">
            <span class="text-sm text-gray-600">{{ filteredInvoices.length }} invoices</span>
          </div>
        </div>
      </div>

      <!-- Invoices Table -->
      <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="bg-gray-50 border-b border-gray-200">
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice Details</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Recipient</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Budget Category</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unit Price</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <tr v-for="invoice in filteredInvoices" :key="invoice.id" class="hover:bg-gray-50 transition-colors duration-150">
                <td class="px-6 py-4">
                  <div>
                    <div class="text-sm font-medium text-gray-900">{{ invoice.id }}</div>
                    <div class="text-sm text-gray-500">{{ invoice.description }}</div>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div class="text-sm text-gray-900">{{ invoice.recipient }}</div>
                </td>
                <td class="px-6 py-4">
                  <div class="text-sm text-gray-900">{{ invoice.category || 'N/A' }}</div>
                </td>
                <td class="px-6 py-4">
                  <div class="text-sm text-gray-900">{{ invoice.quantity || 1 }}</div>
                </td>
                <td class="px-6 py-4">
                  <div class="text-sm text-gray-900">{{ invoice.unit_price ? formatCurrency(invoice.unit_price) : 'N/A' }}</div>
                </td>
                <td class="px-6 py-4">
                  <div class="text-sm font-medium text-gray-900">{{ formatCurrency(invoice.amount) }}</div>
                </td>
                <td class="px-6 py-4">
                  <div class="text-sm text-gray-900">{{ invoice.due }}</div>
                </td>
                <td class="px-6 py-4">
                  <span :class="['px-3 py-1 text-xs font-medium rounded-full border', getStatusColor(invoice.status)]">
                    {{ invoice.status }}
                  </span>
                </td>
                <td class="px-6 py-4">
                  <div class="flex space-x-2">
                    <button 
                      @click="fetchInvoiceDetails(invoice.invoice_id)"
                      class="text-blue-600 hover:text-blue-900 transition-colors duration-200"
                      title="View Details"
                    >
                      <span class="inline-flex items-center gap-1">
                        <span v-html="icons.eye"></span>
                        <span>View</span>
                      </span>
                    </button>
                    <button 
                      v-if="invoice.status !== 'paid' && invoice.status !== 'cancelled'"
                      @click="updateInvoiceStatus(invoice.invoice_id, 'paid')"
                      class="text-emerald-600 hover:text-emerald-900 transition-colors duration-200"
                      title="Mark as Paid"
                    >
                      <span class="inline-flex items-center gap-1">
                        <span v-html="icons.dollar"></span>
                        <span>Mark Paid</span>
                      </span>
                    </button>
                    <button 
                      @click="deleteInvoice(invoice.invoice_id)"
                      class="text-rose-600 hover:text-rose-900 transition-colors duration-200"
                      title="Delete Invoice"
                    >
                      <span class="inline-flex items-center gap-1">
                        <span v-html="icons.trash"></span>
                        <span>Delete</span>
                      </span>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Invoice Details Modal -->
    <div 
      v-if="showInvoiceModal" 
      class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 modal-backdrop"
      @click="closeModal"
    >
      <div class="bg-white rounded-2xl shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-200">
          <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-900">Invoice Details</h2>
            <button 
              @click="showInvoiceModal = false"
              class="text-gray-400 hover:text-gray-600 transition-colors duration-200"
            >
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>
        </div>

        <div class="p-6" v-if="selectedInvoice">
          <!-- Invoice Header -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div>
              <h3 class="text-lg font-semibold text-gray-900 mb-2">Invoice Information</h3>
              <div class="space-y-2">
                <div class="flex items-center text-sm text-gray-600">
                  <span v-html="icons.document" class="mr-2"></span>
                  <span class="font-medium">Invoice ID:</span>
                  <span class="ml-2 font-mono">{{ selectedInvoice.id }}</span>
                </div>
                <div class="flex items-center text-sm text-gray-600">
                  <span v-html="icons.calendar" class="mr-2"></span>
                  <span class="font-medium">Invoice Date:</span>
                  <span class="ml-2">{{ formatDate(selectedInvoice.invoice_date) }}</span>
                </div>
                <div class="flex items-center text-sm text-gray-600">
                  <span v-html="icons.calendar" class="mr-2"></span>
                  <span class="font-medium">Due Date:</span>
                  <span class="ml-2">{{ formatDate(selectedInvoice.due_date) }}</span>
                </div>
                <div class="flex items-center text-sm">
                  <span class="font-medium">Status:</span>
                  <span :class="['ml-2 px-3 py-1 text-xs font-medium rounded-full border', getStatusColor(selectedInvoice.status)]">
                    {{ selectedInvoice.status }}
                  </span>
                </div>
              </div>
            </div>

            <div>
              <h3 class="text-lg font-semibold text-gray-900 mb-2">Recipient Information</h3>
              <div class="space-y-2">
                <div class="flex items-center text-sm text-gray-600">
                  <span v-html="icons.user" class="mr-2"></span>
                  <span class="font-medium">Name:</span>
                  <span class="ml-2">{{ selectedInvoice.recipient }}</span>
                </div>
                <div class="flex items-center text-sm text-gray-600">
                  <span v-html="icons.mail" class="mr-2"></span>
                  <span class="font-medium">Email:</span>
                  <span class="ml-2">{{ selectedInvoice.recipient_email || 'N/A' }}</span>
                </div>
                <div class="text-sm text-gray-600">
                  <span class="font-medium">Address:</span>
                  <p class="mt-1 text-gray-500">{{ selectedInvoice.recipient_address || 'N/A' }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Invoice Items -->
          <div class="mb-8">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Invoice Items</h3>
            <div class="bg-gray-50 rounded-xl p-4">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div>
                  <span class="font-medium text-gray-600">Description:</span>
                  <p class="text-gray-900 mt-1">{{ selectedInvoice.description }}</p>
                </div>
                <div>
                  <span class="font-medium text-gray-600">Quantity:</span>
                  <p class="text-gray-900 mt-1">{{ selectedInvoice.quantity || 1 }}</p>
                </div>
                <!-- In the invoice details modal, update this section -->
<div>
  <span class="font-medium text-gray-600">Unit Price:</span>
  <p class="text-gray-900 mt-1">{{ selectedInvoice.price_per_unit ? formatCurrency(selectedInvoice.price_per_unit) : 'N/A' }}</p>
</div>
              </div>
            </div>
          </div>

          <!-- Financial Information -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div>
              <h3 class="text-lg font-semibold text-gray-900 mb-4">Financial Details</h3>
              <div class="space-y-3">
                <div class="flex justify-between items-center py-2 border-b border-gray-200">
                  <span class="text-gray-600">Subtotal:</span>
                  <span class="font-medium text-gray-900">{{ formatCurrency(selectedInvoice.amount) }}</span>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-gray-200">
                  <span class="text-gray-600">Total Amount:</span>
                  <span class="text-xl font-bold text-gray-900">{{ formatCurrency(selectedInvoice.amount) }}</span>
                </div>
              </div>
            </div>

            <div>
              <h3 class="text-lg font-semibold text-gray-900 mb-4">Budget Information</h3>
              <div class="space-y-2">
                <div class="flex justify-between text-sm">
                  <span class="text-gray-600">Category:</span>
                  <span class="font-medium text-gray-900">{{ selectedInvoice.category || 'N/A' }}</span>
                </div>
                <div class="flex justify-between text-sm">
                  <span class="text-gray-600">Budget ID:</span>
                  <span class="font-medium text-gray-900">{{ selectedInvoice.budget_id || 'N/A' }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Notes -->
          <div v-if="selectedInvoice.notes" class="mb-8">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Additional Notes</h3>
            <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
              <p class="text-gray-700">{{ selectedInvoice.notes }}</p>
            </div>
          </div>

          <!-- Actions -->
          <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
            <button 
              @click="showInvoiceModal = false"
              class="px-6 py-2 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-colors duration-200"
            >
              Close
            </button>
            <button 
              v-if="selectedInvoice.status !== 'paid' && selectedInvoice.status !== 'cancelled'"
              @click="updateInvoiceStatus(selectedInvoice.invoice_id, 'paid')"
              class="px-6 py-2 bg-emerald-500 text-white rounded-xl hover:bg-emerald-600 transition-colors duration-200"
            >
              Mark as Paid
            </button>
            <button 
              @click="deleteInvoice(selectedInvoice.invoice_id)"
              class="px-6 py-2 bg-rose-500 text-white rounded-xl hover:bg-rose-600 transition-colors duration-200"
            >
              Delete Invoice
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Create Invoice Modal -->
    <div 
      v-if="showCreateInvoiceModal" 
      class="fixed inset-0 bg-white/30 backdrop-blur-sm flex items-center justify-center p-4 z-50 modal-backdrop"
      @click="closeModal"
    >
      <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-200">
          <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-900">Create New Invoice</h2>
            <button 
              @click="showCreateInvoiceModal = false"
              class="text-gray-400 hover:text-gray-600 transition-colors duration-200"
            >
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>
        </div>

        <div class="p-6">
          <form @submit.prevent="createInvoice" class="space-y-6">
            <!-- Recipient Information -->
            <div>
              <h3 class="text-lg font-semibold text-gray-900 mb-4">Recipient Information</h3>
              <div class="grid grid-cols-1 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Recipient Name *</label>
                  <input
                    v-model="invoiceForm.recipient_name"
                    type="text"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    placeholder="Enter recipient name"
                  >
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Recipient Email</label>
                  <input
                    v-model="invoiceForm.recipient_email"
                    type="email"
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    placeholder="Enter recipient email"
                  >
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Recipient Address</label>
                  <textarea
                    v-model="invoiceForm.recipient_address"
                    rows="3"
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    placeholder="Enter recipient address"
                  ></textarea>
                </div>
              </div>
            </div>

            <!-- Invoice Details -->
            <div>
              <h3 class="text-lg font-semibold text-gray-900 mb-4">Invoice Details</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Invoice Date *</label>
                  <input
                    v-model="invoiceForm.invoice_date"
                    type="date"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                  >
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Due Date *</label>
                  <input
                    v-model="invoiceForm.due_date"
                    type="date"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                  >
                </div>
              </div>
            </div>

            <!-- Item Details -->
            <div>
              <h3 class="text-lg font-semibold text-gray-900 mb-4">Item Details</h3>
              <div class="grid grid-cols-1 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Description *</label>
                  <textarea
                    v-model="invoiceForm.description"
                    required
                    rows="3"
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    placeholder="Describe the product or service"
                  ></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Quantity *</label>
                    <input
                      v-model.number="invoiceForm.quantity"
                      type="number"
                      required
                      min="1"
                      @keydown="blockDecimalForQuantity"
                      class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    >
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Price per Unit *</label>
                    <input
                      v-model.number="invoiceForm.price_per_unit"
                      type="number"
                      required
                      min="0"
                      step="0.01"
                      @keydown="blockMathSymbols"
                      @input="calculateAmount"
                      @keyup="limitTwoDecimals"
                      class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    >
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Total Amount</label>
                    <input
                      :value="formatCurrency(invoiceForm.amount)"
                      type="text"
                      readonly
                      class="w-full px-4 py-3 border border-gray-300 rounded-xl bg-gray-50 font-medium text-gray-900"
                    >
                  </div>
                </div>
              </div>
            </div>

            <!-- Budget Information -->
            <div>
              <h3 class="text-lg font-semibold text-gray-900 mb-4">Budget Information</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                  <input
                    v-model="invoiceForm.category"
                    type="text"
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    placeholder="e.g., Office Supplies, Services"
                  >
                </div>
                <div>
  <label class="block text-sm font-medium text-gray-700 mb-2">Budget</label>
  <select
    v-model="invoiceForm.budget_id"
    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
  >
    <option value="">Select Budget</option>
    <option 
      v-for="budget in budgets" 
      :key="budget.budget_id" 
      :value="budget.budget_id"
      :disabled="invoiceForm.amount > (budgetBalances[budget.budget_id]?.available || 0)"
    >
      {{ budget.category }} ({{ formatCurrency(budgetBalances[budget.budget_id]?.available || 0) }} available)
    </option>
  </select>
  
  <!-- Warning message for insufficient funds -->
  <div v-if="invoiceForm.budget_id && invoiceForm.amount > budgetBalances[invoiceForm.budget_id]?.available" 
       class="mt-2 p-3 bg-amber-50 border border-amber-200 rounded-lg">
    <div class="flex items-center">
      <svg class="w-5 h-5 text-amber-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.35 16.5c-.77.833.192 2.5 1.732 2.5z"/>
      </svg>
      <span class="text-amber-800 text-sm">
        This budget only has {{ formatCurrency(budgetBalances[invoiceForm.budget_id]?.available || 0) }} available. 
        You need {{ formatCurrency(invoiceForm.amount - (budgetBalances[invoiceForm.budget_id]?.available || 0)) }} more.
      </span>
    </div>
  </div>
</div>
              </div>
            </div>

            <!-- Additional Notes -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Additional Notes</label>
              <textarea
                v-model="invoiceForm.notes"
                rows="3"
                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                placeholder="Any additional notes or terms..."
              ></textarea>
            </div>

            <!-- Form Actions -->
            <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
              <button
                type="button"
                @click="showCreateInvoiceModal = false"
                class="px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-colors duration-200 font-medium"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="isSubmitting"
                :class="[
                  'px-6 py-3 bg-blue-500 text-white rounded-xl font-medium transition-all duration-200',
                  isSubmitting 
                    ? 'opacity-50 cursor-not-allowed' 
                    : 'hover:bg-blue-600 transform hover:-translate-y-0.5'
                ]"
              >
                {{ isSubmitting ? 'Creating...' : 'Create Invoice' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<style>
/* Custom scrollbar for modal */
.modal-backdrop > div {
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 #f1f5f9;
}

.modal-backdrop > div::-webkit-scrollbar {
  width: 6px;
}

.modal-backdrop > div::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 3px;
}

.modal-backdrop > div::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 3px;
}

.modal-backdrop > div::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

select option:disabled {
  color: #9ca3af;
  background-color: #f3f4f6;
  cursor: not-allowed;
}
</style>