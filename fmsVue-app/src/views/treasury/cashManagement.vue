<script setup>
import { ref, onMounted, computed, watch } from 'vue'

const API_BASE = 'http://127.0.0.1:8000/api';

// Import Toastify
import 'toastify-js/src/toastify.css'
import Toastify from 'toastify-js'

const totalBalance = ref(0)
const income = ref(0)
const expenses = ref(0)
const net = ref(0)
const accounts = ref([])
const recentActivity = ref([])
const allRecentActivity = ref([])
const reconciliationData = ref([])
const onHandMoney = ref(0)
const isLoading = ref(true)

const showAccountModal = ref(false)
const showSettingsModal = ref(false)
const showTransferModal = ref(false)
const showDepositModal = ref(false)
const showWithdrawalModal = ref(false)
const showAllActivityModal = ref(false)
const selectedAccount = ref({
  account_id: null,
  account_name: '',
  account_number: '',
  account_type: 'checking',
  bank_name: '',
  account_category: 'internal',
  current_balance: 0,
  balance_change: 0
})

const newAccount = ref({
  account_name: '',
  account_number: '',
  account_type: 'checking',
  bank_name: '',
  account_category: 'internal'
})

const transferData = ref({
  from_account_id: '',
  to_account_id: '',
  amount: '',
  description: ''
})

const depositData = ref({
  account_id: '',
  amount: '',
  description: ''
})

const withdrawalData = ref({
  account_id: '',
  amount: '',
  description: ''
})

// Toast notification function
const showToast = (message, type = 'info') => {
  const backgroundColors = {
    success: '#22c55e',
    error: '#ef4444',
    warning: '#f59e0b',
    info: '#3b82f6'
  }

  Toastify({
    text: message,
    duration: 3000,
    gravity: "top",
    position: "right",
    backgroundColor: backgroundColors[type],
    stopOnFocus: true,
  }).showToast();
}

// Computed property to check if main account exists
const hasMainAccount = computed(() => {
  return accounts.value.some(account => account?.account_type === 'main');
})

// Computed property to get available account types
const availableAccountTypes = computed(() => {
  const types = [
    { value: 'checking', label: 'Checking' },
    { value: 'savings', label: 'Savings' },
    { value: 'investment', label: 'Investment' },
    { value: 'client', label: 'Client' }
  ];
  
  // Add main account type only if no main account exists
  if (!hasMainAccount.value) {
    types.unshift({ value: 'main', label: 'Main' });
  }
  
  return types;
})

// Fetch all data
const fetchData = async () => {
  isLoading.value = true;
  try {
    const response = await fetch(`${API_BASE}/cash-management/overview`);
    if (!response.ok) {
      throw new Error('Network response was not ok');
    }
    const data = await response.json()
    
    totalBalance.value = data.total_balance || 0
    income.value = data.income || 0
    expenses.value = data.expenses || 0
    net.value = data.net || 0
    accounts.value = data.accounts || []
    recentActivity.value = data.recent_activity || []
    reconciliationData.value = data.reconciliation_data || []
    onHandMoney.value = data.on_hand_money || 0
  } catch (error) {
    console.error('Error fetching data:', error)
    // Set default values on error
    accounts.value = []
    recentActivity.value = []
    reconciliationData.value = []
    showToast('Error loading data. Please try again.', 'error')
  } finally {
    isLoading.value = false;
  }
}

// Fetch all recent activity
const fetchAllRecentActivity = async () => {
  try {
    const response = await fetch(`${API_BASE}/cash-management/recent-activity`);
    const data = await response.json()
    allRecentActivity.value = data || []
    showAllActivityModal.value = true
  } catch (error) {
    console.error('Error fetching all activity:', error)
    allRecentActivity.value = []
    showToast('Error loading activity data.', 'error')
  }
}

// Create new bank account
const createAccount = async () => {
  try {
    const response = await fetch(`${API_BASE}/cash-management/accounts`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(newAccount.value)
    });

    const responseData = await response.json();

    if (response.ok) {
      showAccountModal.value = false
      newAccount.value = {
        account_name: '',
        account_number: '',
        account_type: 'checking',
        bank_name: '',
        account_category: 'internal'
      }
      fetchData() // Refresh data
      showToast('Account created successfully', 'success')
    } else {
      showToast(responseData.error || 'Failed to create account', 'error')
    }
  } catch (error) {
    console.error('Error creating account:', error)
    showToast('Error creating account', 'error')
  }
}

// Update bank account
const updateAccount = async () => {
  try {
    const response = await fetch(`${API_BASE}/cash-management/accounts/${selectedAccount.value.account_id}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(selectedAccount.value)
    });

    const responseData = await response.json();

    if (response.ok) {
      showSettingsModal.value = false
      fetchData() // Refresh data
      showToast('Account updated successfully', 'success')
    } else {
      showToast(responseData.error || 'Failed to update account', 'error')
    }
  } catch (error) {
    console.error('Error updating account:', error)
    showToast('Error updating account', 'error')
  }
}

// Delete bank account
const deleteAccount = async (accountId) => {
  if (!accountId) {
    showToast('Invalid account ID', 'error');
    return;
  }
  
  if (confirm('Are you sure you want to delete this account? This action cannot be undone.')) {
    try {
      const response = await fetch(`${API_BASE}/cash-management/accounts/${accountId}`, {
        method: 'DELETE'
      });

      if (response.ok) {
        fetchData() // Refresh data
        showToast('Account deleted successfully', 'success')
      } else {
        const errorData = await response.json()
        showToast(errorData.error || 'Failed to delete account', 'error')
      }
    } catch (error) {
      console.error('Error deleting account:', error)
      showToast('Error deleting account', 'error')
    }
  }
}

// Open settings modal
const openSettingsModal = (account) => {
  if (!account) {
    console.error('No account provided to openSettingsModal');
    return;
  }
  selectedAccount.value = { ...account }
  showSettingsModal.value = true
}

// Transfer funds
const transferFunds = async () => {
  try {
    const response = await fetch(`${API_BASE}/cash-management/transfer`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(transferData.value)
    });

    if (response.ok) {
      showTransferModal.value = false
      transferData.value = {
        from_account_id: '',
        to_account_id: '',
        amount: '',
        description: ''
      }
      showToast('Transfer request submitted for accountant approval', 'success')
    } else {
      const errorData = await response.json()
      showToast(errorData.error || 'Failed to process transfer', 'error')
    }
  } catch (error) {
    console.error('Error processing transfer:', error)
    showToast('Error processing transfer', 'error')
  }
}

// Cash deposit
const cashDeposit = async () => {
  try {
    const response = await fetch(`${API_BASE}/cash-management/cash-deposit`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(depositData.value)
    });

    if (response.ok) {
      showDepositModal.value = false
      depositData.value = {
        account_id: '',
        amount: '',
        description: ''
      }
      showToast('Deposit request submitted for accountant approval', 'success')
    } else {
      const errorData = await response.json()
      showToast(errorData.error || 'Failed to process deposit', 'error')
    }
  } catch (error) {
    console.error('Error processing deposit:', error)
    showToast('Error processing deposit', 'error')
  }
}

// Cash withdrawal
const cashWithdrawal = async () => {
  try {
    const response = await fetch(`${API_BASE}/cash-management/cash-withdrawal`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(withdrawalData.value)
    });

    if (response.ok) {
      showWithdrawalModal.value = false
      withdrawalData.value = {
        account_id: '',
        amount: '',
        description: ''
      }
      showToast('Withdrawal request submitted for accountant approval', 'success')
    } else {
      const errorData = await response.json()
      showToast(errorData.error || 'Failed to process withdrawal', 'error')
    }
  } catch (error) {
    console.error('Error processing withdrawal:', error)
    showToast('Error processing withdrawal', 'error')
  }
}

// Reconcile account
const reconcileAccount = async (accountId) => {
  if (!accountId) {
    showToast('Please select an account to reconcile', 'warning');
    return;
  }
  
  try {
    const response = await fetch(`${API_BASE}/cash-management/reconcile`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        account_id: accountId
      })
    });

    if (response.ok) {
      fetchData() // Refresh data
      showToast('Account reconciled successfully', 'success')
    }
  } catch (error) {
    console.error('Error reconciling account:', error)
    showToast('Error reconciling account', 'error')
  }
}

// Open deposit modal
const openDepositModal = () => {
  if (accounts.value.length === 0) {
    showToast('No bank accounts available. Please create an account first.', 'warning');
    return;
  }
  showDepositModal.value = true;
}

// Open withdrawal modal
const openWithdrawalModal = () => {
  if (accounts.value.length === 0) {
    showToast('No bank accounts available. Please create an account first.', 'warning');
    return;
  }
  showWithdrawalModal.value = true;
}

onMounted(() => {
  fetchData()
})

watch(
  () => newAccount.value.account_type,
  (newType) => {
    if (newType === 'client') {
      newAccount.value.account_category = 'client'
    } else if (newAccount.value.account_category === 'client') {
      // Reset to internal only if previously client
      newAccount.value.account_category = 'internal'
    }
  }
)
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 p-6">
    <header class="mb-8">
      <h1 class="text-3xl font-bold text-gray-800">Bank Accounts & Cash Management</h1>
      <p class="text-gray-600 mt-2">Track multiple accounts, reconcile balances, and manage your finances</p>
    </header>

    <div v-if="isLoading" class="flex justify-center items-center py-12">
      <div class="text-center">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-500 mx-auto"></div>
        <p class="text-gray-600 mt-2">Loading data...</p>
      </div>
    </div>

    <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl shadow-md p-6">
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-semibold text-gray-700">Total Balance</h2>
            <span class="text-2xl font-bold text-green-600">₱{{ totalBalance.toLocaleString() }}</span>
          </div>
          <div class="grid grid-cols-4 gap-4">
            <div class="text-center p-3 bg-blue-50 rounded-lg">
              <p class="text-sm text-gray-600">Income</p>
              <p class="font-semibold text-green-500">₱{{ income.toLocaleString() }}</p>
            </div>
            <div class="text-center p-3 bg-blue-50 rounded-lg">
              <p class="text-sm text-gray-600">Expenses</p>
              <p class="font-semibold text-red-500">₱{{ expenses.toLocaleString() }}</p>
            </div>
            <div class="text-center p-3 bg-blue-50 rounded-lg">
              <p class="text-sm text-gray-600">Net</p>
              <p class="font-semibold text-blue-500">₱{{ net.toLocaleString() }}</p>
            </div>
            <div class="text-center p-3 bg-green-50 rounded-lg">
              <p class="text-sm text-gray-600">On-Hand Money</p>
              <p class="font-semibold text-green-600">₱{{ onHandMoney.toLocaleString() }}</p>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-xl shadow-md p-6">
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-semibold text-gray-700">Your Accounts</h2>
            <button 
              @click="showAccountModal = true"
              class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg flex items-center"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 5a1 1 0 011 1v3h3a1 1 0 110 2h-3v3a1 1 0 11-2 0v-3H6a1 1 0 110-2h3V6a1 1 0 011-1z" clip-rule="evenodd" />
              </svg>
              Add Account
            </button>
          </div>
          
          <!-- Internal Accounts -->
          <div class="mb-6">
            <h3 class="text-lg font-semibold text-gray-700 mb-3">Internal Bank Accounts</h3>
            <div class="space-y-4">
              <div 
                v-for="account in accounts.filter(acc => acc?.account_category === 'internal')" 
                :key="account?.account_id"
                class="flex items-center justify-between p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors"
              >
                <div class="flex items-center">
                  <div 
                    class="w-12 h-12 rounded-full flex items-center justify-center mr-4"
                    :class="{
                      'bg-blue-100': account?.account_type === 'checking',
                      'bg-green-100': account?.account_type === 'savings',
                      'bg-purple-100': account?.account_type === 'investment',
                      'bg-yellow-100': account?.account_type === 'main',
                      'bg-gray-100': account?.account_type === 'client'
                    }"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" :class="{
                      'text-blue-500': account?.account_type === 'checking',
                      'text-green-500': account?.account_type === 'savings',
                      'text-purple-500': account?.account_type === 'investment',
                      'text-yellow-500': account?.account_type === 'main',
                      'text-gray-500': account?.account_type === 'client'
                    }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                  </div>
                  <div>
                    <div class="flex items-center">
                      <h3 class="font-medium text-gray-800">{{ account?.account_name || 'Unnamed Account' }}</h3>
                      <span 
                        v-if="account?.account_type === 'main'"
                        class="ml-2 px-2 py-1 text-xs bg-yellow-100 text-yellow-800 rounded-full"
                      >
                        Main
                      </span>
                    </div>
                    <p class="text-sm text-gray-500">{{ account?.account_number || 'No number' }}</p>
                    <p class="text-xs text-gray-400">{{ account?.bank_name || 'No bank' }} • {{ account?.account_type || 'No type' }}</p>
                  </div>
                </div>
                <div class="flex items-center space-x-2">
                  <button 
                    @click="openSettingsModal(account)"
                    class="p-2 text-gray-400 hover:text-blue-500 transition-colors"
                    title="Settings"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    </svg>
                  </button>
                  <div class="text-right">
                    <p class="font-semibold text-gray-800">₱{{ (account?.current_balance || 0).toLocaleString() }}</p>
                    <p 
                      :class="(account?.balance_change || 0) >= 0 ? 'text-green-500' : 'text-red-500'"
                      class="text-sm"
                    >
                      {{ (account?.balance_change || 0) >= 0 ? '+' : '' }}₱{{ (account?.balance_change || 0).toLocaleString() }}
                    </p>
                  </div>
                </div>
              </div>
              <div v-if="accounts.filter(acc => acc?.account_category === 'internal').length === 0" class="text-center py-8 text-gray-500">
                No internal accounts found
              </div>
            </div>
          </div>

          <!-- Client Accounts -->
          <div>
            <h3 class="text-lg font-semibold text-gray-700 mb-3">Client Bank Accounts</h3>
            <div class="space-y-4">
              <div 
                v-for="account in accounts.filter(acc => acc?.account_category === 'client')" 
                :key="account?.account_id"
                class="flex items-center justify-between p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors"
              >
                <div class="flex items-center">
                  <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center mr-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                  </div>
                  <div>
                    <h3 class="font-medium text-gray-800">{{ account?.account_name || 'Unnamed Account' }}</h3>
                    <p class="text-sm text-gray-500">{{ account?.account_number || 'No number' }}</p>
                    <p class="text-xs text-gray-400">{{ account?.bank_name || 'No bank' }} • Client Account</p>
                  </div>
                </div>
                <div class="flex items-center space-x-2">
                  <button 
                    @click="openSettingsModal(account)"
                    class="p-2 text-gray-400 hover:text-blue-500 transition-colors"
                    title="Settings"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    </svg>
                  </button>
                  <div class="text-right">
                    <p 
                      :class="(account?.balance_change || 0) >= 0 ? 'text-green-500' : 'text-red-500'"
                      class="text-sm"
                    >
                      {{ (account?.balance_change || 0) >= 0 ? '+' : '' }}₱{{ (account?.balance_change || 0).toLocaleString() }}
                    </p>
                  </div>
                </div>
              </div>
              <div v-if="accounts.filter(acc => acc?.account_category === 'client').length === 0" class="text-center py-8 text-gray-500">
                No client accounts found
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-xl shadow-md p-6">
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-semibold text-gray-700">Recent Activity</h2>
            <button 
              @click="fetchAllRecentActivity"
              class="text-blue-500 hover:text-blue-600 text-sm font-medium"
            >
              View All
            </button>
          </div>
          <div class="space-y-3">
            <div 
              v-for="activity in recentActivity" 
              :key="activity?.id"
              class="flex items-center justify-between p-3 border border-gray-100 rounded-lg hover:bg-gray-50 transition-colors"
            >
              <div class="flex items-center">
                <div 
                  class="w-8 h-8 rounded-full flex items-center justify-center mr-3"
                  :class="activity?.type === 'income' ? 'bg-green-100' : 'bg-red-100'"
                >
                  <svg 
                    xmlns="http://www.w3.org/2000/svg" 
                    class="h-4 w-4" 
                    :class="activity?.type === 'income' ? 'text-green-500' : 'text-red-500'" 
                    fill="none" 
                    viewBox="0 0 24 24" 
                    stroke="currentColor"
                  >
                    <path 
                      v-if="activity?.type === 'income'" 
                      stroke-linecap="round" 
                      stroke-linejoin="round" 
                      stroke-width="2" 
                      d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" 
                    />
                    <path 
                      v-else 
                      stroke-linecap="round" 
                      stroke-linejoin="round" 
                      stroke-width="2" 
                      d="M19 14l-7 7m0 0l-7-7m7 7V3" 
                    />
                  </svg>
                </div>
                <div>
                  <p class="font-medium text-gray-800">{{ activity?.description || 'No description' }}</p>
                  <p class="text-xs text-gray-500">{{ new Date(activity?.date_recorded).toLocaleDateString() }}</p>
                </div>
              </div>
              <p 
                :class="activity?.type === 'income' ? 'text-green-500' : 'text-red-500'"
                class="font-semibold"
              >
                {{ activity?.type === 'income' ? '+' : '-' }}₱{{ (activity?.amount || 0).toLocaleString() }}
              </p>
            </div>
            <div v-if="recentActivity.length === 0" class="text-center py-4 text-gray-500">
              No recent activity
            </div>
          </div>
        </div>
      </div>

      <div class="space-y-6">
        <div class="bg-white rounded-xl shadow-md p-6">
          <h2 class="text-xl font-semibold text-gray-700 mb-4">Quick Actions</h2>
          <div class="space-y-3">
            <button 
              @click="showTransferModal = true"
              class="w-full bg-blue-500 hover:bg-blue-600 text-white py-3 px-4 rounded-lg flex items-center justify-center transition-colors"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10.293 15.707a1 1 0 010-1.414L14.586 10l-4.293-4.293a1 1 0 111.414-1.414l5 5a1 1 0 010 1.414l-5 5a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                <path fill-rule="evenodd" d="M3 10a1 1 0 011-1h10a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd" />
              </svg>
              Transfer Funds
            </button>
            <button 
              @click="openDepositModal"
              class="w-full bg-green-500 hover:bg-green-600 text-white py-3 px-4 rounded-lg flex items-center justify-center transition-colors"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z" clip-rule="evenodd" />
              </svg>
              Cash Deposit
            </button>
            <button 
              @click="openWithdrawalModal"
              class="w-full bg-yellow-500 hover:bg-yellow-600 text-white py-3 px-4 rounded-lg flex items-center justify-center transition-colors"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM7 9a1 1 0 000 2h6a1 1 0 100-2H7z" clip-rule="evenodd" />
              </svg>
              Cash Withdrawal
            </button>
          </div>
        </div>

        <div class="bg-white rounded-xl shadow-md p-6">
          <h2 class="text-xl font-semibold text-gray-700 mb-4">Reconciliation Status</h2>
          <div class="space-y-4">
            <div 
              v-for="account in reconciliationData" 
              :key="account?.account_id"
              class="flex items-center justify-between"
            >
              <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center mr-3">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-500" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                  </svg>
                </div>
                <div>
                  <p class="font-medium text-gray-800">{{ account?.account_name || 'Unnamed Account' }}</p>
                  <p class="text-sm text-gray-500">{{ account?.match_percentage || 0 }}% matched</p>
                </div>
              </div>
              <button 
                @click="reconcileAccount(account?.account_id)"
                class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-sm transition-colors"
              >
                Reconcile
              </button>
            </div>
            <div v-if="reconciliationData.length === 0" class="text-center py-4 text-gray-500">
              No reconciliation data
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Add Account Modal -->
    <div v-if="showAccountModal" class="fixed inset-0 bg-white/30 backdrop-blur-sm bg-opacity-50 flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-xl shadow-lg max-w-md w-full p-6 ">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-xl font-semibold text-gray-800">Add New Account</h3>
          <button @click="showAccountModal = false" class="text-gray-400 hover:text-gray-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        <form @submit.prevent="createAccount" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Account Name</label>
            <input 
              v-model="newAccount.account_name"
              type="text" 
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              placeholder="e.g., Main Business Account"
            >
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Account Number</label>
            <input 
              v-model="newAccount.account_number"
              type="text" 
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              placeholder="e.g., 1234567890"
            >
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Account Type</label>
            <select 
              v-model="newAccount.account_type"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
              <option v-for="type in availableAccountTypes" :key="type.value" :value="type.value">
                {{ type.label }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Bank Name</label>
            <input 
              v-model="newAccount.bank_name"
              type="text" 
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              placeholder="e.g., Chase Bank"
            >
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Account Category</label>
            <select 
              v-model="newAccount.account_category"
              :disabled="newAccount.account_type === 'client'"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent disabled:bg-gray-100 disabled:text-gray-500"
            >
              <option value="internal">Internal Account</option>
              <option value="client">Client Account</option>
            </select>
            
          </div>
          <div class="flex justify-end space-x-3 pt-4">
            <button 
              type="button" 
              @click="showAccountModal = false"
              class="px-4 py-2 text-gray-600 hover:text-gray-800 transition-colors"
            >
              Cancel
            </button>
            <button 
              type="submit"
              class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors"
            >
              Create Account
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Account Settings Modal -->
    <div v-if="showSettingsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-xl shadow-lg max-w-md w-full p-6">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-xl font-semibold text-gray-800">Account Settings</h3>
          <button @click="showSettingsModal = false" class="text-gray-400 hover:text-gray-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        <form @submit.prevent="updateAccount" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Account Name</label>
            <input 
              v-model="selectedAccount.account_name"
              type="text" 
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Account Number</label>
            <input 
              v-model="selectedAccount.account_number"
              type="text" 
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Account Type</label>
            <select 
              v-model="selectedAccount.account_type"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
              <option v-for="type in availableAccountTypes" :key="type.value" :value="type.value">
                {{ type.label }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Bank Name</label>
            <input 
              v-model="selectedAccount.bank_name"
              type="text" 
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Current Balance</label>
            <input 
              v-model="selectedAccount.current_balance"
              type="number" 
              step="0.01"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
          </div>
          <div class="flex justify-between pt-4">
            <button 
              type="button" 
              @click="deleteAccount(selectedAccount.account_id)"
              class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors"
            >
              Delete Account
            </button>
            <div class="flex space-x-3">
              <button 
                type="button" 
                @click="showSettingsModal = false"
                class="px-4 py-2 text-gray-600 hover:text-gray-800 transition-colors"
              >
                Cancel
              </button>
              <button 
                type="submit"
                class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors"
              >
                Save Changes
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Transfer Modal -->
    <div v-if="showTransferModal" class="fixed inset-0 backdrop-blur-lg bg-opacity-50 flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-xl shadow-lg max-w-md w-full p-6 border-4 border-blue-400">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-xl font-semibold text-gray-800">Transfer Funds</h3>
          <button @click="showTransferModal = false" class="text-gray-400 hover:text-gray-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        <form @submit.prevent="transferFunds" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">From Account</label>
            <select 
              v-model="transferData.from_account_id"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
              <option value="">Select Account</option>
              <option 
                v-for="account in accounts.filter(acc => acc?.account_category === 'internal')" 
                :key="account?.account_id" 
                :value="account?.account_id"
              >
                {{ account?.account_name }} ({{ account?.account_type }})
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">To Account</label>
            <select 
              v-model="transferData.to_account_id"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
              <option value="">Select Account</option>
              <option 
                v-for="account in accounts.filter(acc => acc?.account_category === 'internal')" 
                :key="account?.account_id" 
                :value="account?.account_id"
              >
                {{ account?.account_name }} ({{ account?.account_type }})
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Amount</label>
            <input 
              v-model="transferData.amount"
              type="number" 
              step="0.01"
              min="0.01"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              placeholder="0.00"
            >
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <input 
              v-model="transferData.description"
              type="text" 
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              placeholder="Transfer description"
            >
          </div>
          <div class="flex justify-end space-x-3 pt-4">
            <button 
              type="button" 
              @click="showTransferModal = false"
              class="px-4 py-2 text-gray-600 hover:text-gray-800 transition-colors"
            >
              Cancel
            </button>
            <button 
              type="submit"
              class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors"
            >
              Submit Transfer
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Deposit Modal -->
    <div v-if="showDepositModal" class="fixed inset-0 bg-white/30 backdrop-blur-sm bg-opacity-50 flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-xl shadow-lg max-w-md w-full p-6 ">

        <div class="flex justify-between items-center mb-4">
          <h3 class="text-xl font-semibold text-gray-800">Cash Deposit</h3>
          <button @click="showDepositModal = false" class="text-gray-400 hover:text-gray-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        <form @submit.prevent="cashDeposit" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">To Account</label>
            <select 
              v-model="depositData.account_id"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
              <option value="">Select Account</option>
              <option 
                v-for="account in accounts.filter(acc => acc?.account_category === 'internal')" 
                :key="account?.account_id" 
                :value="account?.account_id"
              >
                {{ account?.account_name }} ({{ account?.account_type }})
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Amount</label>
            <input 
              v-model="depositData.amount"
              type="number" 
              step="0.01"
              min="0.01"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              placeholder="0.00"
            >
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <input 
              v-model="depositData.description"
              type="text" 
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              placeholder="Deposit description"
            >
          </div>
          <div class="flex justify-end space-x-3 pt-4">
            <button 
              type="button" 
              @click="showDepositModal = false"
              class="px-4 py-2 text-gray-600 hover:text-gray-800 transition-colors"
            >
              Cancel
            </button>
            <button 
              type="submit"
              class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors"
            >
              Submit Deposit
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Withdrawal Modal -->
    <div v-if="showWithdrawalModal" class="fixed inset-0 bg-white/30 backdrop-blur-sm bg-opacity-50 flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-xl shadow-lg max-w-md w-full p-6">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-xl font-semibold text-gray-800">Cash Withdrawal</h3>
          <button @click="showWithdrawalModal = false" class="text-gray-400 hover:text-gray-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        <form @submit.prevent="cashWithdrawal" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">From Account</label>
            <select 
              v-model="withdrawalData.account_id"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            >
              <option value="">Select Account</option>
              <option 
                v-for="account in accounts.filter(acc => acc?.account_category === 'internal')" 
                :key="account?.account_id" 
                :value="account?.account_id"
              >
                {{ account?.account_name }} ({{ account?.account_type }})
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Amount</label>
            <input 
              v-model="withdrawalData.amount"
              type="number" 
              step="0.01"
              min="0.01"
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              placeholder="0.00"
            >
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <input 
              v-model="withdrawalData.description"
              type="text" 
              required
              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              placeholder="Withdrawal description"
            >
          </div>
          <div class="flex justify-end space-x-3 pt-4">
            <button 
              type="button" 
              @click="showWithdrawalModal = false"
              class="px-4 py-2 text-gray-600 hover:text-gray-800 transition-colors"
            >
              Cancel
            </button>
            <button 
              type="submit"
              class="px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition-colors"
            >
              Submit Withdrawal
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- All Activity Modal -->
    <div v-if="showAllActivityModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-xl shadow-lg max-w-4xl w-full max-h-[80vh] overflow-hidden">
        <div class="flex justify-between items-center p-6 border-b border-gray-200">
          <h3 class="text-xl font-semibold text-gray-800">All Recent Activity</h3>
          <button @click="showAllActivityModal = false" class="text-gray-400 hover:text-gray-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        <div class="overflow-y-auto max-h-[60vh] p-6">
          <div class="space-y-3">
            <div 
              v-for="activity in allRecentActivity" 
              :key="activity?.id"
              class="flex items-center justify-between p-3 border border-gray-100 rounded-lg hover:bg-gray-50 transition-colors"
            >
              <div class="flex items-center">
                <div 
                  class="w-8 h-8 rounded-full flex items-center justify-center mr-3"
                  :class="activity?.type === 'income' ? 'bg-green-100' : 'bg-red-100'"
                >
                  <svg 
                    xmlns="http://www.w3.org/2000/svg" 
                    class="h-4 w-4" 
                    :class="activity?.type === 'income' ? 'text-green-500' : 'text-red-500'" 
                    fill="none" 
                    viewBox="0 0 24 24" 
                    stroke="currentColor"
                  >
                    <path 
                      v-if="activity?.type === 'income'" 
                      stroke-linecap="round" 
                      stroke-linejoin="round" 
                      stroke-width="2" 
                      d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" 
                    />
                    <path 
                      v-else 
                      stroke-linecap="round" 
                      stroke-linejoin="round" 
                      stroke-width="2" 
                      d="M19 14l-7 7m0 0l-7-7m7 7V3" 
                    />
                  </svg>
                </div>
                <div>
                  <p class="font-medium text-gray-800">{{ activity?.description || 'No description' }}</p>
                  <p class="text-xs text-gray-500">{{ new Date(activity?.date_recorded).toLocaleDateString() }}</p>
                </div>
              </div>
              <p 
                :class="activity?.type === 'income' ? 'text-green-500' : 'text-red-500'"
                class="font-semibold"
              >
                {{ activity?.type === 'income' ? '+' : '-' }}₱{{ (activity?.amount || 0).toLocaleString() }}
              </p>
            </div>
            <div v-if="allRecentActivity.length === 0" class="text-center py-8 text-gray-500">
              No activity found
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style>
/* Toastify custom styles */
.toastify {
  border-radius: 8px;
  font-weight: 500;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.modal-content::-webkit-scrollbar {
  width: 6px;
}

.modal-content::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 3px;
}

.modal-content::-webkit-scrollbar-thumb {
  background: #c1c1c1;
  border-radius: 3px;
}

.modal-content::-webkit-scrollbar-thumb:hover {
  background: #a8a8a8;
}
</style>