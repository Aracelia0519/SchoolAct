<script setup>
import { ref, onMounted, watch } from 'vue'

const API_BASE = 'http://127.0.0.1:8000/api';

const timePeriods = ['Today', 'This Week', 'This Month', 'This Quarter', 'This Year']
const selectedPeriod = ref('This Month')

// Dynamic data refs
const cashFlowData = ref({
  income: 0,
  expenses: 0,
  netFlow: 0,
  incomeChange: 0,
  expensesChange: 0
})

const outstandingBalances = ref([])
const chartData = ref([])
const loading = ref(false)
const financialOverview = ref({
  total_income: 0,
  total_expenses: 0,
  net_cash_flow: 0,
  total_bank_balance: 0,
  current_period: {
    school_year: '2025-2026',
    semester: '1st',
    period: 'This Month'
  }
})

// Report modal state
const isReportModalOpen = ref(false)
const currentReport = ref(null)
const reportData = ref(null)
const isReportLoading = ref(false)

// Reports list
const reports = ref([
  {
    type: 'official-treasury-report',
    title: 'Official Treasury Transactions Report',
    description: 'Comprehensive treasury transactions with official formatting',
    icon: `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
    </svg>`
  },
  {
    type: 'official-invoices-report',
    title: 'Official Invoices Report',
    description: 'Complete invoices listing with official report format',
    icon: `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
    </svg>`
  }
])

// Icons (same as before)
const BalanceIcon = `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>`
const ReportIcon = `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>`
const ViewIcon = `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>`
const CloseIcon = `<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>`
const PrintIcon = `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>`

// Fetch all data
const fetchTreasuryData = async () => {
  loading.value = true;
  try {
    await Promise.all([
      fetchCashFlow(),
      fetchOutstandingBalances(),
      fetchCashFlowTrend(),
      fetchFinancialOverview()
    ]);
  } catch (error) {
    console.error('Error fetching treasury data:', error);
    // Don't show alert for individual API failures, just log
  } finally {
    loading.value = false;
  }
};

// Fetch cash flow data
const fetchCashFlow = async () => {
  try {
    const response = await fetch(`${API_BASE}/treasury-reports/cash-flow?period=${selectedPeriod.value}`);
    if (!response.ok) throw new Error('Failed to fetch cash flow data');
    
    const result = await response.json();
    if (result.success) {
      cashFlowData.value = result;
    } else {
      throw new Error(result.message);
    }
  } catch (error) {
    console.error('Error fetching cash flow:', error);
    // Use cash flow data from financial overview if available
    if (financialOverview.value.total_income) {
      cashFlowData.value = {
        income: financialOverview.value.total_income,
        expenses: financialOverview.value.total_expenses,
        netFlow: financialOverview.value.net_cash_flow,
        incomeChange: 0,
        expensesChange: 0
      };
    }
  }
};

// Fetch outstanding balances
const fetchOutstandingBalances = async () => {
  try {
    const response = await fetch(`${API_BASE}/treasury-reports/outstanding-balances?period=${selectedPeriod.value}`);
    if (!response.ok) throw new Error('Failed to fetch outstanding balances');
    
    const result = await response.json();
    if (result.success) {
      outstandingBalances.value = Array.isArray(result.data) ? result.data : [];
    } else {
      throw new Error(result.message);
    }
  } catch (error) {
    console.error('Error fetching outstanding balances:', error);
    outstandingBalances.value = [];
  }
};

// Fetch cash flow trend for chart
const fetchCashFlowTrend = async () => {
  try {
    const response = await fetch(`${API_BASE}/treasury-reports/cash-flow-trend?period=${selectedPeriod.value}`);
    if (!response.ok) throw new Error('Failed to fetch cash flow trend');
    
    const result = await response.json();
    if (result.success) {
      chartData.value = Array.isArray(result.data) ? result.data : [];
    } else {
      throw new Error(result.message);
    }
  } catch (error) {
    console.error('Error fetching cash flow trend:', error);
    chartData.value = [];
  }
};

// Fetch financial overview
const fetchFinancialOverview = async () => {
  try {
    const response = await fetch(`${API_BASE}/treasury-reports/financial-overview?period=${selectedPeriod.value}`);
    if (!response.ok) throw new Error('Failed to fetch financial overview');
    
    const result = await response.json();
    if (result.success) {
      financialOverview.value = result.data;
      // Update report dates dynamically
      updateReportDates();
    } else {
      throw new Error(result.message);
    }
  } catch (error) {
    console.error('Error fetching financial overview:', error);
    // Set default values if API fails
    financialOverview.value = {
      total_income: cashFlowData.value.income || 0,
      total_expenses: cashFlowData.value.expenses || 0,
      net_cash_flow: cashFlowData.value.netFlow || 0,
      total_bank_balance: 0,
      current_period: {
        school_year: '2025-2026',
        semester: '1st',
        period: selectedPeriod.value
      }
    };
  }
};

// Fetch report data dynamically
const fetchReportData = async (reportType) => {
  isReportLoading.value = true;
  try {
    const response = await fetch(`${API_BASE}/treasury-reports/${reportType}?period=${selectedPeriod.value}`);
    if (!response.ok) throw new Error(`Failed to fetch ${reportType} data`);
    
    const result = await response.json();
    if (result.success) {
      reportData.value = result.data;
    } else {
      throw new Error(result.message);
    }
  } catch (error) {
    console.error(`Error fetching ${reportType}:`, error);
    alert(`Failed to load ${reportType} data`);
  } finally {
    isReportLoading.value = false;
  }
};

// Update report dates dynamically
const updateReportDates = () => {
  const now = new Date();
  reports.value.forEach(report => {
    report.lastUpdated = formatDate(now);
  });
};

// Export report
const exportReport = async () => {
  try {
    const response = await fetch(`${API_BASE}/treasury-reports/export`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        period: selectedPeriod.value
      })
    });
    
    if (!response.ok) throw new Error('Failed to export report');
    
    const data = await response.json();
    alert(`Report exported successfully: ${data.filename}`);
  } catch (error) {
    console.error('Error exporting report:', error);
    alert('Failed to export report');
  }
};

// Report modal functions
const viewReport = async (report) => {
  currentReport.value = report;
  isReportModalOpen.value = true;
  await fetchReportData(report.type);
};

const closeReportModal = () => {
  isReportModalOpen.value = false;
  currentReport.value = null;
  reportData.value = null;
};

const printReport = () => {
  // Create print styles
  const printStyles = `
    @media print {
      body * {
        visibility: hidden;
      }
      #report-print-area, #report-print-area * {
        visibility: visible;
      }
      #report-print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        max-width: 100%;
      }
      .no-print {
        display: none !important;
      }
      .print-break {
        page-break-after: always;
      }
      .print-break-before {
        page-break-before: always;
      }
      .print-avoid-break {
        page-break-inside: avoid;
      }
    }
  `;

  // Create a style element for print
  const style = document.createElement('style');
  style.innerHTML = printStyles;
  document.head.appendChild(style);

  // Get the report modal content
  const reportContent = document.querySelector('.bg-white.rounded-xl.shadow-2xl');
  
  if (reportContent) {
    // Create a clone for printing
    const printClone = reportContent.cloneNode(true);
    printClone.id = 'report-print-area';
    
    // Add print-specific classes
    const buttons = printClone.querySelectorAll('button');
    buttons.forEach(button => button.classList.add('no-print'));
    
    // Add header with school information
    const printHeader = document.createElement('div');
    printHeader.className = 'print-header p-6 border-b border-gray-300 no-print';
    printHeader.innerHTML = `
      <div class="text-center mb-4">
        <h1 class="text-2xl font-bold">UNIVERSITY OF SAN AGUSTIN</h1>
        <h2 class="text-xl font-semibold">TREASURY DEPARTMENT</h2>
        <p class="text-lg">Official Financial Report</p>
      </div>
      <div class="flex justify-between text-sm">
        <div>
          <p><strong>Report:</strong> ${currentReport.value?.title}</p>
          <p><strong>Period:</strong> ${selectedPeriod.value}</p>
        </div>
        <div>
          <p><strong>Date Generated:</strong> ${new Date().toLocaleDateString()}</p>
          <p><strong>School Year:</strong> ${financialOverview.value.current_period?.school_year || '2025-2026'}</p>
        </div>
      </div>
    `;
    
    printClone.insertBefore(printHeader, printClone.firstChild);
    
    // Create a temporary container for printing
    const printContainer = document.createElement('div');
    printContainer.style.cssText = 'position: fixed; left: -10000px; top: 0;';
    printContainer.appendChild(printClone);
    document.body.appendChild(printContainer);
    
    // Print and clean up
    window.print();
    
    // Remove temporary elements after printing
    setTimeout(() => {
      document.body.removeChild(printContainer);
      document.head.removeChild(style);
    }, 500);
  } else {
    // Fallback to regular print if modal content not found
    window.print();
  }
};

// Formatting functions
const formatCurrency = (amount) => {
  return `₱${parseFloat(amount || 0).toLocaleString()}`;
};

const formatDate = (dateString) => {
  if (!dateString) return 'N/A';
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  });
};

const formatDateLong = (dateString) => {
  if (!dateString) return 'N/A';
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  });
};

const getTypeBadgeClass = (type) => {
  return type === 'income' 
    ? 'bg-green-100 text-green-800' 
    : 'bg-red-100 text-red-800';
};

const getStatusBadgeClass = (status) => {
  if (!status) return 'bg-gray-100 text-gray-800';
  
  switch (status.toLowerCase()) {
    case 'approved':
    case 'paid':
      return 'bg-green-100 text-green-800';
    case 'pending':
    case 'sent':
    case 'draft':
      return 'bg-yellow-100 text-yellow-800';
    case 'rejected':
    case 'overdue':
    case 'cancelled':
      return 'bg-red-100 text-red-800';
    default:
      return 'bg-gray-100 text-gray-800';
  }
};

// Calculate totals
const totalOutstanding = ref(0);

const calculateTotals = () => {
  const outstandingArray = Array.isArray(outstandingBalances.value) ? outstandingBalances.value : [];
  
  totalOutstanding.value = outstandingArray.reduce((sum, balance) => {
    const amount = parseFloat(balance.amount || balance.outstanding_amount || 0);
    return sum + (isNaN(amount) ? 0 : amount);
  }, 0);
};

// Watch for data changes to calculate totals
watch([outstandingBalances], () => {
  calculateTotals();
}, { deep: true });

// Watch for period changes
watch(selectedPeriod, () => {
  fetchTreasuryData();
});

// Initialize on mount
onMounted(() => {
  fetchTreasuryData();
});
</script>

<template>
  <div class="min-h-screen bg-gray-50 p-6">
    <!-- Header -->
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-gray-900">Treasury Reports</h1>
      <p class="text-gray-600 mt-2">Cash flow summaries, outstanding balances, and official reports</p>
      <div v-if="financialOverview.current_period" class="mt-2 text-sm text-blue-600">
        {{ financialOverview.current_period.school_year }} - {{ financialOverview.current_period.semester }} Semester • {{ financialOverview.current_period.period }}
      </div>
    </div>

    <!-- Time Period Selector -->
    <div class="flex items-center justify-between mb-8">
      <div class="flex space-x-2">
        <button
          v-for="period in timePeriods"
          :key="period"
          @click="selectedPeriod = period"
          class="px-4 py-2 rounded-lg transition-all duration-200"
          :class="selectedPeriod === period 
            ? 'bg-blue-600 text-white shadow-lg' 
            : 'bg-white text-gray-700 hover:bg-gray-100 border'"
          :disabled="loading"
        >
          {{ period }}
        </button>
      </div>
      <button 
        @click="exportReport"
        class="bg-white border border-gray-300 px-4 py-2 rounded-lg hover:bg-gray-50 flex items-center space-x-2"
        :disabled="loading"
      >
        <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        <span>{{ loading ? 'Loading...' : 'Export Report' }}</span>
      </button>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center py-12">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
    </div>

    <!-- Financial Overview Cards -->
    <div v-else class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
      <!-- Total Income Card -->
      <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-600 text-sm font-medium">Total Income</p>
            <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ formatCurrency(financialOverview.total_income) }}</h3>
            <p class="text-green-600 text-sm mt-1">All approved income</p>
          </div>
          <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
          </div>
        </div>
      </div>

      <!-- Total Expenses Card -->
      <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-red-500">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-600 text-sm font-medium">Total Expenses</p>
            <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ formatCurrency(financialOverview.total_expenses) }}</h3>
            <p class="text-red-600 text-sm mt-1">Paid expenses only</p>
          </div>
          <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
            </svg>
          </div>
        </div>
      </div>

      <!-- Net Cash Flow Card -->
      <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-600 text-sm font-medium">Net Cash Flow</p>
            <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ formatCurrency(financialOverview.net_cash_flow) }}</h3>
            <p class="text-blue-600 text-sm mt-1" v-if="financialOverview.net_cash_flow >= 0">Positive cash flow</p>
            <p class="text-red-600 text-sm mt-1" v-else>Negative cash flow</p>
          </div>
          <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
          </div>
        </div>
      </div>

      <!-- Bank Balance Card -->
      <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-600 text-sm font-medium">Bank Balance</p>
            <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ formatCurrency(financialOverview.total_bank_balance) }}</h3>
            <p class="text-purple-600 text-sm mt-1">Total across all accounts</p>
          </div>
          <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
            </svg>
          </div>
        </div>
      </div>
    </div>

    <!-- Charts and Tables Grid -->
    <div v-if="!loading" class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      <!-- Cash Flow Chart -->
      <div class="bg-white rounded-xl shadow-lg p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Cash Flow Trend - Paid Transactions (in thousands)</h3>
        <div class="h-64 flex items-end space-x-4 justify-between">
          <div v-for="(data, index) in chartData" :key="index" class="flex flex-col items-center flex-1">
            <div class="flex flex-col items-center space-y-2 w-full">
              <div class="flex items-end space-x-1 w-full justify-center" style="height: 120px;">
                <div 
                  class="w-full bg-green-200 rounded-t transition-all duration-500" 
                  :style="{ height: Math.max(data.income || 0, 5) + 'px' }"
                  :title="'Income: ' + formatCurrency((data.income || 0) * 1000)"
                ></div>
                <div 
                  class="w-full bg-red-200 rounded-t transition-all duration-500" 
                  :style="{ height: Math.max(data.expenses || 0, 5) + 'px' }"
                  :title="'Expenses (Paid): ' + formatCurrency((data.expenses || 0) * 1000)"
                ></div>
              </div>
              <span class="text-xs text-gray-600">{{ data.month || 'N/A' }}</span>
            </div>
          </div>
        </div>
        <div class="flex justify-center space-x-4 mt-4">
          <div class="flex items-center">
            <div class="w-3 h-3 bg-green-400 rounded-full mr-2"></div>
            <span class="text-sm text-gray-600">Income</span>
          </div>
          <div class="flex items-center">
            <div class="w-3 h-3 bg-red-400 rounded-full mr-2"></div>
            <span class="text-sm text-gray-600">Expenses (Paid)</span>
          </div>
        </div>
      </div>

      <!-- Outstanding Balances -->
      <div class="bg-white rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-semibold text-gray-900">Outstanding Balances</h3>
          <span class="text-red-600 font-semibold">{{ formatCurrency(totalOutstanding) }} Total</span>
        </div>
        <div class="space-y-3">
          <div v-for="(balance, index) in outstandingBalances" :key="index" class="flex items-center justify-between p-3 border rounded-lg hover:bg-gray-50">
            <div>
              <p class="font-medium text-gray-900">{{ balance.client || 'Unknown Client' }}</p>
              <p class="text-sm text-gray-600">Due: {{ formatDate(balance.due_date) }}</p>
            </div>
            <div class="text-right">
              <p class="font-semibold text-gray-900">{{ formatCurrency(balance.amount || balance.outstanding_amount) }}</p>
              <span class="text-xs px-2 py-1 rounded-full" 
                    :class="balance.status === 'Overdue' ? 'bg-red-100 text-red-800' : 
                           balance.status === 'Due Soon' ? 'bg-yellow-100 text-yellow-800' : 
                           'bg-blue-100 text-blue-800'">
                {{ balance.status || 'Pending' }}
              </span>
            </div>
          </div>
          <div v-if="outstandingBalances.length === 0" class="text-center py-4 text-gray-500">
            No outstanding balances found
          </div>
        </div>
      </div>

      <!-- Official Reports Section -->
      <div class="bg-white rounded-xl shadow-lg p-6 lg:col-span-2">
        <div class="flex items-center justify-between mb-6">
          <h3 class="text-lg font-semibold text-gray-900">Official Treasury Reports</h3>
          <span class="text-blue-600 font-semibold">Comprehensive Financial Reports</span>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-6">
          <!-- Official Treasury Transactions Report -->
          <div class="bg-white rounded-lg md:rounded-xl shadow overflow-hidden">
            <div class="p-4 md:p-6">
              <div class="flex items-center justify-between mb-3 md:mb-4">
                <div class="flex items-center space-x-2 md:space-x-3">
                  <div class="text-blue-600" v-html="BalanceIcon"></div>
                  <h3 class="text-lg md:text-xl font-semibold text-gray-900">Official Treasury Transactions Report</h3>
                </div>
                <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full">Updated: {{ reports.find(r => r.type === 'official-treasury-report')?.lastUpdated }}</span>
              </div>
              <p class="text-gray-600 text-sm md:text-base mb-4 md:mb-6">Comprehensive treasury transactions with official formatting</p>
              <div class="flex flex-wrap gap-2">
                <button 
                  @click="viewReport(reports.find(r => r.type === 'official-treasury-report'))"
                  class="flex items-center space-x-1 bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded-lg text-xs md:text-sm font-medium transition-colors"
                >
                  <span v-html="ViewIcon"></span>
                  <span>View Report</span>
                </button>
              </div>
            </div>
          </div>

          <!-- Official Invoices Report -->
          <div class="bg-white rounded-lg md:rounded-xl shadow overflow-hidden">
            <div class="p-4 md:p-6">
              <div class="flex items-center justify-between mb-3 md:mb-4">
                <div class="flex items-center space-x-2 md:space-x-3">
                  <div class="text-green-600" v-html="ReportIcon"></div>
                  <h3 class="text-lg md:text-xl font-semibold text-gray-900">Official Invoices Report</h3>
                </div>
                <span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full">Updated: {{ reports.find(r => r.type === 'official-invoices-report')?.lastUpdated }}</span>
              </div>
              <p class="text-gray-600 text-sm md:text-base mb-4 md:mb-6">Complete invoices listing with official report format</p>
              <div class="flex flex-wrap gap-2">
                <button 
                  @click="viewReport(reports.find(r => r.type === 'official-invoices-report'))"
                  class="flex items-center space-x-1 bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded-lg text-xs md:text-sm font-medium transition-colors"
                >
                  <span v-html="ViewIcon"></span>
                  <span>View Report</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Report Modal -->
    <div v-if="isReportModalOpen" class="fixed inset-0 backdrop-blur-lg bg-opacity-50 flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-xl shadow-2xl max-w-6xl w-full max-h-[90vh] overflow-hidden">
        <!-- Modal Header -->
        <div class="flex items-center justify-between p-4 md:p-6 border-b border-gray-200 bg-gradient-to-r from-blue-600 to-purple-600 text-white">
          <div class="flex items-center space-x-3">
            <div v-html="currentReport?.icon"></div>
            <div>
              <h2 class="text-lg md:text-xl font-bold">{{ currentReport?.title }}</h2>
              <p class="text-blue-100 text-sm">{{ currentReport?.description }}</p>
            </div>
          </div>
          <button 
            @click="closeReportModal"
            class="text-white hover:text-blue-200 transition-colors p-1 rounded-full hover:bg-white hover:bg-opacity-20"
          >
            <span v-html="CloseIcon"></span>
          </button>
        </div>

        <!-- Modal Content -->
        <div class="p-4 md:p-6 overflow-y-auto max-h-[calc(90vh-80px)]">
          <div v-if="isReportLoading" class="flex justify-center items-center py-8">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
          </div>

          <div v-else-if="reportData">
            <!-- Report Header -->
            <div class="bg-gray-50 rounded-lg p-4 mb-6">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div>
                  <span class="font-semibold text-gray-600">Period:</span>
                  <span class="ml-2 text-gray-900">{{ selectedPeriod }}</span>
                </div>
                <div>
                  <span class="font-semibold text-gray-600">Date Range:</span>
                  <span class="ml-2 text-gray-900">
                    {{ formatDateLong(reportData.period.start) }} - {{ formatDateLong(reportData.period.end) }}
                  </span>
                </div>
                <div>
                  <span class="font-semibold text-gray-600">Generated:</span>
                  <span class="ml-2 text-gray-900">{{ formatDateLong(reportData.report_metadata.generated_at) }}</span>
                </div>
              </div>
            </div>

            <!-- Treasury Transactions Report Content -->
            <div v-if="currentReport?.type === 'official-treasury-report'">
              <!-- Summary Cards -->
              <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4 border-l-4 border-green-500">
                  <p class="text-sm font-medium text-gray-600">Total Income</p>
                  <p class="text-xl font-bold text-gray-900">{{ formatCurrency(reportData.summary.total_income) }}</p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 border-l-4 border-red-500">
                  <p class="text-sm font-medium text-gray-600">Total Expenses</p>
                  <p class="text-xl font-bold text-gray-900">{{ formatCurrency(reportData.summary.total_expenses) }}</p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 border-l-4 border-blue-500">
                  <p class="text-sm font-medium text-gray-600">Net Balance</p>
                  <p class="text-xl font-bold text-gray-900">{{ formatCurrency(reportData.summary.total_income - reportData.summary.total_expenses) }}</p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 border-l-4 border-purple-500">
                  <p class="text-sm font-medium text-gray-600">Total Transactions</p>
                  <p class="text-xl font-bold text-gray-900">{{ reportData.summary.total_transactions }}</p>
                </div>
              </div>

              <!-- Transactions Table -->
              <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-4 py-3 md:px-6 md:py-4 border-b border-gray-200">
                  <h3 class="text-lg font-semibold text-gray-900">Transaction Details</h3>
                </div>
                <div class="overflow-x-auto">
                  <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                      <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                      </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                      <tr v-for="transaction in reportData.transactions" :key="transaction.id">
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ formatDate(transaction.date_recorded) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                          <span :class="['inline-flex px-2 py-1 text-xs font-medium rounded-full', getTypeBadgeClass(transaction.type)]">
                            {{ transaction.type }}
                          </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">{{ transaction.detailed_description || transaction.description }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm font-medium" :class="transaction.type === 'income' ? 'text-green-600' : 'text-red-600'">
                          {{ formatCurrency(transaction.amount) }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                          <span :class="['inline-flex px-2 py-1 text-xs font-medium rounded-full', getStatusBadgeClass(transaction.status)]">
                            {{ transaction.status }}
                          </span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <!-- Invoices Report Content -->
            <div v-else-if="currentReport?.type === 'official-invoices-report'">
              <!-- Summary Cards -->
              <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4 border-l-4 border-green-500">
                  <p class="text-sm font-medium text-gray-600">Total Amount</p>
                  <p class="text-xl font-bold text-gray-900">{{ formatCurrency(reportData.summary.total_amount) }}</p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 border-l-4 border-blue-500">
                  <p class="text-sm font-medium text-gray-600">Total Invoices</p>
                  <p class="text-xl font-bold text-gray-900">{{ reportData.summary.total_invoices }}</p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 border-l-4 border-purple-500">
                  <p class="text-sm font-medium text-gray-600">Paid Amount</p>
                  <p class="text-xl font-bold text-gray-900">{{ formatCurrency(reportData.summary.total_paid) }}</p>
                </div>
                <div class="bg-white rounded-lg shadow p-4 border-l-4 border-orange-500">
                  <p class="text-sm font-medium text-gray-600">Pending Amount</p>
                  <p class="text-xl font-bold text-gray-900">{{ formatCurrency(reportData.summary.total_pending) }}</p>
                </div>
              </div>

              <!-- Invoices Table -->
              <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-4 py-3 md:px-6 md:py-4 border-b border-gray-200">
                  <h3 class="text-lg font-semibold text-gray-900">Invoice Details</h3>
                </div>
                <div class="overflow-x-auto">
                  <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                      <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice #</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Recipient</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                      </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                      <tr v-for="invoice in reportData.invoices" :key="invoice.id">
                        <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">{{ invoice.invoice_number }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ formatDate(invoice.invoice_date) }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">{{ invoice.recipient_name }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-green-600">{{ formatCurrency(invoice.amount) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                          <span :class="['inline-flex px-2 py-1 text-xs font-medium rounded-full', getStatusBadgeClass(invoice.status)]">
                            {{ invoice.status }}
                          </span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Modal Footer -->
        <div class="flex justify-between items-center p-4 md:p-6 border-t border-gray-200 bg-gray-50">
          <div class="text-sm text-gray-500">
            Report ID: {{ reportData?.report_metadata?.report_id || 'N/A' }}
          </div>
          <div class="flex space-x-3">
            <button 
              @click="printReport"
              class="flex items-center space-x-2 bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors"
            >
              <span v-html="PrintIcon"></span>
              <span>Print/Download</span>
            </button>
            <button 
              @click="closeReportModal"
              class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors"
            >
              Close
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>