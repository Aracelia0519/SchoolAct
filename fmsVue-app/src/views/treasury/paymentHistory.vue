<script setup>
import { ref, onMounted, reactive } from 'vue'

const API_BASE = 'http://127.0.0.1:8000/api';

// Reactive data
const stats = reactive({
  total: 0,
  completed: 0,
  pending: 0
})

const filters = reactive({
  dateRange: 'Last 30 days',
  transactionType: 'All Types',
  status: 'All Status',
  search: '',
  startDate: '',
  endDate: ''
})

const payments = ref([])
const pagination = reactive({
  current: 1,
  total: 0,
  perPage: 10,
  lastPage: 0
})
const isLoading = ref(false)
const selectedPayment = ref(null)
const showPaymentModal = ref(false)
const showCustomDateModal = ref(false)

// Fetch payment statistics
const fetchPaymentStats = async () => {
  try {
    const response = await fetch(`${API_BASE}/payment-history/stats`);
    if (!response.ok) throw new Error('Failed to fetch stats');
    const data = await response.json();
    
    stats.total = data.total_transactions || 0;
    stats.completed = data.completed_transactions || 0;
    stats.pending = data.pending_transactions || 0;
  } catch (error) {
    console.error('Error fetching payment stats:', error);
  }
}

// Fetch payment history with filters
const fetchPaymentHistory = async (page = 1) => {
  isLoading.value = true;
  try {
    const params = new URLSearchParams({
      page: page,
      per_page: pagination.perPage,
      date_range: filters.dateRange,
      transaction_type: filters.transactionType,
      status: filters.status,
      search: filters.search
    });

    // Add custom date range if selected
    if (filters.dateRange === 'Custom range' && filters.startDate && filters.endDate) {
      params.append('start_date', filters.startDate);
      params.append('end_date', filters.endDate);
    }

    const response = await fetch(`${API_BASE}/payment-history/transactions?${params}`);
    
    if (!response.ok) {
      const errorData = await response.json().catch(() => ({}));
      throw new Error(errorData.message || `HTTP error! status: ${response.status}`);
    }
    
    const data = await response.json();
    
    payments.value = data.payments || [];
    pagination.current = data.current_page || 1;
    pagination.total = data.total || 0;
    pagination.lastPage = data.last_page || 1;
  } catch (error) {
    console.error('Error fetching payment history:', error);
    alert(`Error loading transactions: ${error.message}`);
    payments.value = [];
  } finally {
    isLoading.value = false;
  }
}

// Fetch payment details - ENHANCED
const fetchPaymentDetails = async (transactionId) => {
  try {
    const response = await fetch(`${API_BASE}/payment-history/transaction/${transactionId}`);
    if (!response.ok) throw new Error('Failed to fetch transaction details');
    
    const data = await response.json();
    selectedPayment.value = data;
    showPaymentModal.value = true;
  } catch (error) {
    console.error('Error fetching transaction details:', error);
    alert('Failed to load transaction details');
  }
}

// Close modal
const closeModal = () => {
  showPaymentModal.value = false;
  selectedPayment.value = null;
}

// Print transaction details
const printTransactionDetails = () => {
  if (!selectedPayment.value) return;

  const printWindow = window.open('', '_blank');
  const currentDate = new Date().toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  });

  const printableContent = `
    <!DOCTYPE html>
    <html>
    <head>
      <title>Transaction Details - ${selectedPayment.value.id}</title>
      <style>
        @media print {
          @page {
            size: portrait;
            margin: 0.5in;
          }
          body {
            font-family: 'Arial', sans-serif;
            color: #000;
            background: white;
          }
          .no-print {
            display: none !important;
          }
        }
        body {
          font-family: Arial, sans-serif;
          color: #000;
          background: white;
          margin: 0;
          padding: 20px;
          line-height: 1.4;
        }
        .header {
          text-align: center;
          border-bottom: 2px solid #333;
          padding-bottom: 15px;
          margin-bottom: 20px;
        }
        .header h1 {
          margin: 0;
          color: #1f2937;
          font-size: 24px;
        }
        .header .subtitle {
          color: #6b7280;
          font-size: 14px;
        }
        .transaction-info {
          margin-bottom: 20px;
        }
        .info-grid {
          display: grid;
          grid-template-columns: repeat(2, 1fr);
          gap: 20px;
          margin-bottom: 20px;
        }
        .info-section {
          margin-bottom: 15px;
        }
        .info-section h3 {
          margin: 0 0 8px 0;
          color: #374151;
          font-size: 14px;
          font-weight: 600;
          text-transform: uppercase;
          letter-spacing: 0.5px;
        }
        .info-section p {
          margin: 0;
          color: #000;
          font-size: 14px;
        }
        .amount-highlight {
          font-size: 24px !important;
          font-weight: bold;
        }
        .amount-positive { color: #059669; }
        .amount-negative { color: #dc2626; }
        .status-badge {
          display: inline-block;
          padding: 4px 12px;
          border-radius: 20px;
          font-size: 12px;
          font-weight: 600;
        }
        .status-approved { background: #d1fae5; color: #065f46; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-paid { background: #d1fae5; color: #065f46; }
        .party-info {
          background: #f8fafc;
          border: 1px solid #e2e8f0;
          border-radius: 8px;
          padding: 15px;
          margin-top: 10px;
        }
        .notes-section {
          background: #f8fafc;
          border: 1px solid #e2e8f0;
          border-radius: 8px;
          padding: 15px;
          margin-top: 10px;
        }
        .footer {
          margin-top: 25px;
          padding-top: 15px;
          border-top: 1px solid #d1d5db;
          text-align: center;
          font-size: 10px;
          color: #6b7280;
        }
        .print-button {
          background: #059669;
          color: white;
          border: none;
          padding: 10px 20px;
          border-radius: 6px;
          cursor: pointer;
          font-size: 14px;
          margin: 20px auto;
          display: block;
        }
        .print-button:hover {
          background: #047857;
        }
      </style>
    </head>
    <body>
      <div class="header">
        <h1>Transaction Details</h1>
        <div class="subtitle">Generated on ${currentDate}</div>
      </div>

      <div class="transaction-info">
        <div class="info-grid">
          <div class="info-section">
            <h3>Transaction ID</h3>
            <p>${selectedPayment.value.id}</p>
          </div>
          <div class="info-section">
            <h3>Description</h3>
            <p>${getTransactionDescription(selectedPayment.value)}</p>
          </div>
          <div class="info-section">
            <h3>Amount</h3>
            <p class="amount-highlight ${getDisplayAmount(selectedPayment.value) > 0 ? 'amount-positive' : 'amount-negative'}">
              ${getDisplayAmount(selectedPayment.value) > 0 ? '+' : ''}${formatCurrency(Math.abs(getDisplayAmount(selectedPayment.value)))}
            </p>
          </div>
          <div class="info-section">
            <h3>Status</h3>
            <span class="status-badge status-${selectedPayment.value.status?.toLowerCase() || 'unknown'}">
              ${selectedPayment.value.status}
            </span>
          </div>
          <div class="info-section">
            <h3>Transaction Type</h3>
            <p>${getTransactionTypeDisplay(selectedPayment.value)}</p>
          </div>
          <div class="info-section">
            <h3>Transaction Date</h3>
            <p>${formatDateTime(getDisplayDate(selectedPayment.value))}</p>
          </div>
          <div class="info-section">
            <h3>Date Recorded</h3>
            <p>${formatDateTime(selectedPayment.value.date_recorded)}</p>
          </div>
          <div class="info-section">
            <h3>Tracking Number</h3>
            <p>${getTrackingNumber(selectedPayment.value)}</p>
          </div>
          <div class="info-section">
            <h3>Payment Method</h3>
            <p>${getPaymentMethod(selectedPayment.value)}</p>
          </div>
          <div class="info-section">
            <h3>Category</h3>
            <p>${getCategoryDisplay(selectedPayment.value)}</p>
          </div>
          ${selectedPayment.value.transaction_type === 'income' ? `
          <div class="info-section">
            <h3>Academic Period</h3>
            <p>${getAcademicPeriod(selectedPayment.value)}</p>
          </div>
          ` : ''}
        </div>

        <div class="info-section">
          <h3>${selectedPayment.value.transaction_type === 'expense' ? 'Vendor' : 'Student'} Information</h3>
          <div class="party-info">
            <p><strong>Name:</strong> ${getTransactionName(selectedPayment.value)}</p>
            ${selectedPayment.value.email ? `<p><strong>Email:</strong> ${selectedPayment.value.email}</p>` : ''}
            <p><strong>${getTransactionIdentifier(selectedPayment.value)} ID:</strong> ${selectedPayment.value.student_id || 'N/A'}</p>
          </div>
        </div>

        ${(selectedPayment.value.remarks || selectedPayment.value.payment_notes) ? `
        <div class="info-section">
          <h3>${selectedPayment.value.transaction_type === 'expense' ? 'Remarks' : 'Payment Notes'}</h3>
          <div class="notes-section">
            <p>${selectedPayment.value.remarks || selectedPayment.value.payment_notes}</p>
          </div>
        </div>
        ` : ''}
      </div>

      <div class="footer">
        <p>Report generated from School Management System</p>
        <p>Printed on: ${currentDate}</p>
      </div>

      <button class="print-button no-print" onclick="window.print()">Print This Document</button>
    </body>
    </html>
  `;

  printWindow.document.write(printableContent);
  printWindow.document.close();
  
  // Auto-print after a short delay
  setTimeout(() => {
    printWindow.print();
  }, 500);
}

// Apply filters
const applyFilters = () => {
  pagination.current = 1;
  fetchPaymentHistory();
}

// Reset filters
const resetFilters = () => {
  filters.dateRange = 'Last 30 days';
  filters.transactionType = 'All Types';
  filters.status = 'All Status';
  filters.search = '';
  filters.startDate = '';
  filters.endDate = '';
  pagination.current = 1;
  fetchPaymentHistory();
}

// Open custom date modal
const openCustomDateModal = () => {
  showCustomDateModal.value = true;
}

// Apply custom date range
const applyCustomDateRange = () => {
  if (filters.startDate && filters.endDate) {
    if (new Date(filters.startDate) > new Date(filters.endDate)) {
      alert('Start date cannot be after end date');
      return;
    }
    showCustomDateModal.value = false;
    applyFilters();
  } else {
    alert('Please select both start and end dates');
  }
}

// Handle date range change
const handleDateRangeChange = () => {
  if (filters.dateRange === 'Custom range') {
    openCustomDateModal();
  } else {
    applyFilters();
  }
}

// Pagination handlers
const goToPage = (page) => {
  if (page >= 1 && page <= pagination.lastPage) {
    pagination.current = page;
    fetchPaymentHistory(page);
  }
}

// Format currency
const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'PHP'
  }).format(amount);
}

// Format date
const formatDate = (dateString) => {
  if (!dateString) return 'N/A';
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  });
}

// Format date and time
const formatDateTime = (dateString) => {
  if (!dateString) return 'N/A';
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
}

// Get display date
const getDisplayDate = (payment) => {
  if (payment.transaction_type === 'income') {
    return payment.date_recorded || payment.date_paid;
  } else {
    return payment.date_paid || payment.date_recorded;
  }
}

// Get status color
const getStatusColor = (status) => {
  const colors = {
    'Approved': 'bg-green-100 text-green-800',
    'Completed': 'bg-green-100 text-green-800',
    'Pending': 'bg-yellow-100 text-yellow-800',
    'Rejected': 'bg-red-100 text-red-800',
    'Failed': 'bg-red-100 text-red-800',
    'Paid': 'bg-green-100 text-green-800'
  };
  return colors[status] || 'bg-gray-100 text-gray-800';
}

// Get transaction icon and color
const getTransactionIcon = (transactionType, amount) => {
  if (transactionType === 'expense') {
    return {
      icon: 'M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z',
      bgColor: 'bg-red-100',
      iconColor: 'text-red-600'
    };
  } else if (transactionType === 'income') {
    return {
      icon: 'M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z',
      bgColor: 'bg-green-100',
      iconColor: 'text-green-600'
    };
  } else {
    return {
      icon: 'M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z',
      bgColor: 'bg-gray-100',
      iconColor: 'text-gray-600'
    };
  }
}

// Get transaction description
const getTransactionDescription = (payment) => {
  if (payment.transaction_type === 'expense') {
    return `${payment.expense_category || 'Expense'} - ${payment.paid_to || 'Vendor'}`;
  } else {
    return payment.description || (payment.payment_category === 'tuition' ? 'Tuition Payment' : 'Income Payment');
  }
}

// Get student/vendor name
const getTransactionName = (payment) => {
  if (payment.transaction_type === 'expense') {
    return payment.paid_to || 'Vendor Payment';
  } else {
    const studentName = `${payment.first_name || ''} ${payment.last_name || ''}`.trim();
    return studentName || 'Student Payment';
  }
}

// Get identifier
const getTransactionIdentifier = (payment) => {
  if (payment.transaction_type === 'expense') {
    return 'Expense';
  } else {
    return payment.student_id || 'Student';
  }
}

// Get display amount
const getDisplayAmount = (payment) => {
  if (payment.transaction_type === 'expense') {
    return -Math.abs(payment.amount);
  } else {
    return Math.abs(payment.amount);
  }
}

// Get payment method for display
const getPaymentMethod = (payment) => {
  if (payment.source_type === 'expense') {
    return payment.expense_payment_method || 'N/A';
  } else if (payment.source_type === 'income') {
    return payment.income_payment_method || 'N/A';
  } else {
    return 'N/A';
  }
}

// Get transaction type for display
const getTransactionTypeDisplay = (payment) => {
  if (payment.transaction_type === 'income') {
    return 'Income';
  } else if (payment.transaction_type === 'expense') {
    return 'Expense';
  } else {
    return payment.transaction_type || 'Other';
  }
}

// Get tracking number
const getTrackingNumber = (payment) => {
  return payment.tracking_number || 'N/A';
}

// Get category display name
const getCategoryDisplay = (payment) => {
  if (payment.transaction_type === 'expense') {
    return payment.expense_category || 'General Expense';
  } else {
    return payment.payment_category === 'tuition' ? 'Tuition Fee' : 
           payment.payment_category || 'General Income';
  }
}

// Get school year and semester
const getAcademicPeriod = (payment) => {
  if (payment.school_year && payment.semester) {
    return `${payment.school_year} - ${payment.semester} Semester`;
  }
  return 'N/A';
}

// Export to PDF/Print function
const exportToPDF = () => {
  if (payments.value.length === 0) {
    alert('No data to export');
    return;
  }

  const printWindow = window.open('', '_blank');
  const currentDate = new Date().toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  });

  const totalIncome = payments.value
    .filter(p => p.transaction_type === 'income')
    .reduce((sum, p) => sum + Math.abs(p.amount), 0);
  
  const totalExpenses = payments.value
    .filter(p => p.transaction_type === 'expense')
    .reduce((sum, p) => sum + Math.abs(p.amount), 0);
  
  const netAmount = totalIncome - totalExpenses;

  const printableContent = `
    <!DOCTYPE html>
    <html>
    <head>
      <title>Payment History Report</title>
      <style>
        @media print {
          @page {
            size: portrait;
            margin: 0.5in;
          }
          body {
            font-family: 'Arial', sans-serif;
            color: #000;
            background: white;
          }
        }
        body {
          font-family: Arial, sans-serif;
          color: #000;
          background: white;
          margin: 0;
          padding: 20px;
          line-height: 1.4;
        }
        .header {
          text-align: center;
          border-bottom: 2px solid #333;
          padding-bottom: 15px;
          margin-bottom: 20px;
        }
        .header h1 {
          margin: 0;
          color: #1f2937;
          font-size: 24px;
        }
        .header .subtitle {
          color: #6b7280;
          font-size: 14px;
        }
        .summary {
          background: #f8fafc;
          border: 1px solid #e2e8f0;
          border-radius: 8px;
          padding: 15px;
          margin-bottom: 20px;
        }
        .summary-grid {
          display: grid;
          grid-template-columns: repeat(3, 1fr);
          gap: 15px;
          margin-bottom: 15px;
        }
        .summary-item {
          text-align: center;
          padding: 10px;
        }
        .summary-item .label {
          font-size: 12px;
          color: #6b7280;
          text-transform: uppercase;
        }
        .summary-item .value {
          font-size: 18px;
          font-weight: bold;
          color: #1f2937;
        }
        .financial-summary {
          background: #f0f9ff;
          border: 1px solid #bae6fd;
          border-radius: 6px;
          padding: 12px;
        }
        .financial-summary h3 {
          margin: 0 0 10px 0;
          color: #0369a1;
          font-size: 14px;
        }
        .financial-items {
          display: grid;
          grid-template-columns: repeat(3, 1fr);
          gap: 10px;
        }
        .financial-item {
          text-align: center;
        }
        .financial-item .label {
          font-size: 11px;
          color: #475569;
        }
        .financial-item .value {
          font-size: 14px;
          font-weight: bold;
        }
        .income { color: #059669; }
        .expense { color: #dc2626; }
        .net { color: #1d4ed8; }
        table {
          width: 100%;
          border-collapse: collapse;
          margin-top: 15px;
          font-size: 11px;
        }
        th {
          background: #1f2937;
          color: white;
          padding: 8px 6px;
          text-align: left;
          font-weight: bold;
          border: 1px solid #374151;
        }
        td {
          padding: 6px;
          border: 1px solid #d1d5db;
          vertical-align: top;
        }
        tr:nth-child(even) {
          background: #f9fafb;
        }
        .status-approved { color: #059669; font-weight: bold; }
        .status-pending { color: #d97706; font-weight: bold; }
        .status-rejected { color: #dc2626; font-weight: bold; }
        .amount-positive { color: #059669; font-weight: bold; }
        .amount-negative { color: #dc2626; font-weight: bold; }
        .footer {
          margin-top: 25px;
          padding-top: 15px;
          border-top: 1px solid #d1d5db;
          text-align: center;
          font-size: 10px;
          color: #6b7280;
        }
        .filters-info {
          background: #f3f4f6;
          padding: 10px;
          border-radius: 6px;
          margin-bottom: 15px;
          font-size: 11px;
        }
        .page-break {
          page-break-before: always;
        }
      </style>
    </head>
    <body>
      <div class="header">
        <h1>Payment History Report</h1>
        <div class="subtitle">Generated on ${currentDate}</div>
      </div>

      <div class="filters-info">
        <strong>Filters Applied:</strong><br>
        Date Range: ${filters.dateRange} | 
        Transaction Type: ${filters.transactionType} | 
        Status: ${filters.status} |
        Search: ${filters.search || 'None'}
      </div>

      <div class="summary">
        <div class="summary-grid">
          <div class="summary-item">
            <div class="label">Total Transactions</div>
            <div class="value">${stats.total.toLocaleString()}</div>
          </div>
          <div class="summary-item">
            <div class="label">Completed</div>
            <div class="value">${stats.completed.toLocaleString()}</div>
          </div>
          <div class="summary-item">
            <div class="label">Pending</div>
            <div class="value">${stats.pending.toLocaleString()}</div>
          </div>
        </div>
        
        <div class="financial-summary">
          <h3>Financial Summary</h3>
          <div class="financial-items">
            <div class="financial-item">
              <div class="label">Total Income</div>
              <div class="value income">${formatCurrency(totalIncome)}</div>
            </div>
            <div class="financial-item">
              <div class="label">Total Expenses</div>
              <div class="value expense">${formatCurrency(totalExpenses)}</div>
            </div>
            <div class="financial-item">
              <div class="label">Net Amount</div>
              <div class="value net">${formatCurrency(netAmount)}</div>
            </div>
          </div>
        </div>
      </div>

      <table>
        <thead>
          <tr>
            <th>Description</th>
            <th>Date</th>
            <th>Type</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Tracking #</th>
          </tr>
        </thead>
        <tbody>
          ${payments.value.map(payment => `
            <tr>
              <td>${getTransactionDescription(payment)}</td>
              <td>${formatDateTime(getDisplayDate(payment))}</td>
              <td>${getTransactionTypeDisplay(payment)}</td>
              <td class="${getDisplayAmount(payment) > 0 ? 'amount-positive' : 'amount-negative'}">
                ${getDisplayAmount(payment) > 0 ? '+' : ''}${formatCurrency(Math.abs(getDisplayAmount(payment)))}
              </td>
              <td class="status-${payment.status?.toLowerCase() || 'unknown'}">${payment.status}</td>
              <td>${getTrackingNumber(payment)}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>

      <div class="footer">
        <p>Report generated from School Management System | ${pagination.total} total transactions found</p>
        <p>Page 1 of 1</p>
      </div>
    </body>
    </html>
  `;

  printWindow.document.write(printableContent);
  printWindow.document.close();
  
  setTimeout(() => {
    printWindow.print();
    printWindow.close();
  }, 500);
}

// Initialize component
onMounted(() => {
  fetchPaymentStats();
  fetchPaymentHistory();
})
</script>

<template>
  <div class="h-screen bg-gradient-to-br from-blue-50 to-indigo-100 flex flex-col overflow-hidden">
    <!-- Header Section -->
    <div class="bg-white shadow-sm py-4 px-6">
      <div class="flex justify-between items-center">
        <div>
          <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Payment History</h1>
          <p class="text-gray-600 text-sm">View and manage all your transactions and expenses</p>
        </div>
        <button 
          @click="exportToPDF"
          class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-indigo-700 transition-colors duration-200 flex items-center"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd" />
          </svg>
          Export
        </button>
      </div>
    </div>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col overflow-hidden p-4">
      <!-- Stats Overview -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
        <div class="bg-white rounded-xl shadow-sm p-4 flex items-center">
          <div class="rounded-full bg-blue-100 p-3 mr-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <div>
            <p class="text-sm font-medium text-gray-500">Total Transactions</p>
            <p class="text-xl font-bold text-gray-800">{{ stats.total.toLocaleString() }}</p>
          </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4 flex items-center">
          <div class="rounded-full bg-green-100 p-3 mr-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <div>
            <p class="text-sm font-medium text-gray-500">Completed</p>
            <p class="text-xl font-bold text-gray-800">{{ stats.completed.toLocaleString() }}</p>
          </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm p-4 flex items-center">
          <div class="rounded-full bg-amber-100 p-3 mr-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <div>
            <p class="text-sm font-medium text-gray-500">Pending</p>
            <p class="text-xl font-bold text-gray-800">{{ stats.pending.toLocaleString() }}</p>
          </div>
        </div>
      </div>

      <!-- Filters Section -->
      <div class="bg-white rounded-xl shadow-sm p-4 mb-4">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
          <!-- Date Filter -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Date Range</label>
            <div class="relative">
              <select v-model="filters.dateRange" @change="handleDateRangeChange" class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm appearance-none">
                <option>Last 30 days</option>
                <option>Last 3 months</option>
                <option>Last 6 months</option>
                <option>Last year</option>
                <option>Custom range</option>
              </select>
              <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
              </div>
            </div>
          </div>

          <!-- Type Filter -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Transaction Type</label>
            <div class="relative">
              <select v-model="filters.transactionType" class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm appearance-none">
                <option>All Types</option>
                <option>Payment Received</option>
                <option>Payment Sent</option>
              </select>
              <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
              </div>
            </div>
          </div>

          <!-- Status Filter -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
            <div class="relative">
              <select v-model="filters.status" class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm appearance-none">
                <option>All Status</option>
                <option>Pending</option>
                <option>Approved</option>
                <option>Completed</option>
                <option>Rejected</option>
                <option>Paid</option>
              </select>
              <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
              </div>
            </div>
          </div>

          <!-- Search -->
          <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
            <div class="relative">
              <input 
                v-model="filters.search"
                type="text" 
                placeholder="Search transactions, students, vendors..."
                class="w-full px-3 py-2 pl-10 bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"
              >
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                </svg>
              </div>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex justify-end space-x-3 mt-4">
          <button 
            @click="resetFilters"
            class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors duration-200 text-sm font-medium"
          >
            Reset Filters
          </button>
          <button 
            @click="applyFilters"
            class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors duration-200 text-sm font-medium"
          >
            Search
          </button>
        </div>
      </div>

      <!-- Transactions Table -->
      <div class="bg-white rounded-xl shadow-sm flex-1 flex flex-col overflow-hidden">
        <!-- Loading State -->
        <div v-if="isLoading" class="flex items-center justify-center p-8">
          <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
          <span class="ml-3 text-gray-600">Loading transactions...</span>
        </div>

        <!-- Empty State -->
        <div v-else-if="payments.length === 0" class="flex flex-col items-center justify-center p-8 text-center">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <h3 class="text-lg font-medium text-gray-900 mb-2">No transactions found</h3>
          <p class="text-gray-500 mb-4">Try adjusting your search filters or date range</p>
          <button 
            @click="resetFilters"
            class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors duration-200 text-sm font-medium"
          >
            Reset Filters
          </button>
        </div>

        <!-- Transactions List -->
        <div v-else class="flex-1 overflow-auto">
          <div class="min-w-full">
            <div class="space-y-4 p-4">
              <div 
                v-for="payment in payments" 
                :key="payment.id"
                @click="fetchPaymentDetails(payment.id)"
                class="bg-white border border-gray-200 rounded-xl p-4 hover:shadow-md transition-all duration-200 cursor-pointer group"
              >
                <div class="flex items-center justify-between">
                  <div class="flex items-center space-x-4">
                    <!-- Transaction Icon -->
                    <div :class="[getTransactionIcon(payment.transaction_type, payment.amount).bgColor, 'rounded-lg p-3']">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" :class="getTransactionIcon(payment.transaction_type, payment.amount).iconColor" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="getTransactionIcon(payment.transaction_type, payment.amount).icon" />
                      </svg>
                    </div>

                    <!-- Transaction Details -->
                    <div class="flex-1 min-w-0">
                      <div class="flex items-center space-x-2 mb-1">
                        <h3 class="text-sm font-semibold text-gray-900 truncate">
                          {{ getTransactionDescription(payment) }}
                        </h3>
                        <span :class="[getStatusColor(payment.status), 'px-2 py-1 rounded-full text-xs font-medium']">
                          {{ payment.status }}
                        </span>
                      </div>
                      
                      <div class="flex items-center space-x-4 text-xs text-gray-500">
                        <span class="flex items-center">
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                          </svg>
                          {{ getTransactionName(payment) }}
                        </span>
                        <span class="flex items-center">
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                          </svg>
                          {{ formatDate(getDisplayDate(payment)) }}
                        </span>
                        <span class="flex items-center">
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                          </svg>
                          {{ getTrackingNumber(payment) }}
                        </span>
                      </div>
                    </div>
                  </div>

                  <!-- Amount -->
                  <div class="text-right">
                    <p class="text-lg font-bold" :class="getDisplayAmount(payment) > 0 ? 'text-green-600' : 'text-red-600'">
                      {{ getDisplayAmount(payment) > 0 ? '+' : '' }}{{ formatCurrency(Math.abs(getDisplayAmount(payment))) }}
                    </p>
                    <p class="text-xs text-gray-500 capitalize mt-1">
                      {{ getTransactionTypeDisplay(payment) }}
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="payments.length > 0" class="border-t border-gray-200 px-4 py-3">
          <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
              Showing {{ ((pagination.current - 1) * pagination.perPage) + 1 }} to 
              {{ Math.min(pagination.current * pagination.perPage, pagination.total) }} of 
              {{ pagination.total.toLocaleString() }} results
            </div>
            <div class="flex space-x-2">
              <button 
                @click="goToPage(pagination.current - 1)"
                :disabled="pagination.current === 1"
                class="px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                Previous
              </button>
              <button 
                @click="goToPage(pagination.current + 1)"
                :disabled="pagination.current === pagination.lastPage"
                class="px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                Next
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Payment Details Modal -->
    <div v-if="showPaymentModal && selectedPayment" class="fixed inset-0 bg-white/30 backdrop-blur-sm bg-opacity-50 flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <!-- Modal Header -->
        <div class="border-b border-gray-200 p-6">
          <div class="flex items-center justify-between">
            <h2 class="text-xl font-bold text-gray-900">Transaction Details</h2>
            <button @click="closeModal" class="text-gray-400 hover:text-gray-600 transition-colors duration-200">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Modal Content -->
        <div class="p-6 space-y-6">
          <!-- Transaction Overview -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Description</h3>
              <p class="text-lg font-semibold text-gray-900">{{ getTransactionDescription(selectedPayment) }}</p>
            </div>
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Amount</h3>
              <p class="text-2xl font-bold" :class="getDisplayAmount(selectedPayment) > 0 ? 'text-green-600' : 'text-red-600'">
                {{ getDisplayAmount(selectedPayment) > 0 ? '+' : '' }}{{ formatCurrency(Math.abs(getDisplayAmount(selectedPayment))) }}
              </p>
            </div>
          </div>

          <!-- Status and Type -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Status</h3>
              <span :class="[getStatusColor(selectedPayment.status), 'px-3 py-1 rounded-full text-sm font-medium']">
                {{ selectedPayment.status }}
              </span>
            </div>
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Transaction Type</h3>
              <p class="text-sm font-medium text-gray-900">{{ getTransactionTypeDisplay(selectedPayment) }}</p>
            </div>
          </div>

          <!-- Dates -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Transaction Date</h3>
              <p class="text-sm text-gray-900">{{ formatDateTime(getDisplayDate(selectedPayment)) }}</p>
            </div>
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Date Recorded</h3>
              <p class="text-sm text-gray-900">{{ formatDateTime(selectedPayment.date_recorded) }}</p>
            </div>
          </div>

          <!-- Tracking and Payment Method -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Tracking Number</h3>
              <p class="text-sm font-mono text-gray-900">{{ getTrackingNumber(selectedPayment) }}</p>
            </div>
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Payment Method</h3>
              <p class="text-sm text-gray-900">{{ getPaymentMethod(selectedPayment) }}</p>
            </div>
          </div>

          <!-- Category and Academic Period -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Category</h3>
              <p class="text-sm text-gray-900">{{ getCategoryDisplay(selectedPayment) }}</p>
            </div>
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Academic Period</h3>
              <p class="text-sm text-gray-900">{{ getAcademicPeriod(selectedPayment) }}</p>
            </div>
          </div>

          <!-- Student/Vendor Information -->
          <div>
            <h3 class="text-sm font-medium text-gray-500 mb-2">
              {{ selectedPayment.transaction_type === 'expense' ? 'Vendor' : 'Student' }} Information
            </h3>
            <div class="bg-gray-50 rounded-lg p-4">
              <p class="text-sm font-medium text-gray-900">{{ getTransactionName(selectedPayment) }}</p>
              <p v-if="selectedPayment.email" class="text-sm text-gray-600 mt-1">{{ selectedPayment.email }}</p>
              <p class="text-xs text-gray-500 mt-2">{{ getTransactionIdentifier(selectedPayment) }} ID: {{ selectedPayment.student_id || 'N/A' }}</p>
            </div>
          </div>

          <!-- Notes/Remarks -->
          <div v-if="selectedPayment.remarks || selectedPayment.payment_notes">
            <h3 class="text-sm font-medium text-gray-500 mb-2">
              {{ selectedPayment.transaction_type === 'expense' ? 'Remarks' : 'Payment Notes' }}
            </h3>
            <div class="bg-gray-50 rounded-lg p-4">
              <p class="text-sm text-gray-900">{{ selectedPayment.remarks || selectedPayment.payment_notes }}</p>
            </div>
          </div>
        </div>

        <!-- Modal Footer -->
        <div class="border-t border-gray-200 p-6">
          <div class="flex justify-end space-x-3">
            <button 
              @click="closeModal"
              class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors duration-200 text-sm font-medium"
            >
              Close
            </button>
            <button 
              @click="printTransactionDetails"
              class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors duration-200 text-sm font-medium flex items-center"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
              </svg>
              Print Details
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Custom Date Range Modal -->
    <div v-if="showCustomDateModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
      <div class="bg-white rounded-2xl max-w-md w-full">
        <!-- Modal Header -->
        <div class="border-b border-gray-200 p-6">
          <h2 class="text-xl font-bold text-gray-900">Custom Date Range</h2>
        </div>

        <!-- Modal Content -->
        <div class="p-6 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Start Date</label>
            <input 
              v-model="filters.startDate"
              type="date" 
              class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"
            >
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">End Date</label>
            <input 
              v-model="filters.endDate"
              type="date" 
              class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"
            >
          </div>
        </div>

        <!-- Modal Footer -->
        <div class="border-t border-gray-200 p-6">
          <div class="flex justify-end space-x-3">
            <button 
              @click="showCustomDateModal = false"
              class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors duration-200 text-sm font-medium"
            >
              Cancel
            </button>
            <button 
              @click="applyCustomDateRange"
              class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors duration-200 text-sm font-medium"
            >
              Apply Date Range
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template> 