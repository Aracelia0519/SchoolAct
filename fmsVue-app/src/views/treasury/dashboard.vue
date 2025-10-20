<script setup>
import { ref, onMounted } from 'vue';

const API_BASE = 'http://127.0.0.1:8000/api';

// Reactive data
const dashboardData = ref({
  summary: {
    total_balance: 0,
    cash_inflows: 0,
    cash_outflows: 0,
    pending_payments: 0,
    inflow_change: 0,
    outflow_change: 0
  },
  bank_accounts: [],
  recent_transactions: [],
  pending_payments_list: [],
  cash_flow_data: {
    months: [],
    inflows: [],
    outflows: []
  },
  current_period: {
    school_year: '',
    semester: ''
  }
});

const loading = ref(true);
const error = ref(null);
const chartPeriod = ref('monthly'); // 'monthly', 'quarterly', 'yearly'

// Fetch dashboard data
const fetchDashboardData = async () => {
  try {
    loading.value = true;
    const response = await fetch(`${API_BASE}/treasury-dashboard/data`);
    
    if (!response.ok) throw new Error('Failed to fetch dashboard data');
    
    const result = await response.json();
    
    if (result.success) {
      dashboardData.value = result.data;
    } else {
      throw new Error(result.message);
    }
  } catch (err) {
    console.error('Error fetching dashboard data:', err);
    error.value = err.message;
  } finally {
    loading.value = false;
  }
};

// Fetch cash flow trend data
const fetchCashFlowTrend = async (period = 'monthly') => {
  try {
    const response = await fetch(`${API_BASE}/treasury-dashboard/cash-flow-trend?period=${period}`);
    
    if (!response.ok) throw new Error('Failed to fetch cash flow trend');
    
    const result = await response.json();
    
    if (result.success) {
      dashboardData.value.cash_flow_data = result.data;
    } else {
      throw new Error(result.message);
    }
  } catch (err) {
    console.error('Error fetching cash flow trend:', err);
    // Fallback to default data if API fails
    generateFallbackChartData(period);
  }
};

// Generate fallback chart data if API fails
const generateFallbackChartData = (period) => {
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const quarters = ['Q1', 'Q2', 'Q3', 'Q4'];
  const years = ['2021', '2022', '2023', '2024', '2025'];
  
  let labels = [];
  let inflows = [];
  let outflows = [];
  
  if (period === 'monthly') {
    labels = months.slice(0, 6); // Last 6 months
    labels.forEach(() => {
      inflows.push(Math.floor(Math.random() * 120000) + 80000);
      outflows.push(Math.floor(Math.random() * 100000) + 60000);
    });
  } else if (period === 'quarterly') {
    labels = quarters;
    quarters.forEach(() => {
      inflows.push(Math.floor(Math.random() * 350000) + 250000);
      outflows.push(Math.floor(Math.random() * 300000) + 200000);
    });
  } else {
    labels = years.slice(0, 5); // Last 5 years
    years.slice(0, 5).forEach(() => {
      inflows.push(Math.floor(Math.random() * 1200000) + 1000000);
      outflows.push(Math.floor(Math.random() * 1000000) + 800000);
    });
  }
  
  dashboardData.value.cash_flow_data = {
    months: labels,
    inflows: inflows,
    outflows: outflows
  };
};

// Change chart period
const changeChartPeriod = (period) => {
  chartPeriod.value = period;
  fetchCashFlowTrend(period);
};

// Format currency
const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0
  }).format(amount);
};

// Format percentage
const formatPercentage = (value) => {
  return `${value >= 0 ? '+' : ''}${value.toFixed(1)}%`;
};

// Get percentage color
const getPercentageColor = (value) => {
  return value >= 0 ? 'text-green-500' : 'text-red-500';
};

// Get percentage icon
const getPercentageIcon = (value) => {
  return value >= 0 ? 'border-t-green-500' : 'border-t-red-500';
};

// Calculate chart bar height
const getChartBarHeight = (value, maxValue) => {
  const maxHeight = 80; // 80% of container
  return maxValue > 0 ? (value / maxValue) * maxHeight : 0;
};

// Get max value for chart scaling
const getMaxChartValue = () => {
  const allValues = [...dashboardData.value.cash_flow_data.inflows, ...dashboardData.value.cash_flow_data.outflows];
  return Math.max(...allValues, 100000); // Ensure minimum scale
};

// Get bar color based on type
const getBarColor = (type) => {
  return type === 'inflow' ? 'bg-green-500' : 'bg-red-500';
};

// Calculate percentage change between periods
const calculatePercentageAnalysis = () => {
  const inflows = dashboardData.value.cash_flow_data.inflows;
  const outflows = dashboardData.value.cash_flow_data.outflows;
  
  if (inflows.length < 2 || outflows.length < 2) {
    return {
      inflowGrowth: 0,
      outflowGrowth: 0,
      netCashFlow: 0,
      avgInflow: 0,
      avgOutflow: 0
    };
  }

  // Calculate growth percentages (current period vs previous period)
  const currentInflow = inflows[inflows.length - 1];
  const previousInflow = inflows[inflows.length - 2];
  const currentOutflow = outflows[outflows.length - 1];
  const previousOutflow = outflows[outflows.length - 2];

  const inflowGrowth = previousInflow > 0 ? ((currentInflow - previousInflow) / previousInflow) * 100 : 0;
  const outflowGrowth = previousOutflow > 0 ? ((currentOutflow - previousOutflow) / previousOutflow) * 100 : 0;

  // Calculate net cash flow for current period
  const netCashFlow = currentInflow - currentOutflow;

  // Calculate averages
  const avgInflow = inflows.reduce((sum, val) => sum + val, 0) / inflows.length;
  const avgOutflow = outflows.reduce((sum, val) => sum + val, 0) / outflows.length;

  return {
    inflowGrowth,
    outflowGrowth,
    netCashFlow,
    avgInflow,
    avgOutflow
  };
};

onMounted(() => {
  fetchDashboardData();
  fetchCashFlowTrend('monthly');
});
</script>

<template>
  <div class="min-h-screen bg-gray-50 p-6">
    <!-- Header -->
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-gray-900">Cash Flow Dashboard</h1>
      <p class="text-gray-600 mt-2">
        Overview of cash inflows/outflows, bank balances, pending payments
        <span v-if="dashboardData.current_period.school_year" class="font-semibold">
          ({{ dashboardData.current_period.school_year }} - {{ dashboardData.current_period.semester }} Semester)
        </span>
      </p>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center py-12">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-500"></div>
    </div>

    <!-- Error State -->
    <div v-else-if="error" class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
      <div class="flex items-center">
        <div class="text-red-500 mr-3">
          <i class="fas fa-exclamation-circle"></i>
        </div>
        <div>
          <h3 class="text-red-800 font-medium">Error loading dashboard data</h3>
          <p class="text-red-600 text-sm">{{ error }}</p>
          <button @click="fetchDashboardData" class="mt-2 text-red-700 hover:text-red-800 text-sm font-medium">
            Try Again
          </button>
        </div>
      </div>
    </div>

    <!-- Dashboard Content -->
    <div v-else>
      <!-- Summary Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Balance -->
        <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-blue-500">
          <div class="flex justify-between items-start">
            <div>
              <p class="text-gray-500 text-sm font-medium">Total Balance</p>
              <h3 class="text-2xl font-bold text-gray-900 mt-1">
                {{ formatCurrency(dashboardData.summary.total_balance) }}
              </h3>
              <p class="text-green-500 text-sm mt-2 flex items-center">
                <span class="inline-block w-0 h-0 border-l-4 border-r-4 border-t-4 border-t-green-500 border-l-transparent border-r-transparent mr-1"></span>
                All internal accounts
              </p>
            </div>
            <div class="bg-blue-100 p-3 rounded-lg">
              <i class="fas fa-wallet text-blue-600 text-xl"></i>
            </div>
          </div>
        </div>

        <!-- Cash Inflows -->
        <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-green-500">
          <div class="flex justify-between items-start">
            <div>
              <p class="text-gray-500 text-sm font-medium">Cash Inflows</p>
              <h3 class="text-2xl font-bold text-gray-900 mt-1">
                {{ formatCurrency(dashboardData.summary.cash_inflows) }}
              </h3>
              
            </div>
            <div class="bg-green-100 p-3 rounded-lg">
              <i class="fas fa-arrow-down text-green-600 text-xl"></i>
            </div>
          </div>
        </div>

        <!-- Cash Outflows -->
        <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-red-500">
          <div class="flex justify-between items-start">
            <div>
              <p class="text-gray-500 text-sm font-medium">Cash Outflows</p>
              <h3 class="text-2xl font-bold text-gray-900 mt-1">
                {{ formatCurrency(dashboardData.summary.cash_outflows) }}
              </h3>
              
            </div>
            <div class="bg-red-100 p-3 rounded-lg">
              <i class="fas fa-arrow-up text-red-600 text-xl"></i>
            </div>
          </div>
        </div>

        <!-- Pending Payments -->
        <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-yellow-500">
          <div class="flex justify-between items-start">
            <div>
              <p class="text-gray-500 text-sm font-medium">Pending Payments</p>
              <h3 class="text-2xl font-bold text-gray-900 mt-1">
                {{ formatCurrency(dashboardData.summary.pending_payments) }}
              </h3>
              <p class="text-gray-500 text-sm mt-2">Awaiting approval</p>
            </div>
            <div class="bg-yellow-100 p-3 rounded-lg">
              <i class="fas fa-clock text-yellow-600 text-xl"></i>
            </div>
          </div>
        </div>
      </div>

      <!-- Charts and Detailed Information -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Cash Flow Chart -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-md p-6">
          <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-bold text-gray-900">Cash Flow Overview</h2>
            <div class="flex space-x-2">
              <button 
                @click="changeChartPeriod('monthly')"
                :class="['px-3 py-1 text-sm rounded-lg font-medium transition-colors', 
                  chartPeriod === 'monthly' ? 'bg-blue-100 text-blue-700' : 'text-gray-600 hover:bg-gray-100']"
              >
                Monthly
              </button>
              <button 
                @click="changeChartPeriod('quarterly')"
                :class="['px-3 py-1 text-sm rounded-lg font-medium transition-colors', 
                  chartPeriod === 'quarterly' ? 'bg-blue-100 text-blue-700' : 'text-gray-600 hover:bg-gray-100']"
              >
                Quarterly
              </button>
              <button 
                @click="changeChartPeriod('yearly')"
                :class="['px-3 py-1 text-sm rounded-lg font-medium transition-colors', 
                  chartPeriod === 'yearly' ? 'bg-blue-100 text-blue-700' : 'text-gray-600 hover:bg-gray-100']"
              >
                Yearly
              </button>
            </div>
          </div>
          
          <!-- Dynamic Chart Representation -->
          <div class="h-64 flex items-end justify-between pt-4 px-2">
            <div 
              v-for="(month, index) in dashboardData.cash_flow_data.months" 
              :key="month" 
              class="flex flex-col items-center flex-1 mx-1"
            >
              <!-- Inflow Bar -->
              <div 
                class="bg-green-500 w-full rounded-t-lg transition-all duration-300 hover:bg-green-600 cursor-pointer"
                :style="{ height: `${getChartBarHeight(dashboardData.cash_flow_data.inflows[index], getMaxChartValue())}%` }"
                :title="`Inflows: ${formatCurrency(dashboardData.cash_flow_data.inflows[index])}`"
              ></div>
              
              <!-- Outflow Bar -->
              <div 
                class="bg-red-500 w-full rounded-t-lg transition-all duration-300 hover:bg-red-600 cursor-pointer mt-1"
                :style="{ height: `${getChartBarHeight(dashboardData.cash_flow_data.outflows[index], getMaxChartValue())}%` }"
                :title="`Outflows: ${formatCurrency(dashboardData.cash_flow_data.outflows[index])}`"
              ></div>
              
              <p class="text-xs text-gray-500 mt-2 text-center">{{ month }}</p>
              
              <!-- Value labels -->
              <div class="text-xs text-center mt-1 space-y-1">
                <p class="text-green-600 font-medium">
                  {{ formatCurrency(dashboardData.cash_flow_data.inflows[index]) }}
                </p>
                <p class="text-red-600 font-medium">
                  {{ formatCurrency(dashboardData.cash_flow_data.outflows[index]) }}
                </p>
              </div>
            </div>
          </div>
          
          <!-- Percentage Analysis Section -->
          <div class="mt-6 pt-4 border-t border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Performance Analysis</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div class="text-center p-3 bg-green-50 rounded-lg">
                <p class="text-sm text-gray-600 mb-1">Inflow Growth</p>
                <p :class="['text-lg font-bold', getPercentageColor(calculatePercentageAnalysis().inflowGrowth)]">
                  {{ formatPercentage(calculatePercentageAnalysis().inflowGrowth) }}
                </p>
                <p class="text-xs text-gray-500">vs previous</p>
              </div>
              <div class="text-center p-3 bg-red-50 rounded-lg">
                <p class="text-sm text-gray-600 mb-1">Outflow Growth</p>
                <p :class="['text-lg font-bold', getPercentageColor(calculatePercentageAnalysis().outflowGrowth)]">
                  {{ formatPercentage(calculatePercentageAnalysis().outflowGrowth) }}
                </p>
                <p class="text-xs text-gray-500">vs previous</p>
              </div>
              <div class="text-center p-3 bg-blue-50 rounded-lg">
                <p class="text-sm text-gray-600 mb-1">Net Cash Flow</p>
                <p :class="['text-lg font-bold', calculatePercentageAnalysis().netCashFlow >= 0 ? 'text-green-600' : 'text-red-600']">
                  {{ formatCurrency(calculatePercentageAnalysis().netCashFlow) }}
                </p>
                <p class="text-xs text-gray-500">current period</p>
              </div>
              <div class="text-center p-3 bg-purple-50 rounded-lg">
                <p class="text-sm text-gray-600 mb-1">Cash Flow Ratio</p>
                <p class="text-lg font-bold text-purple-600">
                  {{ calculatePercentageAnalysis().avgInflow > 0 ? (calculatePercentageAnalysis().avgOutflow / calculatePercentageAnalysis().avgInflow * 100).toFixed(1) : 0 }}%
                </p>
                <p class="text-xs text-gray-500">outflow/inflow</p>
              </div>
            </div>
          </div>
          
          <div class="flex justify-center mt-6 space-x-6">
            <div class="flex items-center">
              <div class="w-3 h-3 bg-green-500 rounded-full mr-2"></div>
              <span class="text-sm text-gray-600">Inflows</span>
            </div>
            <div class="flex items-center">
              <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
              <span class="text-sm text-gray-600">Outflows</span>
            </div>
          </div>
        </div>

        <!-- Bank Accounts -->
        <div class="bg-white rounded-xl shadow-md p-6">
          <h2 class="text-xl font-bold text-gray-900 mb-6">Bank Accounts</h2>
          
          <div class="space-y-4">
            <div 
              v-for="account in dashboardData.bank_accounts" 
              :key="account.number"
              class="flex justify-between items-center p-3 bg-blue-50 rounded-lg"
            >
              <div class="flex items-center">
                <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center mr-3">
                  <i :class="`fas fa-${account.icon} text-white`"></i>
                </div>
                <div>
                  <p class="font-medium text-gray-900">{{ account.name }}</p>
                  <p class="text-sm text-gray-500">{{ account.number }}</p>
                </div>
              </div>
              <div class="text-right">
                <p class="font-bold text-gray-900">{{ formatCurrency(account.balance) }}</p>
                <p class="text-xs text-gray-500">Available</p>
              </div>
            </div>
            <router-link to="cash-management">
              <button class="w-full py-3 text-center text-blue-600 font-medium rounded-lg border border-dashed border-blue-300 hover:bg-blue-50 transition-colors">
                <i class="fas fa-plus mr-2"></i>Add New Account
              </button>
            </router-link>
            
          </div>
        </div>
      </div>

      <!-- Recent Transactions & Pending Payments -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
        <!-- Recent Transactions -->
        <div class="bg-white rounded-xl shadow-md p-6">
          <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-bold text-gray-900">Recent Transactions</h2>
            <button class="text-blue-600 font-medium text-sm">View All</button>
          </div>
          
          <div class="space-y-4">
            <div 
              v-for="transaction in dashboardData.recent_transactions" 
              :key="transaction.id"
              class="flex justify-between items-center py-3 border-b border-gray-100"
            >
              <div class="flex items-center">
                <div :class="`w-10 h-10 bg-${transaction.color}-100 rounded-lg flex items-center justify-center mr-3`">
                  <i :class="`fas fa-${transaction.icon} text-${transaction.color}-600`"></i>
                </div>
                <div>
                  <p class="font-medium text-gray-900">{{ transaction.description }}</p>
                  <p class="text-sm text-gray-500">{{ transaction.details }}</p>
                </div>
              </div>
              <div class="text-right">
                <p :class="`font-bold text-${transaction.color}-600`">
                  {{ transaction.type === 'income' ? '+' : '-' }}{{ formatCurrency(transaction.amount) }}
                </p>
                <p class="text-xs text-gray-500">{{ new Date(transaction.date).toLocaleDateString() }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Pending Payments -->
        <div class="bg-white rounded-xl shadow-md p-6">
          <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-bold text-gray-900">Pending Payments</h2>
            <button class="text-blue-600 font-medium text-sm">View All</button>
          </div>
          
          <div class="space-y-4">
            <div 
              v-for="payment in dashboardData.pending_payments_list" 
              :key="payment.id"
              class="flex justify-between items-center py-3 border-b border-gray-100"
            >
              <div class="flex items-center">
                <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center mr-3">
                  <i class="fas fa-clock text-yellow-600"></i>
                </div>
                <div>
                  <p class="font-medium text-gray-900">{{ payment.description }}</p>
                  <p class="text-sm text-gray-500">Due: {{ payment.due_date }}</p>
                </div>
              </div>
              <div class="text-right">
                <p class="font-bold text-gray-900">{{ formatCurrency(payment.amount) }}</p>
                <p class="text-xs text-yellow-600 font-medium">Pending</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>