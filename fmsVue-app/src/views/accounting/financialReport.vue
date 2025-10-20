<script setup>
import { ref, onMounted, computed } from 'vue'

const API_BASE = 'http://127.0.0.1:8000/api';

// SVG Icons
const ReportIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
</svg>`

const BalanceIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
</svg>`

const DownloadIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
</svg>`

const ViewIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
</svg>`

const CalendarIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
</svg>`

const CloseIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
</svg>`

const PrintIcon = `
<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
</svg>`

// Reactive data
const selectedPeriod = ref('')
const periodOptions = ref([])
const financialData = ref({
  revenue: 0,
  expenses: 0,
  netIncome: 0,
  growth: 0
})

const reports = ref([])
const isLoading = ref(false)
const isReportModalOpen = ref(false)
const currentReport = ref(null)
const reportData = ref(null)
const isReportLoading = ref(false)

// Computed properties
const revenueChange = computed(() => financialData.value.revenue > 0 ? '+12.5% from last period' : 'No data available')
const expensesChange = computed(() => financialData.value.expenses > 0 ? '+8.2% from last period' : 'No data available')
const netIncomeChange = computed(() => financialData.value.netIncome > 0 ? '+15.3% from last period' : 'No data available')
const growthStatus = computed(() => financialData.value.growth > 0 ? 'Steady growth trajectory' : 'Monitoring required')

// Methods
const fetchPeriodOptions = async () => {
  try {
    const response = await fetch(`${API_BASE}/financial-reports/period-options`);
    if (!response.ok) throw new Error('Failed to fetch period options');
    
    const data = await response.json();
    if (data.success) {
      periodOptions.value = data.data;
      if (periodOptions.value.length > 0) {
        selectedPeriod.value = periodOptions.value[0];
      }
    }
  } catch (error) {
    console.error('Error fetching period options:', error);
    // Set default options if fetch fails
    periodOptions.value = ['2024 Q1', '2023 Q4', '2023 Q3', '2023 Q2'];
    selectedPeriod.value = periodOptions.value[0];
  }
}

const fetchDashboardData = async () => {
  if (!selectedPeriod.value) return;
  
  isLoading.value = true;
  try {
    const response = await fetch(`${API_BASE}/financial-reports/dashboard-data?period=${encodeURIComponent(selectedPeriod.value)}`);
    if (!response.ok) throw new Error('Failed to fetch dashboard data');
    
    const data = await response.json();
    if (data.success) {
      financialData.value = data.data;
    }
  } catch (error) {
    console.error('Error fetching dashboard data:', error);
    alert('Failed to load financial data');
  } finally {
    isLoading.value = false;
  }
}

const fetchFinancialReports = async () => {
  if (!selectedPeriod.value) return;
  
  try {
    const response = await fetch(`${API_BASE}/financial-reports/reports-list?period=${encodeURIComponent(selectedPeriod.value)}`);
    if (!response.ok) throw new Error('Failed to fetch financial reports');
    
    const data = await response.json();
    if (data.success) {
      // Add icons to reports based on type
      reports.value = data.data.map(report => {
        let icon = ReportIcon;
        switch (report.type) {
          case 'official-treasury-report':
            icon = BalanceIcon;
            break;
          case 'official-invoices-report':
            icon = ReportIcon;
            break;
        }
        return { ...report, icon };
      });
    }
  } catch (error) {
    console.error('Error fetching financial reports:', error);
    alert('Failed to load financial reports');
  }
}

const downloadReport = async (report) => {
  try {
    const response = await fetch(`${API_BASE}/financial-reports/download/${report.type}?period=${encodeURIComponent(selectedPeriod.value)}`);
    if (!response.ok) throw new Error('Failed to download report');
    
    const data = await response.json();
    if (data.success) {
      console.log('Report download initiated:', data.report);
      alert(`Report "${report.title}" downloaded successfully for ${selectedPeriod.value}`);
    }
  } catch (error) {
    console.error('Error downloading report:', error);
    alert('Failed to download report');
  }
}

const viewReport = async (report) => {
  isReportModalOpen.value = true;
  currentReport.value = report;
  isReportLoading.value = true;
  
  try {
    const response = await fetch(`${API_BASE}/financial-reports/report-data/${report.type}?period=${encodeURIComponent(selectedPeriod.value)}`);
    if (!response.ok) throw new Error('Failed to fetch report data');
    
    const data = await response.json();
    if (data.success) {
      reportData.value = data.data;
    }
  } catch (error) {
    console.error('Error fetching report data:', error);
    alert('Failed to load report data');
  } finally {
    isReportLoading.value = false;
  }
}

const closeReportModal = () => {
  isReportModalOpen.value = false;
  currentReport.value = null;
  reportData.value = null;
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 0
  }).format(amount)
}

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

const formatDateLong = (dateString) => {
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const getStatusBadgeClass = (status) => {
  switch (status?.toLowerCase()) {
    case 'approved':
    case 'paid':
      return 'bg-green-100 text-green-800';
    case 'pending':
    case 'sent':
      return 'bg-yellow-100 text-yellow-800';
    case 'rejected':
    case 'overdue':
      return 'bg-red-100 text-red-800';
    case 'draft':
      return 'bg-gray-100 text-gray-800';
    default:
      return 'bg-gray-100 text-gray-800';
  }
}

const getTypeBadgeClass = (type) => {
  switch (type?.toLowerCase()) {
    case 'income':
      return 'bg-green-100 text-green-800';
    case 'expense':
      return 'bg-red-100 text-red-800';
    default:
      return 'bg-gray-100 text-gray-800';
  }
}

const handlePeriodChange = () => {
  fetchDashboardData();
  fetchFinancialReports();
}

// Print/Download function using CSS
const printReport = () => {
  const printWindow = window.open('', '_blank');
  const reportTitle = currentReport.value?.title || 'Financial Report';
  
  const printContent = `
    <!DOCTYPE html>
    <html>
    <head>
      <title>${reportTitle} - ${selectedPeriod.value}</title>
      <style>
        @media print {
          @page {
            size: A4;
            margin: 0.5in;
          }
          
          body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.4;
            color: #333;
            margin: 0;
            padding: 0;
          }
          
          .print-header {
            text-align: center;
            border-bottom: 3px double #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
          }
          
          .school-name {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
            color: #1f2937;
          }
          
          .report-title {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #374151;
          }
          
          .period-info {
            font-size: 16px;
            color: #6b7280;
            margin-bottom: 15px;
          }
          
          .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 30px;
          }
          
          .summary-card {
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            background: #f9fafb;
          }
          
          .summary-label {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 5px;
            text-transform: uppercase;
            font-weight: 600;
          }
          
          .summary-value {
            font-size: 18px;
            font-weight: bold;
            color: #111827;
          }
          
          .table-container {
            margin-bottom: 30px;
          }
          
          .section-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #374151;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 5px;
          }
          
          table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
          }
          
          th {
            background-color: #f3f4f6;
            border: 1px solid #d1d5db;
            padding: 8px 12px;
            text-align: left;
            font-weight: 600;
            color: #374151;
          }
          
          td {
            border: 1px solid #e5e7eb;
            padding: 8px 12px;
          }
          
          .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
          }
          
          .badge-income { background-color: #dcfce7; color: #166534; }
          .badge-expense { background-color: #fee2e2; color: #991b1b; }
          .badge-paid { background-color: #dcfce7; color: #166534; }
          .badge-pending { background-color: #fef3c7; color: #92400e; }
          .badge-overdue { background-color: #fee2e2; color: #991b1b; }
          .badge-draft { background-color: #f3f4f6; color: #374151; }
          
          .text-green { color: #166534; }
          .text-red { color: #991b1b; }
          
          .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #d1d5db;
            text-align: center;
            font-size: 11px;
            color: #6b7280;
          }
          
          .no-print { display: none !important; }
        }
        
        @media screen {
          body { background: white; padding: 20px; }
        }
      </style>
    </head>
    <body>
      <div class="print-header">
        <div class="school-name">Private College School</div>
        <div class="report-title">${currentReport.value?.title}</div>
        <div class="period-info">
          Period: ${selectedPeriod.value} | 
          Generated: ${new Date().toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
          })}
        </div>
      </div>
      
      ${generatePrintContent()}
      
      <div class="footer">
        Confidential Financial Report - Private College School<br>
        Generated on ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}
      </div>
    </body>
    </html>
  `;
  
  printWindow.document.write(printContent);
  printWindow.document.close();
  
  // Wait for content to load before printing
  setTimeout(() => {
    printWindow.print();
    printWindow.onafterprint = () => {
      printWindow.close();
    };
  }, 500);
}

const generatePrintContent = () => {
  if (!reportData.value) return '<p>No data available</p>';
  
  if (currentReport.value?.type === 'official-treasury-report') {
    return `
      <div class="summary-grid">
        <div class="summary-card">
          <div class="summary-label">Total Income</div>
          <div class="summary-value">${formatCurrency(reportData.value.summary.total_income)}</div>
        </div>
        <div class="summary-card">
          <div class="summary-label">Total Expenses</div>
          <div class="summary-value">${formatCurrency(reportData.value.summary.total_expenses)}</div>
        </div>
        <div class="summary-card">
          <div class="summary-label">Net Balance</div>
          <div class="summary-value">${formatCurrency(reportData.value.summary.total_income - reportData.value.summary.total_expenses)}</div>
        </div>
        <div class="summary-card">
          <div class="summary-label">Total Transactions</div>
          <div class="summary-value">${reportData.value.summary.total_transactions}</div>
        </div>
      </div>
      
      <div class="table-container">
        <div class="section-title">Transaction Details</div>
        <table>
          <thead>
            <tr>
              <th>Date</th>
              <th>Type</th>
              <th>Description</th>
              <th>Amount</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            ${reportData.value.transactions.map(transaction => `
              <tr>
                <td>${formatDate(transaction.date_recorded)}</td>
                <td>
                  <span class="badge badge-${transaction.type.toLowerCase()}">
                    ${transaction.type}
                  </span>
                </td>
                <td>${transaction.description}</td>
                <td class="${transaction.type === 'income' ? 'text-green' : 'text-red'}">
                  ${formatCurrency(transaction.amount)}
                </td>
                <td>
                  <span class="badge badge-${transaction.status.toLowerCase()}">
                    ${transaction.status}
                  </span>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    `;
  } else if (currentReport.value?.type === 'official-invoices-report') {
    return `
      <div class="summary-grid">
        <div class="summary-card">
          <div class="summary-label">Total Amount</div>
          <div class="summary-value">${formatCurrency(reportData.value.summary.total_amount)}</div>
        </div>
        <div class="summary-card">
          <div class="summary-label">Total Invoices</div>
          <div class="summary-value">${reportData.value.summary.total_invoices}</div>
        </div>
        <div class="summary-card">
          <div class="summary-label">Paid Amount</div>
          <div class="summary-value">${formatCurrency(reportData.value.summary.total_paid)}</div>
        </div>
        <div class="summary-card">
          <div class="summary-label">Pending Amount</div>
          <div class="summary-value">${formatCurrency(reportData.value.summary.total_pending)}</div>
        </div>
      </div>
      
      <div class="table-container">
        <div class="section-title">Invoice Details</div>
        <table>
          <thead>
            <tr>
              <th>Invoice #</th>
              <th>Date</th>
              <th>Recipient</th>
              <th>Amount</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            ${reportData.value.invoices.map(invoice => `
              <tr>
                <td>${invoice.invoice_number}</td>
                <td>${formatDate(invoice.invoice_date)}</td>
                <td>${invoice.recipient_name}</td>
                <td class="text-green">${formatCurrency(invoice.amount)}</td>
                <td>
                  <span class="badge badge-${invoice.status.toLowerCase()}">
                    ${invoice.status}
                  </span>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    `;
  }
  
  return '<p>Report format not supported for printing</p>';
}

const exportAllData = () => {
  alert('Export all data feature would be implemented here');
}

const scheduleReports = () => {
  alert('Report scheduling feature would be implemented here');
}

// Lifecycle
onMounted(async () => {
  await fetchPeriodOptions();
  await fetchDashboardData();
  await fetchFinancialReports();
})
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 p-4">
    <!-- Header -->
    <div class="w-full h-full">
      <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 md:mb-6 gap-3">
        <div class="w-full md:w-auto">
          <h1 class="text-2xl md:text-4xl font-bold text-gray-900 mb-1 md:mb-2">Financial Reports</h1>
          <p class="text-base md:text-lg text-gray-600">Private College School - Comprehensive Financial Reporting</p>
        </div>
        <div class="flex items-center w-full md:w-auto">
          <div class="relative w-full md:w-auto">
            <select 
              v-model="selectedPeriod" 
              @change="handlePeriodChange"
              class="w-full appearance-none bg-white border border-gray-300 rounded-lg px-3 py-2 pr-8 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm md:text-base"
              :disabled="isLoading"
            >
              <option v-for="period in periodOptions" :key="period" :value="period">{{ period }}</option>
            </select>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700" v-html="CalendarIcon"></div>
          </div>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" class="flex justify-center items-center py-8">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-500"></div>
      </div>

      <!-- Key Metrics -->
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4 mb-4 md:mb-6">
        <div class="bg-white rounded-lg md:rounded-xl shadow p-3 md:p-4 border-l-4 border-green-500 h-full">
          <div class="flex items-center justify-between h-full">
            <div class="w-full">
              <p class="text-xs md:text-sm font-medium text-gray-600">Total Revenue</p>
              <p class="text-lg md:text-2xl font-bold text-gray-900 mt-1">{{ formatCurrency(financialData.revenue) }}</p>
              <div class="mt-1 md:mt-2">
                <span class="text-xs md:text-sm text-green-600 font-medium">{{ revenueChange }}</span>
              </div>
            </div>
            <div class="text-green-500 ml-2 flex-shrink-0" v-html="BalanceIcon"></div>
          </div>
        </div>

        <div class="bg-white rounded-lg md:rounded-xl shadow p-3 md:p-4 border-l-4 border-red-500 h-full">
          <div class="flex items-center justify-between h-full">
            <div class="w-full">
              <p class="text-xs md:text-sm font-medium text-gray-600">Total Expenses</p>
              <p class="text-lg md:text-2xl font-bold text-gray-900 mt-1">{{ formatCurrency(financialData.expenses) }}</p>
              <div class="mt-1 md:mt-2">
                <span class="text-xs md:text-sm text-red-600 font-medium">{{ expensesChange }}</span>
              </div>
            </div>
            <div class="text-red-500 ml-2 flex-shrink-0" v-html="ReportIcon"></div>
          </div>
        </div>

        <div class="bg-white rounded-lg md:rounded-xl shadow p-3 md:p-4 border-l-4 border-blue-500 h-full">
          <div class="flex items-center justify-between h-full">
            <div class="w-full">
              <p class="text-xs md:text-sm font-medium text-gray-600">Net Income</p>
              <p class="text-lg md:text-2xl font-bold text-gray-900 mt-1">{{ formatCurrency(financialData.netIncome) }}</p>
              <div class="mt-1 md:mt-2">
                <span class="text-xs md:text-sm text-blue-600 font-medium">{{ netIncomeChange }}</span>
              </div>
            </div>
            <div class="text-blue-500 ml-2 flex-shrink-0" v-html="BalanceIcon"></div>
          </div>
        </div>

        <div class="bg-white rounded-lg md:rounded-xl shadow p-3 md:p-4 border-l-4 border-purple-500 h-full">
          <div class="flex items-center justify-between h-full">
            <div class="w-full">
              <p class="text-xs md:text-sm font-medium text-gray-600">Growth Rate</p>
              <p class="text-lg md:text-2xl font-bold text-gray-900 mt-1">{{ financialData.growth }}%</p>
              <div class="mt-1 md:mt-2">
                <span class="text-xs md:text-sm text-purple-600 font-medium">{{ growthStatus }}</span>
              </div>
            </div>
            <div class="text-purple-500 ml-2 flex-shrink-0" v-html="ReportIcon"></div>
          </div>
        </div>
      </div>


      <!-- Financial Reports Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-6">
        <!-- Official Treasury Transactions Report -->
        <div class="bg-white rounded-lg md:rounded-xl shadow overflow-hidden">
          <div class="p-4 md:p-6">
            <div class="flex items-center justify-between mb-3 md:mb-4">
              <div class="flex items-center space-x-2 md:space-x-3">
                <div class="text-blue-600" v-html="BalanceIcon"></div>
                <h3 class="text-lg md:text-xl font-semibold text-gray-900">Official Treasury Transactions Report</h3>
              </div>
              <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full">Updated: Oct 14, 2025</span>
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
              <span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full">Updated: Oct 14, 2025</span>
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
                        <td class="px-4 py-3 text-sm text-gray-900">{{ transaction.description }}</td>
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

<style scoped>
/* Print-specific styles */
@media print {
  body * {
    visibility: hidden;
  }
  .report-modal, .report-modal * {
    visibility: visible;
  }
  .report-modal {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
  }
}
</style>