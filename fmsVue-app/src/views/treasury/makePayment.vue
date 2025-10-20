<script setup>
import { ref, reactive, onMounted, computed, watch } from 'vue'
import api from '@/utils/api'

// Mock data for payment types
const paymentTypes = [
  {
    id: 1,
    name: 'Vendor Payments',
    description: 'Pay suppliers, contractors, and service providers',
    icon: 'fas fa-truck',
    color: 'bg-gradient-to-br from-blue-500 to-blue-600',
    accentColor: 'text-blue-600',
    category: 'external'
  },
  {
    id: 2,
    name: 'Utility Bills',
    description: 'Electricity, water, internet, and other utilities',
    icon: 'fas fa-bolt',
    color: 'bg-gradient-to-br from-yellow-500 to-yellow-600',
    accentColor: 'text-yellow-600',
    category: 'operational'
  },
  {
    id: 3,
    name: 'Staff Salaries',
    description: 'Employee payroll and compensation',
    icon: 'fas fa-users',
    color: 'bg-gradient-to-br from-green-500 to-green-600',
    accentColor: 'text-green-600',
    category: 'internal'
  },
  {
    id: 4,
    name: 'Operational Costs',
    description: 'Office supplies, maintenance, and daily expenses',
    icon: 'fas fa-cogs',
    color: 'bg-gradient-to-br from-purple-500 to-purple-600',
    accentColor: 'text-purple-600',
    category: 'operational'
  },
  {
    id: 5,
    name: 'Reimbursements',
    description: 'Employee expense reimbursements',
    icon: 'fas fa-receipt',
    color: 'bg-gradient-to-br from-red-500 to-red-600',
    accentColor: 'text-red-600',
    category: 'internal'
  },
  {
    id: 6,
    name: 'Rent & Lease',
    description: 'Property rentals and equipment leases',
    icon: 'fas fa-building',
    color: 'bg-gradient-to-br from-indigo-500 to-indigo-600',
    accentColor: 'text-indigo-600',
    category: 'operational'
  }
]

const selectedPaymentType = ref(null)
const showPaymentForm = ref(false)
const showInvoiceModal = ref(false)
const activeTab = ref('all')
const isLoading = ref(false)
const paymentSuccess = ref(false)
const generatedReferences = ref(null)
const paymentStats = ref({
  pending_payments: 0,
  this_month: 0,
  vendors_count: 0,
  due_soon: 0
})
const treasuryPayments = ref([])
const loadingTreasury = ref(false)
const invoices = ref([])
const selectedInvoice = ref(null)
const loadingInvoices = ref(false)
const processingInvoicePayment = ref(false)

// Add new reactive variables for Ready to Pay
const readyToPay = ref([])
const loadingReadyToPay = ref(false)
const showPayModal = ref(false)
const selectedPayment = ref(null)
const processingPayment = ref(false)

// Add bank accounts data
const bankAccounts = ref([])
const loadingBankAccounts = ref(false)

// Add client bank accounts data
const clientBankAccounts = ref([])
const loadingClientBankAccounts = ref(false)

const formData = reactive({
  payeeName: '',
  payeeType: '',
  amount: '',
  paymentDate: new Date().toISOString().split('T')[0],
  dueDate: '',
  paymentMethod: 'bank-transfer',
  description: '',
  category: '',
  urgency: 'normal',
  bank_account_id: ''
})

const invoicePaymentData = reactive({
  payment_method: 'bank-transfer',
  payment_date: new Date().toISOString().split('T')[0],
  notes: '',
  bank_account_id: ''
})

const paymentFormData = reactive({
  payment_method: 'bank-transfer',
  payment_date: new Date().toISOString().split('T')[0],
  notes: '',
  bank_account_id: '',
  recipient_bank_account_id: '' // Add this
})

const filteredPaymentTypes = ref(paymentTypes)

// Computed property for dynamic payee type options
const payeeTypeOptions = computed(() => {
  const baseOptions = [{ value: 'other', label: 'Other' }];
  
  if (!selectedPaymentType.value) return baseOptions;
  
  switch (selectedPaymentType.value.category) {
    case 'external':
      return [
        { value: 'vendor', label: 'Vendor/Supplier' },
        { value: 'contractor', label: 'Contractor' },
        { value: 'service-provider', label: 'Service Provider' },
        ...baseOptions
      ];
    case 'operational':
      return [
        { value: 'utility', label: 'Utility Company' },
        { value: 'supplier', label: 'Office Supplier' },
        { value: 'maintenance', label: 'Maintenance Service' },
        { value: 'rental', label: 'Rental/Lease Company' },
        ...baseOptions
      ];
    case 'internal':
      return [
        { value: 'employee', label: 'Employee' },
        { value: 'staff', label: 'Staff Member' },
        { value: 'reimbursement', label: 'Reimbursement' },
        ...baseOptions
      ];
    default:
      return [
        { value: 'vendor', label: 'Vendor/Supplier' },
        { value: 'utility', label: 'Utility Company' },
        { value: 'employee', label: 'Employee' },
        ...baseOptions
      ];
  }
})

// Computed property to show/hide bank account selection
const showBankAccountSelection = computed(() => {
  return formData.paymentMethod === 'bank-transfer'
})

const showReadyPayBankAccountSelection = computed(() => {
  return paymentFormData.payment_method === 'bank-transfer'
})

const showInvoiceBankAccountSelection = computed(() => {
  return invoicePaymentData.payment_method === 'bank-transfer'
})

// Watcher to auto-set default payeeType when payment type is selected
watch(selectedPaymentType, (newType) => {
  if (newType) {
    formData.category = newType.name;
    
    // Auto-set default payeeType based on category
    switch (newType.category) {
      case 'external':
        formData.payeeType = 'vendor';
        break;
      case 'operational':
        formData.payeeType = 'supplier';
        break;
      case 'internal':
        formData.payeeType = 'employee';
        break;
      default:
        formData.payeeType = 'other';
    }
  }
})

const filterByCategory = (category) => {
  activeTab.value = category
  if (category === 'all') {
    filteredPaymentTypes.value = paymentTypes
  } else {
    filteredPaymentTypes.value = paymentTypes.filter(type => type.category === category)
  }
}

const searchVendor = () => {
  if (formData.payeeName) {
    const searchBtn = document.querySelector('.search-btn')
    searchBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'
    
    setTimeout(() => {
      searchBtn.innerHTML = '<i class="fas fa-search"></i>'
      const vendorInfo = document.querySelector('.vendor-info')
      vendorInfo.classList.add('animate-pulse')
      setTimeout(() => vendorInfo.classList.remove('animate-pulse'), 1000)
    }, 800)
  }
}

const submitPayment = async () => {
  if (isLoading.value) return

  isLoading.value = true
  paymentSuccess.value = false
  generatedReferences.value = null

  try {
    // Validate bank account selection for bank transfer
    if (formData.paymentMethod === 'bank-transfer' && !formData.bank_account_id) {
      showToast('Please select a bank account for bank transfer payment', 'error')
      isLoading.value = false
      return
    }

    const response = await api.post('/make-payment/process', {
      ...formData,
      category: selectedPaymentType.value?.name || formData.category
    })

    if (response.data.success) {
      paymentSuccess.value = true
      generatedReferences.value = response.data.data
      
      // Update button to show success
      const submitBtn = document.querySelector('.submit-btn')
      submitBtn.innerHTML = '<i class="fas fa-check"></i> Payment Scheduled!'
      submitBtn.classList.add('bg-gradient-to-r', 'from-green-600', 'to-green-700')
      
      // Show toast notification
      showToast('Payment scheduled successfully!', 'success')
      
      // Reload stats and treasury payments
      await loadPaymentStats()
      await loadTreasuryPayments()
      await loadReadyToPay()
      await loadBankAccounts() // Reload bank accounts to update balances
      
      setTimeout(() => {
        resetForm()
        showPaymentForm.value = false
        selectedPaymentType.value = null
        isLoading.value = false
      }, 3000)
    } else {
      throw new Error(response.data.message)
    }
  } catch (error) {
    console.error('Payment submission error:', error)
    showToast('Payment submission failed: ' + (error.response?.data?.message || error.message), 'error')
    isLoading.value = false
  }
}

const resetForm = () => {
  Object.assign(formData, {
    payeeName: '',
    payeeType: '',
    amount: '',
    paymentDate: new Date().toISOString().split('T')[0],
    dueDate: '',
    paymentMethod: 'bank-transfer',
    description: '',
    category: '',
    urgency: 'normal',
    bank_account_id: ''
  })
  paymentSuccess.value = false
  generatedReferences.value = null
  isLoading.value = false
}

const loadPaymentCategories = async () => {
  try {
    const response = await api.get('/make-payment/categories')
    if (response.data.success) {
      // You can use the API categories if needed
      console.log('Loaded payment categories:', response.data.categories)
    }
  } catch (error) {
    console.error('Failed to load payment categories:', error)
  }
}

const loadPaymentStats = async () => {
  try {
    const response = await api.get('/make-payment/stats')
    if (response.data.success) {
      paymentStats.value = response.data.stats
    }
  } catch (error) {
    console.error('Failed to load payment stats:', error)
  }
}

const loadTreasuryPayments = async () => {
  try {
    loadingTreasury.value = true
    const response = await api.get('/make-payment/treasury-payments')
    if (response.data.success) {
      treasuryPayments.value = response.data.payments
      console.log('Treasury payments loaded:', response.data.payments)
    } else {
      console.error('Failed to load treasury payments:', response.data.message)
    }
  } catch (error) {
    console.error('Failed to load treasury payments:', error)
    showToast('Failed to load treasury payments: ' + (error.response?.data?.message || error.message), 'error')
  } finally {
    loadingTreasury.value = false
  }
}

// Add new function to load ready to pay transactions
const loadReadyToPay = async () => {
  try {
    loadingReadyToPay.value = true
    const response = await api.get('/make-payment/ready-to-pay')
    if (response.data.success) {
      readyToPay.value = response.data.transactions
      console.log('Ready to pay loaded:', response.data.transactions)
    } else {
      console.error('Failed to load ready to pay:', response.data.message)
    }
  } catch (error) {
    console.error('Failed to load ready to pay:', error)
    showToast('Failed to load ready to pay: ' + (error.response?.data?.message || error.message), 'error')
  } finally {
    loadingReadyToPay.value = false
  }
}

// Add function to load bank accounts
const loadBankAccounts = async () => {
  try {
    loadingBankAccounts.value = true
    const response = await api.get('/make-payment/bank-accounts')
    if (response.data.success) {
      bankAccounts.value = response.data.accounts
      console.log('Bank accounts loaded:', response.data.accounts)
    } else {
      console.error('Failed to load bank accounts:', response.data.message)
    }
  } catch (error) {
    console.error('Failed to load bank accounts:', error)
    showToast('Failed to load bank accounts: ' + (error.response?.data?.message || error.message), 'error')
  } finally {
    loadingBankAccounts.value = false
  }
}

// Add function to load client bank accounts
const loadClientBankAccounts = async () => {
  try {
    loadingClientBankAccounts.value = true
    const response = await api.get('/make-payment/client-bank-accounts')
    if (response.data.success) {
      clientBankAccounts.value = response.data.accounts
      console.log('Client bank accounts loaded:', response.data.accounts)
    } else {
      console.error('Failed to load client bank accounts:', response.data.message)
    }
  } catch (error) {
    console.error('Failed to load client bank accounts:', error)
    showToast('Failed to load client bank accounts: ' + (error.response?.data?.message || error.message), 'error')
  } finally {
    loadingClientBankAccounts.value = false
  }
}

const loadInvoices = async () => {
  try {
    loadingInvoices.value = true
    const response = await api.get('/make-payment/invoices')
    if (response.data.success) {
      invoices.value = response.data.invoices
      console.log('Invoices loaded:', response.data.invoices)
    } else {
      console.error('Failed to load invoices:', response.data.message)
    }
  } catch (error) {
    console.error('Failed to load invoices:', error)
    showToast('Failed to load invoices: ' + (error.response?.data?.message || error.message), 'error')
  } finally {
    loadingInvoices.value = false
  }
}

const viewInvoice = async (invoice) => {
  try {
    const response = await api.get(`/make-payment/invoices/${invoice.invoice_id}`)
    if (response.data.success) {
      selectedInvoice.value = response.data.invoice
      showInvoiceModal.value = true
      
      // Reset payment form
      Object.assign(invoicePaymentData, {
        payment_method: 'bank-transfer',
        payment_date: new Date().toISOString().split('T')[0],
        notes: '',
        bank_account_id: ''
      })
    } else {
      throw new Error(response.data.message)
    }
  } catch (error) {
    console.error('Failed to load invoice details:', error)
    showToast('Failed to load invoice details: ' + (error.response?.data?.message || error.message), 'error')
  }
}

const processInvoicePayment = async () => {
  if (processingInvoicePayment.value || !selectedInvoice.value) return

  processingInvoicePayment.value = true

  try {
    // Validate bank account selection for bank transfer
    if (invoicePaymentData.payment_method === 'bank-transfer' && !invoicePaymentData.bank_account_id) {
      showToast('Please select a bank account for bank transfer payment', 'error')
      processingInvoicePayment.value = false
      return
    }

    const response = await api.post('/make-payment/process-invoice', {
      invoice_id: selectedInvoice.value.invoice_id,
      ...invoicePaymentData
    })

    if (response.data.success) {
      showToast('Invoice payment scheduled successfully!', 'success')
      showInvoiceModal.value = false
      selectedInvoice.value = null
      
      // Reload invoices and treasury payments
      await loadInvoices()
      await loadTreasuryPayments()
      await loadReadyToPay()
      await loadBankAccounts() // Reload bank accounts to update balances
    } else {
      throw new Error(response.data.message)
    }
  } catch (error) {
    console.error('Invoice payment error:', error)
    showToast('Invoice payment failed: ' + (error.response?.data?.message || error.message), 'error')
  } finally {
    processingInvoicePayment.value = false
  }
}

// Add new function to handle ready to pay payments
const handleViewAndPay = (payment) => {
  selectedPayment.value = payment
  showPayModal.value = true
  
  // Reset payment form
  Object.assign(paymentFormData, {
    payment_method: 'bank-transfer',
    payment_date: new Date().toISOString().split('T')[0],
    notes: '',
    bank_account_id: '',
    recipient_bank_account_id: ''
  })
}

// Add new function to process ready to pay payments
const processReadyPayment = async () => {
  if (processingPayment.value || !selectedPayment.value) return

  processingPayment.value = true

  try {
    // Validate bank account selection for bank transfer
    if (paymentFormData.payment_method === 'bank-transfer') {
      if (!paymentFormData.bank_account_id || !paymentFormData.recipient_bank_account_id) {
        showToast('Please select both source and recipient bank accounts for bank transfer payment', 'error')
        processingPayment.value = false
        return
      }
    }

    const response = await api.post('/make-payment/process-ready-payment', {
      transaction_id: selectedPayment.value.transaction_id,
      ...paymentFormData
    })

    if (response.data.success) {
      showToast('Payment processed successfully and invoice marked as paid!', 'success')
      showPayModal.value = false
      selectedPayment.value = null
      
      // Reload data including invoices to reflect status changes
      await loadReadyToPay()
      await loadTreasuryPayments()
      await loadPaymentStats()
      await loadInvoices()
      await loadBankAccounts() // Reload bank accounts to update balances
      await loadClientBankAccounts() // Reload client bank accounts to update balances
    } else {
      throw new Error(response.data.message)
    }
  } catch (error) {
    console.error('Payment processing error:', error)
    showToast('Payment processing failed: ' + (error.response?.data?.message || error.message), 'error')
  } finally {
    processingPayment.value = false
  }
}

const refreshTreasuryPayments = async () => {
  await loadTreasuryPayments()
}

const refreshReadyToPay = async () => {
  await loadReadyToPay()
}

const refreshInvoices = async () => {
  await loadInvoices()
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 2
  }).format(amount)
}

const formatDate = (dateString) => {
    if (!dateString) return 'N/A'
    // Handle both date strings and timestamp objects
    const date = new Date(dateString)
    return date.toLocaleDateString('en-PH')
}

const getStatusBadgeClass = (status) => {
  switch (status) {
    case 'Approved':
      return 'bg-green-100 text-green-800'
    case 'Pending':
      return 'bg-yellow-100 text-yellow-800'
    case 'Rejected':
      return 'bg-red-100 text-red-800'
    case 'Paid':
      return 'bg-blue-100 text-blue-800'
    case 'draft':
      return 'bg-gray-100 text-gray-800'
    case 'sent':
      return 'bg-blue-100 text-blue-800'
    case 'paid':
      return 'bg-green-100 text-green-800'
    default:
      return 'bg-gray-100 text-gray-800'
  }
}

const getInvoiceStatusBadge = (status) => {
  switch (status) {
    case 'draft':
      return { class: 'bg-yellow-100 text-yellow-800', label: 'Draft' }
    case 'sent':
      return { class: 'bg-blue-100 text-blue-800', label: 'Sent' }
    case 'paid':
      return { class: 'bg-green-100 text-green-800', label: 'Paid' }
    case 'overdue':
      return { class: 'bg-red-100 text-red-800', label: 'Overdue' }
    default:
      return { class: 'bg-gray-100 text-gray-800', label: status }
  }
}

const handleViewPayment = (payment) => {
    console.log('View payment:', payment)
    const payee = payment.paid_to || 'N/A'
    const paymentMethod = payment.payment_method ? payment.payment_method.replace('-', ' ') : 'N/A'
    showToast(`Viewing payment details:\nPayee: ${payee}\nAmount: ${formatCurrency(payment.amount)}\nStatus: ${payment.status}\nDescription: ${payment.description}\nPayment Method: ${paymentMethod}\nRecorded: ${formatDate(payment.date_recorded)}`, 'info')
}

const handleEntryPayment = (payment) => {
  if (payment.status === 'Approved') {
    console.log('Process payment entry:', payment)
    showToast(`Processing payment entry for ${payment.paid_to} - ${formatCurrency(payment.amount)}`, 'info')
  }
}

// Toast notification function
const showToast = (message, type = 'info') => {
  // Remove any existing toasts
  const existingToasts = document.querySelectorAll('.custom-toast')
  existingToasts.forEach(toast => toast.remove())

  const toast = document.createElement('div')
  toast.className = `custom-toast fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-lg text-white font-medium transform transition-all duration-300 ${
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
  
  // Remove after 5 seconds
  setTimeout(() => {
    toast.style.transform = 'translateX(100%)'
    setTimeout(() => {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast)
      }
    }, 300)
  }, 5000)
}

onMounted(() => {
  loadPaymentCategories()
  loadPaymentStats()
  loadTreasuryPayments()
  loadInvoices()
  loadReadyToPay()
  loadBankAccounts() // Load bank accounts
  loadClientBankAccounts() // Load client bank accounts
})
</script>

<template>
  <div class="h-screen bg-gradient-to-br from-gray-50 to-gray-100 flex flex-col overflow-hidden">
    <!-- Header -->
    <div class="bg-white shadow-sm py-4 px-6">
      <div class="flex justify-between items-center">
        <div class="flex items-center">
          <div class="w-12 h-12 bg-gradient-to-br from-red-500 to-red-600 rounded-2xl flex items-center justify-center shadow-lg mr-4">
            <i class="fas fa-money-check-alt text-white text-xl"></i>
          </div>
          <div>
            <h1 class="text-2xl font-bold text-gray-900">Make Payments</h1>
            <p class="text-gray-600 text-sm">Pay vendors, operational costs, utilities, or reimbursements</p>
          </div>
        </div>
        <button class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-indigo-700 transition-colors duration-200 flex items-center">
          <router-link to="payment-history">
            <i class="fas fa-history mr-2"></i>
            View Payment History
          </router-link>
        </button>
      </div>
    </div>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col overflow-hidden p-4">
      <!-- Stats Overview -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
        <div class="bg-white rounded-xl shadow-sm p-4 flex items-center border-l-4 border-blue-500">
          <div class="rounded-full bg-blue-100 p-2 mr-3">
            <i class="fas fa-clock text-blue-500"></i>
          </div>
          <div>
            <p class="text-sm font-medium text-gray-600">Pending Payments</p>
            <p class="text-lg font-bold text-gray-900">{{ formatCurrency(paymentStats.pending_payments) }}</p>
          </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4 flex items-center border-l-4 border-green-500">
          <div class="rounded-full bg-green-100 p-2 mr-3">
            <i class="fas fa-calendar-check text-green-500"></i>
          </div>
          <div>
            <p class="text-sm font-medium text-gray-600">This Month</p>
            <p class="text-lg font-bold text-gray-900">{{ formatCurrency(paymentStats.this_month) }}</p>
          </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4 flex items-center border-l-4 border-purple-500">
          <div class="rounded-full bg-purple-100 p-2 mr-3">
            <i class="fas fa-handshake text-purple-500"></i>
          </div>
          <div>
            <p class="text-sm font-medium text-gray-600">Vendors</p>
            <p class="text-lg font-bold text-gray-900">{{ paymentStats.vendors_count }}</p>
          </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4 flex items-center border-l-4 border-red-500">
          <div class="rounded-full bg-red-100 p-2 mr-3">
            <i class="fas fa-exclamation-triangle text-red-500"></i>
          </div>
          <div>
            <p class="text-sm font-medium text-gray-600">Due Soon</p>
            <p class="text-lg font-bold text-gray-900">{{ formatCurrency(paymentStats.due_soon) }}</p>
          </div>
        </div>
      </div>

      <!-- Category Tabs -->
      <div class="flex flex-wrap gap-2 mb-4">
        <button 
          @click="filterByCategory('all')"
          :class="[activeTab === 'all' ? 'bg-blue-500 text-white shadow-lg' : 'bg-white text-gray-700', 'px-4 py-2 rounded-lg font-medium transition-all duration-200 hover:scale-105']"
        >
          <i class="fas fa-layer-group mr-2"></i>All Payments
        </button>
        <button 
          @click="filterByCategory('external')"
          :class="[activeTab === 'external' ? 'bg-blue-500 text-white shadow-lg' : 'bg-white text-gray-700', 'px-4 py-2 rounded-lg font-medium transition-all duration-200 hover:scale-105']"
        >
          <i class="fas fa-truck mr-2"></i>Vendor Payments
        </button>
        <button 
          @click="filterByCategory('operational')"
          :class="[activeTab === 'operational' ? 'bg-blue-500 text-white shadow-lg' : 'bg-white text-gray-700', 'px-4 py-2 rounded-lg font-medium transition-all duration-200 hover:scale-105']"
        >
          <i class="fas fa-cogs mr-2"></i>Operational
        </button>
        <button 
          @click="filterByCategory('internal')"
          :class="[activeTab === 'internal' ? 'bg-blue-500 text-white shadow-lg' : 'bg-white text-gray-700', 'px-4 py-2 rounded-lg font-medium transition-all duration-200 hover:scale-105']"
        >
          <i class="fas fa-users mr-2"></i>Internal
        </button>
      </div>

      <!-- Main Content Grid - UPDATED LAYOUT -->
      <div class="flex-1 grid grid-cols-1 lg:grid-cols-3 gap-4 overflow-hidden">
        <!-- Left Column - Payment Categories -->
        <div class="bg-white rounded-xl shadow-sm p-4 overflow-y-auto" style="max-height: 600px;">
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-bold text-gray-900">Payment Categories</h2>
            <button 
              @click="loadPaymentCategories"
              class="text-gray-500 hover:text-gray-700 transition-colors duration-200"
            >
              <i class="fas fa-sync-alt"></i>
            </button>
          </div>
          
          <div class="space-y-3">
            <div 
              v-for="type in filteredPaymentTypes" 
              :key="type.id"
              @click="selectedPaymentType = type; showPaymentForm = true"
              :class="[type.color, 'p-4 rounded-xl text-white cursor-pointer transform transition-all duration-200 hover:scale-105 hover:shadow-lg']"
            >
              <div class="flex items-center justify-between">
                <div class="flex items-center">
                  <i :class="[type.icon, 'text-xl mr-3']"></i>
                  <div>
                    <h3 class="font-bold text-lg">{{ type.name }}</h3>
                    <p class="text-sm opacity-90">{{ type.description }}</p>
                  </div>
                </div>
                <i class="fas fa-chevron-right opacity-80"></i>
              </div>
            </div>
          </div>
        </div>

        <!-- Middle Column - Ready to Pay (NEW SECTION) -->
        <div class="bg-white rounded-xl shadow-sm p-4 overflow-y-auto" style="max-height: 600px;">
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-bold text-gray-900">Ready to Pay</h2>
            <div class="flex gap-2">
              <button 
                @click="refreshReadyToPay"
                :disabled="loadingReadyToPay"
                class="text-gray-500 hover:text-gray-700 transition-colors duration-200 disabled:opacity-50"
              >
                <i class="fas fa-sync-alt" :class="{ 'fa-spin': loadingReadyToPay }"></i>
              </button>
            </div>
          </div>
          
          <div v-if="loadingReadyToPay" class="flex justify-center py-8">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
          </div>
          
          <div v-else-if="readyToPay.length === 0" class="text-center py-8 text-gray-500">
            <i class="fas fa-check-circle text-4xl mb-3 opacity-50"></i>
            <p>No payments ready for processing</p>
          </div>
          
          <div v-else class="space-y-3">
            <div 
              v-for="payment in readyToPay" 
              :key="payment.transaction_id"
              class="border border-gray-200 rounded-lg p-3 hover:shadow-md transition-all duration-200"
            >
              <div class="flex justify-between items-start mb-2">
                <div>
                  <h3 class="font-bold text-gray-900">{{ payment.paid_to }}</h3>
                  <p class="text-sm text-gray-600">{{ payment.description }}</p>
                </div>
                <span 
                  :class="getStatusBadgeClass(payment.status)" 
                  class="px-2 py-1 rounded-full text-xs font-medium"
                >
                  {{ payment.status }}
                </span>
              </div>
              
              <div class="flex justify-between items-center">
                <div>
                  <p class="text-lg font-bold text-green-600">{{ formatCurrency(payment.amount) }}</p>
                  <p class="text-xs text-gray-500">{{ formatDate(payment.date_paid) }}</p>
                </div>
                <button 
                  @click="handleViewAndPay(payment)"
                  class="bg-green-500 text-white px-4 py-2 rounded-lg font-medium hover:bg-green-600 transition-colors duration-200 flex items-center"
                >
                  <i class="fas fa-credit-card mr-2"></i>
                  View & Pay
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Right Column - Invoices List -->
        <div class="bg-white rounded-xl shadow-sm p-4 overflow-y-auto" style="max-height: 600px;">
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-bold text-gray-900">Pending Invoices</h2>
            <div class="flex gap-2">
              <button 
                @click="refreshInvoices"
                :disabled="loadingInvoices"
                class="text-gray-500 hover:text-gray-700 transition-colors duration-200 disabled:opacity-50"
              >
                <i class="fas fa-sync-alt" :class="{ 'fa-spin': loadingInvoices }"></i>
              </button>
            </div>
          </div>
          
          <div v-if="loadingInvoices" class="flex justify-center py-8">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
          </div>
          
          <div v-else-if="invoices.length === 0" class="text-center py-8 text-gray-500">
            <i class="fas fa-receipt text-4xl mb-3 opacity-50"></i>
            <p>No pending invoices found</p>
          </div>
          
          <div v-else class="space-y-3">
            <div 
              v-for="invoice in invoices" 
              :key="invoice.invoice_id"
              class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-all duration-200"
            >
              <div class="flex justify-between items-start mb-2">
                <div>
                  <h3 class="font-bold text-gray-900">{{ invoice.invoice_number }}</h3>
                  <p class="text-sm text-gray-600">{{ invoice.description }}</p>
                </div>
                <span 
                  :class="getInvoiceStatusBadge(invoice.status).class" 
                  class="px-2 py-1 rounded-full text-xs font-medium"
                >
                  {{ getInvoiceStatusBadge(invoice.status).label }}
                </span>
              </div>
              
              <div class="grid grid-cols-2 gap-2 text-sm mb-3">
                <div>
                  <span class="text-gray-500">Amount:</span>
                  <p class="font-semibold text-green-600">{{ formatCurrency(invoice.amount) }}</p>
                </div>
                <div>
                  <span class="text-gray-500">Date:</span>
                  <p class="font-medium">{{ formatDate(invoice.invoice_date) }}</p>
                </div>
                <div>
                  <span class="text-gray-500">Recipient:</span>
                  <p class="font-medium">{{ invoice.recipient_name }}</p>
                </div>
                <div>
                  <span class="text-gray-500">Category:</span>
                  <p class="font-medium">{{ invoice.category }}</p>
                </div>
              </div>
              
              <div class="flex justify-end gap-2">
                <button 
                  @click="viewInvoice(invoice)"
                  class="bg-blue-500 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-600 transition-colors duration-200 flex items-center"
                >
                  <i class="fas fa-eye mr-2"></i>
                  View & Request
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Treasury Transactions - TABLE STYLE -->
      <div class="mt-4 bg-white rounded-xl shadow-sm p-4 overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-bold text-gray-900">Treasury Transactions (Expenses)</h2>
            <div class="flex gap-2">
                <button 
                    @click="refreshTreasuryPayments"
                    :disabled="loadingTreasury"
                    class="text-gray-500 hover:text-gray-700 transition-colors duration-200 disabled:opacity-50"
                >
                    <i class="fas fa-sync-alt" :class="{ 'fa-spin': loadingTreasury }"></i>
                </button>
            </div>
        </div>
        
        <div v-if="loadingTreasury" class="flex justify-center py-8">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
        </div>
        
        <div v-else-if="treasuryPayments.length === 0" class="text-center py-8 text-gray-500">
            <i class="fas fa-exchange-alt text-4xl mb-3 opacity-50"></i>
            <p>No treasury expense transactions found</p>
        </div>
        
        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Recorded Date</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Method</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reference</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Academic Period</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="payment in treasuryPayments" :key="payment.transaction_id" class="hover:bg-gray-50 transition-colors duration-150">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm font-medium text-gray-900">{{ payment.description }}</div>
                  <div v-if="payment.paid_to" class="text-sm text-gray-500">Payee: {{ payment.paid_to }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm font-semibold text-green-600">{{ formatCurrency(payment.amount) }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="getStatusBadgeClass(payment.status)" class="px-2 py-1 rounded-full text-xs font-medium">
                    {{ payment.status }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                  {{ formatDate(payment.date_recorded) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 capitalize">
                  {{ payment.payment_method ? payment.payment_method.replace('-', ' ') : 'N/A' }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                  {{ payment.remarks || 'N/A' }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                  {{ payment.school_year }} - {{ payment.semester }}
                </td>
                
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Payment Form Modal -->
    <div v-if="showPaymentForm" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl overflow-y-auto" style="max-height: 90vh;">
        <div class="p-6">
          <div class="flex justify-between items-center mb-6">
            <div class="flex items-center">
              <div :class="[selectedPaymentType?.color, 'w-12 h-12 rounded-xl flex items-center justify-center mr-4']">
                <i :class="[selectedPaymentType?.icon, 'text-white text-lg']"></i>
              </div>
              <div>
                <h2 class="text-xl font-bold text-gray-900">{{ selectedPaymentType?.name }}</h2>
                <p class="text-gray-600">{{ selectedPaymentType?.description }}</p>
              </div>
            </div>
            <button 
              @click="showPaymentForm = false; selectedPaymentType = null; resetForm()"
              class="text-gray-400 hover:text-gray-600 transition-colors duration-200"
            >
              <i class="fas fa-times text-xl"></i>
            </button>
          </div>

          <form @submit.prevent="submitPayment" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Payee Name</label>
                <div class="relative">
                  <input 
                    v-model="formData.payeeName"
                    type="text" 
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    placeholder="Enter payee name"
                    required
                  >
                  <button 
                    type="button"
                    @click="searchVendor"
                    class="absolute right-2 top-1/2 transform -translate-y-1/2 bg-blue-500 text-white p-2 rounded-lg hover:bg-blue-600 transition-colors duration-200 search-btn"
                  >
                    <i class="fas fa-search"></i>
                  </button>
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Payee Type</label>
                <select 
                  v-model="formData.payeeType"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                  required
                >
                  <option value="" disabled>Select payee type</option>
                  <option v-for="option in payeeTypeOptions" :key="option.value" :value="option.value">
                    {{ option.label }}
                  </option>
                </select>
              </div>
            </div>

            <div class="vendor-info bg-gray-50 p-4 rounded-lg hidden">
              <div class="flex justify-between items-center">
                <div>
                  <h4 class="font-medium text-gray-900">Vendor Found</h4>
                  <p class="text-sm text-gray-600">Previous transactions: 12</p>
                </div>
                <span class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs font-medium">Verified</span>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Amount</label>
                <div class="relative">
                  <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500">₱</span>
                  <input 
                    v-model="formData.amount"
                    type="number" 
                    step="0.01"
                    class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    placeholder="0.00"
                    required
                  >
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Payment Date</label>
                <input 
                  v-model="formData.paymentDate"
                  type="date" 
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                  required
                >
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Due Date</label>
                <input 
                  v-model="formData.dueDate"
                  type="date" 
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                >
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                <select 
                  v-model="formData.paymentMethod"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                  required
                >
                  <option value="cash">Cash</option>
                  <option value="bank-transfer">Bank Transfer</option>
                </select>
              </div>
            </div>

            <!-- Bank Account Selection for Bank Transfer -->
            <div v-if="showBankAccountSelection" class="mt-4">
              <label class="block text-sm font-medium text-gray-700 mb-1">Select Bank Account</label>
              <select 
                v-model="formData.bank_account_id"
                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                required
              >
                <option value="" disabled>Select bank account</option>
                <option v-for="account in bankAccounts" :key="account.account_id" :value="account.account_id">
                  {{ account.account_name }} - {{ account.account_number }} (Balance: {{ formatCurrency(account.current_balance) }})
                </option>
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
              <textarea 
                v-model="formData.description"
                rows="3"
                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                placeholder="Enter payment description"
              ></textarea>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Urgency</label>
              <div class="flex gap-4">
                <label class="flex items-center">
                  <input 
                    v-model="formData.urgency"
                    type="radio" 
                    value="low" 
                    class="text-blue-500 focus:ring-blue-500"
                  >
                  <span class="ml-2 text-gray-700">Low</span>
                </label>
                <label class="flex items-center">
                  <input 
                    v-model="formData.urgency"
                    type="radio" 
                    value="normal" 
                    class="text-blue-500 focus:ring-blue-500"
                    checked
                  >
                  <span class="ml-2 text-gray-700">Normal</span>
                </label>
                <label class="flex items-center">
                  <input 
                    v-model="formData.urgency"
                    type="radio" 
                    value="high" 
                    class="text-blue-500 focus:ring-blue-500"
                  >
                  <span class="ml-2 text-gray-700">High</span>
                </label>
              </div>
            </div>

            <div class="flex gap-3 pt-4">
              <button
                type="button"
                @click="showPaymentForm = false; selectedPaymentType = null; resetForm()"
                class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-colors duration-200"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="isLoading"
                class="flex-1 px-6 py-3 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-lg font-medium hover:from-blue-600 hover:to-blue-700 transition-all duration-200 disabled:opacity-50 submit-btn"
              >
                <span v-if="!isLoading">
                  <i class="fas fa-paper-plane mr-2"></i>Schedule Payment
                </span>
                <span v-else>
                  <i class="fas fa-spinner fa-spin mr-2"></i>Processing...
                </span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Invoice Modal -->
    <div v-if="showInvoiceModal" class="fixed inset-0 backdrop-blur-md bg-opacity-50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-4xl overflow-y-auto" style="max-height: 90vh;">
        <div class="p-6 border-2 border-blue-900 rounded-lg">
          <div class="flex justify-between items-center mb-6">
            <div>
              <h2 class="text-xl font-bold text-gray-900">Invoice Details</h2>
              <p class="text-gray-600">{{ selectedInvoice?.invoice_number }}</p>
            </div>
            <button 
              @click="showInvoiceModal = false; selectedInvoice = null"
              class="text-gray-400 hover:text-gray-600 transition-colors duration-200"
            >
              <i class="fas fa-times text-xl"></i>
            </button>
          </div>

          <div v-if="selectedInvoice" class="space-y-6">
            <!-- Invoice Header -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <h3 class="font-semibold text-gray-900 mb-2">Recipient Information</h3>
                <p class="text-gray-900 font-medium">{{ selectedInvoice.recipient_name }}</p>
                <p class="text-gray-600 text-sm">{{ selectedInvoice.recipient_address }}</p>
                <p class="text-gray-600 text-sm">{{ selectedInvoice.recipient_email }}</p>
              </div>
              <div class="text-right">
                <h3 class="font-semibold text-gray-900 mb-2">Invoice Details</h3>
                <p class="text-gray-600">Date: {{ formatDate(selectedInvoice.invoice_date) }}</p>
                <p class="text-gray-600">Due Date: {{ formatDate(selectedInvoice.due_date) }}</p>
                <span :class="getInvoiceStatusBadge(selectedInvoice.status).class" class="px-3 py-1 rounded-full text-sm font-medium">
                  {{ getInvoiceStatusBadge(selectedInvoice.status).label }}
                </span>
              </div>
            </div>

            <!-- Invoice Items -->
            <div>
              <h3 class="font-semibold text-gray-900 mb-4">Items</h3>
              <div class="border border-gray-200 rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                  <thead class="bg-gray-50">
                    <tr>
                      <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                      <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantity</th>
                      <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unit Price</th>
                      <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                    </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-200">
                    <tr>
                      <td class="px-4 py-3 text-sm text-gray-900">{{ selectedInvoice.description }}</td>
                      <td class="px-4 py-3 text-sm text-gray-600">{{ selectedInvoice.quantity || 1 }}</td>
                      <td class="px-4 py-3 text-sm text-gray-600">{{ formatCurrency(selectedInvoice.price_per_unit) }}</td>
                      <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ formatCurrency(selectedInvoice.amount) }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Total -->
            <div class="flex justify-end">
              <div class="w-64">
                
                <div class="flex justify-between py-2 border-t border-gray-200">
                  <span class="text-lg font-bold text-gray-900">Total:</span>
                  <span class="text-lg font-bold text-green-600">{{ formatCurrency(selectedInvoice.amount) }}</span>
                </div>
              </div>
            </div>

            <!-- Payment Form -->
            <div class="border-t border-gray-200 pt-6">
              <h3 class="font-semibold text-gray-900 mb-4">Payment Details</h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                  <select 
                    v-model="invoicePaymentData.payment_method"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    required
                  >
                    <option value="cash">Cash</option>
                    <option value="bank-transfer">Bank Transfer</option>
                  </select>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Payment Date</label>
                  <input 
                    v-model="invoicePaymentData.payment_date"
                    type="date" 
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    required
                  >
                </div>
              </div>

              <!-- Bank Account Selection for Bank Transfer -->
              <div v-if="showInvoiceBankAccountSelection" class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Select Bank Account</label>
                <select 
                  v-model="invoicePaymentData.bank_account_id"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                  required
                >
                  <option value="" disabled>Select bank account</option>
                  <option v-for="account in bankAccounts" :key="account.account_id" :value="account.account_id">
                    {{ account.account_name }} - {{ account.account_number }} (Balance: {{ formatCurrency(account.current_balance) }})
                  </option>
                </select>
              </div>

              <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                <textarea 
                  v-model="invoicePaymentData.notes"
                  rows="3"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                  placeholder="Add any payment notes..."
                ></textarea>
              </div>
            </div>

            <!-- Actions -->
            <div class="flex gap-3 pt-4">
              <button
                type="button"
                @click="showInvoiceModal = false; selectedInvoice = null"
                class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-colors duration-200"
              >
                Cancel
              </button>
              <button
                @click="processInvoicePayment"
                :disabled="processingInvoicePayment"
                class="flex-1 px-6 py-3 bg-gradient-to-r from-green-500 to-green-600 text-white rounded-lg font-medium hover:from-green-600 hover:to-green-700 transition-all duration-200 disabled:opacity-50"
              >
                <span v-if="!processingInvoicePayment">
                  <i class="fas fa-credit-card mr-2"></i>Process Payment
                </span>
                <span v-else>
                  <i class="fas fa-spinner fa-spin mr-2"></i>Processing...
                </span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Ready to Pay Modal -->
    <div v-if="showPayModal" class="fixed inset-0 backdrop-blur-lg bg-opacity-50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl overflow-y-auto" style="max-height: 90vh;">
        <div class="p-6">
          <div class="flex justify-between items-center mb-6">
            <div class="flex items-center">
              <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-green-600 rounded-xl flex items-center justify-center mr-4">
                <i class="fas fa-credit-card text-white text-lg"></i>
              </div>
              <div>
                <h2 class="text-xl font-bold text-gray-900">Process Payment</h2>
                <p class="text-gray-600">{{ selectedPayment?.paid_to }}</p>
              </div>
            </div>
            <button 
              @click="showPayModal = false; selectedPayment = null"
              class="text-gray-400 hover:text-gray-600 transition-colors duration-200"
            >
              <i class="fas fa-times text-xl"></i>
            </button>
          </div>

          <div v-if="selectedPayment" class="space-y-6">
            <!-- Payment Summary -->
            <div class="bg-gray-50 rounded-lg p-4">
              <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <span class="text-gray-500">Description:</span>
                  <p class="font-medium text-gray-900">{{ selectedPayment.description }}</p>
                </div>
                <div>
                  <span class="text-gray-500">Amount:</span>
                  <p class="font-bold text-green-600 text-lg">{{ formatCurrency(selectedPayment.amount) }}</p>
                </div>
                <div>
                  <span class="text-gray-500">Due Date:</span>
                  <p class="font-medium">{{ formatDate(selectedPayment.date_paid) }}</p>
                </div>
                <div>
                  <span class="text-gray-500">Status:</span>
                  <span :class="getStatusBadgeClass(selectedPayment.status)" class="px-2 py-1 rounded-full text-xs font-medium">
                    {{ selectedPayment.status }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Payment Form -->
            <div class="space-y-4">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                  <select 
                    v-model="paymentFormData.payment_method"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    required
                  >
                    <option value="cash">Cash</option>
                    <option value="bank-transfer">Bank Transfer</option>
                  </select>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Payment Date</label>
                  <input 
                    v-model="paymentFormData.payment_date"
                    type="date" 
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                    required
                  >
                </div>
              </div>

              <!-- Source Bank Account Selection for Bank Transfer -->
              <div v-if="showReadyPayBankAccountSelection" class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Select Source Bank Account</label>
                <select 
                  v-model="paymentFormData.bank_account_id"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                  required
                >
                  <option value="" disabled>Select source bank account</option>
                  <option v-for="account in bankAccounts" :key="account.account_id" :value="account.account_id">
                    {{ account.account_name }} - {{ account.account_number }} (Balance: {{ formatCurrency(account.current_balance) }})
                  </option>
                </select>
              </div>

              <!-- Recipient Bank Account Selection for Bank Transfer -->
              <div v-if="showReadyPayBankAccountSelection" class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Select Recipient Bank Account</label>
                <select 
                  v-model="paymentFormData.recipient_bank_account_id"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                  required
                >
                  <option value="" disabled>Select recipient bank account</option>
                  <option v-for="account in clientBankAccounts" :key="account.account_id" :value="account.account_id">
                    {{ account.account_name }} - {{ account.account_number }}
                  </option>
                </select>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                <textarea 
                  v-model="paymentFormData.notes"
                  rows="3"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
                  placeholder="Add any payment notes..."
                ></textarea>
              </div>
            </div>

            <!-- Actions -->
            <div class="flex gap-3 pt-4">
              <button
                type="button"
                @click="showPayModal = false; selectedPayment = null"
                class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-colors duration-200"
              >
                Cancel
              </button>
              <button
                @click="processReadyPayment"
                :disabled="processingPayment"
                class="flex-1 px-6 py-3 bg-gradient-to-r from-green-500 to-green-600 text-white rounded-lg font-medium hover:from-green-600 hover:to-green-700 transition-all duration-200 disabled:opacity-50"
              >
                <span v-if="!processingPayment">
                  <i class="fas fa-check-circle mr-2"></i>Confirm Payment
                </span>
                <span v-else>
                  <i class="fas fa-spinner fa-spin mr-2"></i>Processing...
                </span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.custom-toast {
  transform: translateX(100%);
}
</style>