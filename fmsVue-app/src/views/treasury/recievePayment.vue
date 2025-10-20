<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import axios from 'axios'
import Toastify from 'toastify-js'
import 'toastify-js/src/toastify.css'
import Swal from 'sweetalert2'
//PaymentController.php

// API base URL - adjust according to your Laravel setup
const API_BASE = 'http://127.0.0.1:8000/api/payments';

// Reactive data
const paymentCategories = ref([])
const selectedCategory = ref(null)
const showPaymentForm = ref(false)
const showStudentDetails = ref(false)
const recentPayments = ref([])
const isLoading = ref(false)
const isSubmitting = ref(false) // New state for submission loading
// Add to your reactive data section
const showReceiptModal = ref(false)
const receiptData = ref(null)

const studentInfo = reactive({
  studentId: '',
  name: '',
  email: '',
  phone: '',
  course: '',
  yearLevel: '',
  section: ''
})

const assessmentDetails = reactive({
  pricePerUnit: 0,
  totalUnits: 0,
  tuitionFee: 0,
  miscFee: 0,
  totalAmount: 0,
  totalInstallmentFees: 0,
  currentBalance: 0,
  hasInstallmentOption: true,
  installmentFee: 3000.00
})

const formData = reactive({
  studentId: '',
  studentName: '',
  amount: '',
  paymentDate: new Date().toISOString().split('T')[0],
  paymentMethod: 'cash',
  referenceNumber: '',
  notes: ''
})

function printReceipt() {
  const receiptData = document.getElementById('receiptContent').innerHTML;

  // Open new tab/window for printing
  const printWindow = window.open('', '', 'width=800,height=900');

  // Write full receipt layout
  printWindow.document.write(`
    <html>
      <head>
        <title>Official Receipt</title>
        <style>
          @import url('https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;500&family=Roboto:wght@400;500;700&display=swap');
          
          * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
          }
          
          body {
            font-family: 'Roboto Mono', monospace;
            background: #fff;
            padding: 20px;
            color: #000;
            font-size: 12px;
            line-height: 1.3;
          }
          
          .receipt-container {
            max-width: 72mm;
            margin: 0 auto;
            padding: 15px 10px;
            border: 1px dashed #ccc;
            background: white;
          }
          
          .header {
            text-align: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #000;
          }
          
          .school-name {
            font-family: 'Roboto', sans-serif;
            font-weight: 700;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 5px 0;
            color: #000;
          }
          
          .receipt-title {
            font-family: 'Roboto', sans-serif;
            font-weight: 500;
            font-size: 16px;
            text-transform: uppercase;
            margin: 8px 0;
            color: #000;
          }
          
          .subtitle {
            font-size: 10px;
            color: #666;
            margin: 3px 0;
          }
          
          .receipt-info {
            margin: 12px 0;
            padding: 8px 0;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
          }
          
          .info-row {
            display: flex;
            justify-content: space-between;
            margin: 4px 0;
          }
          
          .info-label {
            font-weight: 500;
          }
          
          .info-value {
            font-weight: 400;
          }
          
          .items-table {
            width: 100%;
            margin: 15px 0;
            border-collapse: collapse;
          }
          
          .items-table th {
            text-align: left;
            padding: 6px 4px;
            border-bottom: 1px solid #000;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
          }
          
          .items-table td {
            padding: 5px 4px;
            border-bottom: 1px dashed #ccc;
            vertical-align: top;
          }
          
          .amount {
            text-align: right;
            font-weight: 500;
          }
          
          .total-section {
            margin: 15px 0;
            padding: 10px;
            background: #f8f8f8;
            border: 1px solid #000;
          }
          
          .total-row {
            display: flex;
            justify-content: space-between;
            margin: 6px 0;
            font-weight: 600;
          }
          
          .grand-total {
            font-size: 14px;
            font-weight: 700;
            border-top: 2px solid #000;
            padding-top: 8px;
            margin-top: 8px;
          }
          
          .payment-method {
            margin: 12px 0;
            padding: 8px;
            background: #f0f0f0;
            border: 1px dashed #000;
            text-align: center;
            font-weight: 500;
          }
          
          .signature-area {
            margin-top: 25px;
            text-align: center;
          }
          
          .signature-line {
            border-top: 1px solid #000;
            width: 60%;
            margin: 20px auto 5px;
            padding-top: 4px;
            font-size: 10px;
          }
          
          .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px dashed #000;
            font-size: 9px;
            color: #666;
            line-height: 1.4;
          }
          
          .barcode-area {
            text-align: center;
            margin: 15px 0;
            padding: 10px;
          }
          
          .barcode {
            font-family: 'Libre Barcode 39', monospace;
            font-size: 24px;
            letter-spacing: 2px;
          }
          
          .print-time {
            font-size: 9px;
            color: #666;
            text-align: center;
            margin: 5px 0;
          }
          
          /* Print-specific styles */
          @media print {
            body {
              padding: 0;
              margin: 0;
            }
            .receipt-container {
              border: none;
              box-shadow: none;
              margin: 0;
              padding: 10px 8px;
            }
          }
        </style>
      </head>
      <body>
        <div class="receipt-container">
          <!-- Header Section -->
          <div class="header">
            <div class="school-name">NATIONAL COLLEGE OF SCIENCE & TECHNOLOGY</div>
            <div class="receipt-title">OFFICIAL RECEIPT</div>
            <div class="subtitle">A.M. No. 02-002 | TIN: 123-456-789-000</div>
            <div class="subtitle">Dasmarinas, Cavite | (046) 123-4567</div>
          </div>
          
          <!-- Receipt Information -->
          <div class="receipt-info">
            <div class="info-row">
              <span class="info-label">OR Number:</span>
              <span class="info-value">NCST-${String(Math.floor(Math.random() * 10000)).padStart(4, '0')}</span>
            </div>
            <div class="info-row">
              <span class="info-label">Date:</span>
              <span class="info-value">${new Date().toLocaleDateString('en-PH', { 
                year: 'numeric', 
                month: '2-digit', 
                day: '2-digit' 
              })}</span>
            </div>
            <div class="info-row">
              <span class="info-label">Time:</span>
              <span class="info-value">${new Date().toLocaleTimeString('en-PH', { 
                hour: '2-digit', 
                minute: '2-digit' 
              })}</span>
            </div>
          </div>
          
          <!-- Receipt Content -->
          ${receiptData}
          
          <!-- Barcode Area -->
          <div class="barcode-area">
            <div class="barcode">*NCST${String(Math.floor(Math.random() * 100000)).padStart(5, '0')}*</div>
          </div>
          
          <!-- Signature Area -->
          <div class="signature-area">
            <div class="signature-line">Authorized Signature</div>
          </div>
          
          <!-- Footer -->
          <div class="footer">
            <div class="print-time">Printed: ${new Date().toLocaleString('en-PH')}</div>
            <div>THIS SERVES AS AN OFFICIAL RECEIPT</div>
            <div>Thank you for your payment!</div>
            <div>NCST Treasury Department • (046) 123-4567</div>
          </div>
        </div>
      </body>
    </html>
  `);

  printWindow.document.close();
  printWindow.focus();
  
  // Wait for content to load before printing
  setTimeout(() => {
    printWindow.print();
    printWindow.close();
  }, 500);
}



const closeReceipt = () => {
  showReceiptModal.value = false
  receiptData.value = null
}

const renderReceipt = (data) => {
  if (!data) return ''
  
  const now = new Date()
  const safeParse = (val) => isNaN(parseFloat(val)) ? 0 : parseFloat(val)
  const baseAmount = data.final_total_due ? safeParse(data.final_total_due) : safeParse(data.total_amount)
  const currentBalance = safeParse(data.current_balance)
  const paymentAmount = safeParse(data.amount_paid)
  const totalPaid = safeParse(data.total_paid || data.total_tuition_paid || 0)
  const isFullyPaid = currentBalance <= 0
  const isTuition = data.payment_type === 'tuition' || data.type === 'tuition'

  return `
    <div class="text-center mb-4">
      <h2 class="text-xl font-bold">NCST EDUCATION SYSTEM</h2>
      <p class="text-sm text-gray-600">Official Receipt</p>
    </div>

    <div class="border-b border-gray-300 mb-4"></div>

    <div class="grid grid-cols-2 gap-2 text-sm mb-3">
      <div class="font-semibold">Date:</div>
      <div>${now.toLocaleDateString()}</div>
      <div class="font-semibold">Time:</div>
      <div>${now.toLocaleTimeString()}</div>
      <div class="font-semibold">Reference #:</div>
      <div class="font-mono">${data.reference_number}</div>
    </div>

    <div class="border-b border-gray-300 my-4"></div>

    <div class="mb-4">
      <div class="text-sm font-semibold mb-1">Student ID:</div>
      <div class="bg-gray-100 p-2 rounded">${data.student_id || 'N/A'}</div>
    </div>

    <div class="mb-4">
      <div class="text-sm font-semibold mb-1">Student Name:</div>
      <div class="bg-gray-100 p-2 rounded">${data.student_name || 'N/A'}</div>
    </div>

    <div class="border-b border-gray-300 my-4"></div>

    <div class="space-y-3 mb-4">
      ${isTuition ? `
        <div class="flex justify-between">
          <span>Total Assessment:</span>
          <span>PHP ${safeParse(data.total_amount).toFixed(2)}</span>
        </div>
        ${safeParse(data.total_installment_fees) > 0 ? `
          <div class="flex justify-between text-orange-600">
            <span>Total Installment Fees:</span>
            <span>PHP ${safeParse(data.total_installment_fees).toFixed(2)}</span>
          </div>
          <div class="flex justify-between font-semibold">
            <span>Total Amount Due:</span>
            <span>PHP ${baseAmount.toFixed(2)}</span>
          </div>
        ` : ''}
      ` : ''}
      
      <div class="border-t border-gray-300 pt-2 mt-2">
        ${isTuition ? `
          <div class="flex justify-between">
            <span>Previous Balance:</span>
            <span>PHP ${safeParse(data.balance_before_payment).toFixed(2)}</span>
          </div>
        ` : ''}
        <div class="flex justify-between font-semibold text-blue-600">
          <span>Payment Received:</span>
          <span>PHP ${paymentAmount.toFixed(2)}</span>
        </div>
        ${safeParse(data.installment_fee) > 0 ? `
          <div class="flex justify-between text-orange-600">
            <span>Installment Fee:</span>
            <span>PHP ${safeParse(data.installment_fee).toFixed(2)}</span>
          </div>
        ` : ''}
        ${safeParse(data.change_given) > 0 ? `
          <div class="flex justify-between text-green-600">
            <span>Change Given:</span>
            <span>PHP ${safeParse(data.change_given).toFixed(2)}</span>
          </div>
        ` : ''}
      </div>
    </div>

    ${isTuition ? `
      <div class="border-b border-gray-300 my-4"></div>
      <div class="flex justify-between font-bold text-lg mb-4">
        <span>Total Paid to Date:</span>
        <span>PHP ${totalPaid.toFixed(2)}</span>
      </div>
      <div class="flex justify-between font-bold text-lg ${isFullyPaid ? 'text-green-600' : 'text-red-600'}">
        <span>Current Balance:</span>
        <span>PHP ${Math.max(0, currentBalance).toFixed(2)}</span>
      </div>
      <div class="mt-4 p-2 text-center font-semibold ${isFullyPaid ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'} rounded">
        ${isFullyPaid ? 'FULLY PAID' : 'PARTIAL PAYMENT'}
      </div>
    ` : `
      <div class="border-b border-gray-300 my-4"></div>
      <div class="mt-4 p-2 text-center font-semibold bg-green-100 text-green-800 rounded">
        PAYMENT SUCCESSFUL
      </div>
    `}
  `
}

// Computed property to check if current category is tuition
const isTuitionPayment = computed(() => {
  return selectedCategory.value?.type === 'tuition'
})

// Computed property to check if student search is required
// Require student search for all payment types
const requiresStudentSearch = computed(() => {
  return true
})


// Show toast notification
const showToast = (message, type = 'info') => {
  const backgroundColors = {
    success: 'linear-gradient(to right, #00b09b, #96c93d)',
    error: 'linear-gradient(to right, #ff416c, #ff4b2b)',
    warning: 'linear-gradient(to right, #f46b45, #eea849)',
    info: 'linear-gradient(to right, #4facfe, #00f2fe)'
  }

  Toastify({
    text: message,
    duration: 3000,
    gravity: "top",
    position: "right",
    style: {
      background: backgroundColors[type] || backgroundColors.info,
      borderRadius: '8px',
      boxShadow: '0 4px 12px rgba(0,0,0,0.1)'
    }
  }).showToast()
}

// Load payment categories and recent payments on component mount
onMounted(async () => {
  await loadPaymentCategories()
  await loadRecentPayments()
})

// Load payment categories from API
const loadPaymentCategories = async () => {
  try {
    const res = await fetch(`${API_BASE}/categories`)
    if (!res.ok) throw new Error('Failed to load categories')
    paymentCategories.value = await res.json()

  } catch (error) {
    console.error('Error loading payment categories:', error)
    // Fallback to default categories if API fails
    paymentCategories.value = getDefaultCategories()
    showToast('Using default payment categories', 'warning')
  }
}

// Load recent payments from API
const loadRecentPayments = async () => {
  try {
    const res = await fetch(`${API_BASE}/recent`)
    if (!res.ok) throw new Error('Failed to load recent payments')
    recentPayments.value = await res.json()

  } catch (error) {
    console.error('Error loading recent payments:', error)
    showToast('Failed to load recent payments', 'error')
  }
}

// Search student in database
const searchStudent = async () => {
  if (!formData.studentId.trim()) {
    showToast('Please enter a Student ID', 'warning')
    return
  }

  isLoading.value = true
  const searchBtn = document.querySelector('.search-btn')
  if (searchBtn) {
    searchBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>'
    searchBtn.disabled = true
  }

  try {
    const res = await fetch(`${API_BASE}/search-student`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ student_id: formData.studentId })
    })
    const response = await res.json()

    if (response.success) {
      const { student, assessment } = response

      // Update student info
      Object.assign(studentInfo, student)
      formData.studentName = student.name

      // Update assessment details
      Object.assign(assessmentDetails, assessment)

      showStudentDetails.value = true

      // Add success animation
      const studentInfoCard = document.querySelector('.student-info-card')
      if (studentInfoCard) {
        studentInfoCard.classList.add('animate-pulse')
        setTimeout(() => studentInfoCard.classList.remove('animate-pulse'), 1000)
      }

      showToast('Student found successfully!', 'success')
    } else {
      showToast('Student not found. Please check the Student ID.', 'error')
      resetStudentDetails()
    }
  } catch (error) {
    console.error('Error searching student:', error)
    if (error.response?.status === 404) {
      showToast('Student not found. Please check the Student ID.', 'error')
    } else {
      showToast('Error searching for student. Please try again.', 'error')
    }
    resetStudentDetails()
  } finally {
    isLoading.value = false
    if (searchBtn) {
      searchBtn.innerHTML = '<i class="fas fa-search"></i>'
      searchBtn.disabled = false
    }
  }
}

// Process payment submission
// Process payment submission with receipt
const submitPayment = async () => {
  if (isSubmitting.value) {
    showToast('Payment is already being processed. Please wait...', 'warning')
    return
  }

  if (!validateForm()) {
    return
  }

  isSubmitting.value = true
  isLoading.value = true

  const submitBtn = document.querySelector('.submit-btn')
  if (submitBtn) {
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...'
    submitBtn.disabled = true
  }

  try {
    const paymentData = {
      student_id: formData.studentId,
      amount: parseFloat(formData.amount),
      payment_date: formData.paymentDate,
      payment_method: formData.paymentMethod,
      category_id: selectedCategory.value.id,
      reference_number: formData.referenceNumber,
      notes: formData.notes
    }

    const res = await fetch(`${API_BASE}/process`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(paymentData)
    })
    const response = await res.json()

    if (response.success) {
      // Show success message
      if (submitBtn) {
        submitBtn.innerHTML = '<i class="fas fa-check"></i> Payment Recorded!'
        submitBtn.classList.add('bg-gradient-to-r', 'from-green-600', 'to-green-700')
      }

      showToast('Payment recorded successfully!', 'success')

      // Load receipt data
      try {
        const receiptRes = await fetch(`${API_BASE}/receipt?ref=${response.reference_number}`)
        const receiptResponse = await receiptRes.json()
        
        if (receiptResponse.success) {
          receiptData.value = receiptResponse
          
          // Show success message with option to view receipt
          setTimeout(() => {
            Swal.fire({
              icon: 'success',
              title: 'Payment Successful',
              html: `Payment recorded successfully!<br>Applied: PHP ${response.amount_paid}` + 
                    (parseFloat(response.change_given) > 0 ? 
                     `<br><span class="text-green-600 font-semibold">Change: PHP ${response.change_given}</span>` : ''),
              showConfirmButton: true,
              showCancelButton: true,
              confirmButtonText: 'View Receipt',
              cancelButtonText: 'Close',
              customClass: {
                popup: 'rounded-2xl',
                confirmButton: 'bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg',
                cancelButton: 'bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg'
              }
            }).then((result) => {
              if (result.isConfirmed) {
                showReceiptModal.value = true
              }
              closeModalAndReset()
            })
          }, 1000)
        } else {
          throw new Error('Failed to load receipt data')
        }
      } catch (receiptError) {
        console.error('Error loading receipt:', receiptError)
        showToast('Payment recorded but receipt generation failed', 'warning')
        closeModalAndReset()
      }

      // Reload recent payments
      await loadRecentPayments()
    } else {
      throw new Error(response.message)
    }
  } catch (error) {
    console.error('Error processing payment:', error)
    showToast(`Payment failed: ${error.response?.data?.message || error.message}`, 'error')
    
    // Reset submission state but keep the modal open
    isSubmitting.value = false
    isLoading.value = false
    
    if (submitBtn) {
      submitBtn.innerHTML = '<i class="fas fa-check-circle mr-2"></i> Record Payment'
      submitBtn.disabled = false
    }
  }
}

// Close modal and reset all states
const closeModalAndReset = () => {
  isSubmitting.value = false
  isLoading.value = false
  resetForm()
}

// Add receipt modal function


// Form validation
const validateForm = () => {
  // Only require student ID for tuition payments
  if (requiresStudentSearch.value && !formData.studentId) {
    showToast('Please enter Student ID', 'warning')
    return false
  }

  if (!formData.amount || parseFloat(formData.amount) <= 0) {
    showToast('Please enter a valid amount', 'warning')
    return false
  }

  // Only validate balance for tuition payments
  if (isTuitionPayment.value && parseFloat(formData.amount) > assessmentDetails.currentBalance) {
    showToast(`Amount cannot exceed current balance of PHP ${assessmentDetails.currentBalance.toFixed(2)}`, 'warning')
    return false
  }

  if (!formData.paymentDate) {
    showToast('Please select payment date', 'warning')
    return false
  }

  return true
}

// Handle amount input to prevent mathematical symbols and letters
const handleAmountInput = (event) => {
  let value = event.target.value
  
  // Remove any non-numeric characters except decimal point
  value = value.replace(/[^\d.]/g, '')
  
  // Ensure only one decimal point
  const decimalCount = (value.match(/\./g) || []).length
  if (decimalCount > 1) {
    value = value.substring(0, value.lastIndexOf('.'))
  }
  
  // Limit decimal places to 2
  if (value.includes('.')) {
    const parts = value.split('.')
    if (parts[1].length > 2) {
      value = parts[0] + '.' + parts[1].substring(0, 2)
    }
  }
  
  formData.amount = value
}

// Reset form data
const resetForm = () => {
  Object.assign(formData, {
    studentId: '',
    studentName: '',
    amount: '',
    paymentDate: new Date().toISOString().split('T')[0],
    paymentMethod: 'cash',
    referenceNumber: '',
    notes: ''
  })
  
  resetStudentDetails()
  showPaymentForm.value = false
  selectedCategory.value = null
  isSubmitting.value = false
  isLoading.value = false
}

// Reset student details
const resetStudentDetails = () => {
  Object.assign(studentInfo, {
    studentId: '',
    name: '',
    email: '',
    phone: '',
    course: '',
    yearLevel: '',
    section: ''
  })
  
  Object.assign(assessmentDetails, {
    pricePerUnit: 0,
    totalUnits: 0,
    tuitionFee: 0,
    miscFee: 0,
    totalAmount: 0,
    totalInstallmentFees: 0,
    currentBalance: 0,
    hasInstallmentOption: true,
    installmentFee: 3000.00
  })
  
  showStudentDetails.value = false
}

// Get payment type badge class
const getPaymentTypeBadge = (categoryId) => {
  const category = paymentCategories.value.find(cat => cat.id === categoryId)
  if (!category) return 'bg-gray-100 text-gray-800'
  
  const badgeClasses = {
    1: 'bg-blue-100 text-blue-800',
    2: 'bg-green-100 text-green-800',
    3: 'bg-purple-100 text-purple-800',
    4: 'bg-red-100 text-red-800',
    5: 'bg-orange-100 text-orange-800',
    6: 'bg-teal-100 text-teal-800'
  }
  
  return badgeClasses[categoryId] || 'bg-gray-100 text-gray-800'
}

// Get category name by ID
const getCategoryName = (categoryId) => {
  const category = paymentCategories.value.find(cat => cat.id === categoryId)
  return category ? category.name : 'Unknown Category'
}

// Default categories fallback
const getDefaultCategories = () => [
  {
    id: 1,
    name: 'Student Tuition',
    description: 'Record student tuition payments',
    icon: 'fas fa-graduation-cap',
    color: 'bg-gradient-to-br from-blue-500 to-blue-600',
    accentColor: 'text-blue-600',
    type: 'tuition'
  },
  {
    id: 2,
    name: 'Uniforms, Books, and Supplies',
    description: 'Fees for school-provided textbooks, uniforms, or other materials',
    icon: 'fas fa-tshirt',
    color: 'bg-gradient-to-br from-green-500 to-green-600',
    accentColor: 'text-green-600',
    type: 'materials'
  },
  {
    id: 3,
    name: 'Event or Activity Fees',
    description: 'Field trips, school dances, competitions, or special events',
    icon: 'fas fa-calendar-alt',
    color: 'bg-gradient-to-br from-purple-500 to-purple-600',
    accentColor: 'text-purple-600',
    type: 'events'
  },
  {
    id: 4,
    name: 'Donations / Sponsorships',
    description: 'Contributions from alumni, parents, or sponsors',
    icon: 'fas fa-hand-holding-heart',
    color: 'bg-gradient-to-br from-red-500 to-red-600',
    accentColor: 'text-red-600',
    type: 'donations'
  },
  {
    id: 5,
    name: 'School Merchandise',
    description: 'Sale of school merchandise or materials',
    icon: 'fas fa-shopping-cart',
    color: 'bg-gradient-to-br from-orange-500 to-orange-600',
    accentColor: 'text-orange-600',
    type: 'merchandise'
  },
  {
    id: 6,
    name: 'Vendor Refunds',
    description: 'Refunds from vendors for returned items or overpayments',
    icon: 'fas fa-undo-alt',
    color: 'bg-gradient-to-br from-teal-500 to-teal-600',
    accentColor: 'text-teal-600',
    type: 'refunds'
  }
]

// Format currency
const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 2
  }).format(amount)
}

// Format date
const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('en-PH', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100 py-8 px-4 sm:px-6 lg:px-8 w-full h-full">
    <div class="w-full h-full">
      <!-- Header -->
      <div class="text-left mb-12">
        <h1 class="text-4xl font-bold text-gray-900 mb-4">Receive Payments</h1>
        <p class="text-lg text-gray-600 max-w-3xl">
          Record and manage various types of payments including tuition fees, event fees, donations, and more.
        </p>
      </div>

      <!-- Payment Categories Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-12">
        <div 
          v-for="category in paymentCategories" 
          :key="category.id"
          class="bg-white rounded-2xl shadow-lg hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 cursor-pointer border border-gray-100 group"
          @click="selectedCategory = category; showPaymentForm = true"
        >
          <div class="p-6">
            <div class="flex items-center mb-4">
              <div :class="[category.color, 'w-12 h-12 rounded-xl flex items-center justify-center transform group-hover:scale-110 transition-transform duration-300 shadow-lg']">
                <i :class="[category.icon, 'text-white text-xl']"></i>
              </div>
              <h3 class="text-xl font-semibold text-gray-900 ml-4 group-hover:translate-x-1 transition-transform duration-300">{{ category.name }}</h3>
            </div>
            <p class="text-gray-600 text-sm leading-relaxed">{{ category.description }}</p>
            <div class="mt-4 flex items-center font-medium group-hover:translate-x-1 transition-transform duration-300" :class="category.accentColor">
              <span>Record Payment</span>
              <i class="fas fa-arrow-right ml-2 text-sm transform group-hover:translate-x-1 transition-transform duration-300"></i>
            </div>
          </div>
        </div>
      </div>

      <!-- Enhanced Payment Form Modal -->
      <div v-if="showPaymentForm" class="fixed inset-0 bg-opacity-60 flex items-center justify-center p-4 z-50 backdrop-blur-sm">
        <div class="bg-white rounded-3xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto transform animate-scale-in">
          <!-- Enhanced Header -->
          <div class="relative overflow-hidden rounded-t-3xl">
            <div :class="[selectedCategory.color, 'text-white p-8']">
              <div class="flex items-center justify-between mb-4">
                <div class="flex items-center">
                  <div class="w-14 h-14 bg-white bg-opacity-20 rounded-xl flex items-center justify-center backdrop-blur-sm">
                    <i :class="[selectedCategory.icon, 'text-white text-2xl']"></i>
                  </div>
                  <div class="ml-4">
                    <h2 class="text-2xl font-bold drop-shadow-sm">Record Payment</h2>
                    <p class="text-white text-opacity-90 mt-1">{{ selectedCategory?.name }}</p>
                  </div>
                </div>
                <button 
                  @click="resetForm()"
                  class="w-10 h-10 bg-white bg-opacity-20 rounded-full flex items-center justify-center hover:bg-opacity-30 transition-all duration-200 backdrop-blur-sm hover:scale-110"
                  :disabled="isLoading"
                >
                  <i class="fas fa-times text-lg"></i>
                </button>
              </div>
              
              <!-- Progress indicator -->
              <div class="flex items-center space-x-2 mt-4">
                <div class="h-1 w-full bg-white bg-opacity-30 rounded-full overflow-hidden">
                  <div class="h-full bg-white rounded-full w-1/3 animate-pulse"></div>
                </div>
              </div>
            </div>
            
            <!-- Decorative elements -->
            <div class="absolute top-0 right-0 w-32 h-32 bg-white bg-opacity-10 rounded-full -translate-y-16 translate-x-16"></div>
            <div class="absolute bottom-0 left-0 w-24 h-24 bg-white bg-opacity-10 rounded-full translate-y-12 -translate-x-12"></div>
          </div>

          <!-- Enhanced Form -->
          <div class="p-6">
            <form @submit.prevent="submitPayment">
              <!-- Enhanced Category Info -->
              <div class="mb-6 p-4 rounded-xl border-2 border-dashed border-gray-200 bg-gradient-to-r from-gray-50 to-white transform hover:scale-[1.02] transition-transform duration-200">
                <div class="flex items-center">
                  <div :class="[selectedCategory.color, 'w-12 h-12 rounded-xl flex items-center justify-center shadow-lg']">
                    <i :class="[selectedCategory.icon, 'text-white text-lg']"></i>
                  </div>
                  <div class="ml-3">
                    <h4 class="font-bold text-gray-900 text-lg">{{ selectedCategory.name }}</h4>
                    <p class="text-sm text-gray-600 mt-1">{{ selectedCategory.description }}</p>
                    <p v-if="!requiresStudentSearch" class="text-xs text-green-600 mt-1 font-medium">
                      <i class="fas fa-info-circle mr-1"></i>
                      This payment type does not require student balance verification
                    </p>
                  </div>
                </div>
              </div>

              <!-- Enhanced Student Search - Only show for tuition payments -->
              <div v-if="requiresStudentSearch" class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-3 flex items-center">
                  <i class="fas fa-id-card mr-2" :class="selectedCategory.accentColor"></i>
                  Student ID
                </label>
                <div class="flex gap-2">
                  <input 
                    v-model="formData.studentId"
                    type="text" 
                    class="flex-1 px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-opacity-20 transition-all duration-200"
                    :class="[selectedCategory.accentColor.replace('text', 'focus:ring'), 'focus:border-transparent']"
                    placeholder="Enter Student ID (e.g., NCST-2024-12345)"
                    :disabled="isLoading"
                  >
                  <button 
                    type="button"
                    @click="searchStudent"
                    class="search-btn px-4 py-3 text-white rounded-xl hover:shadow-lg transform hover:scale-105 transition-all duration-200 shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none"
                    :class="[selectedCategory.color, isLoading ? 'cursor-not-allowed' : '']"
                    :disabled="isLoading || !formData.studentId"
                  >
                    <i class="fas fa-search"></i>Search
                  </button>
                </div>
              </div>

          

              <!-- Enhanced Student Information Card - Only show for tuition payments -->
              <div v-if="showStudentDetails && requiresStudentSearch" class="student-info-card mb-6 bg-gradient-to-br from-blue-50 to-indigo-50 border-2 border-blue-200 rounded-xl p-6 transform transition-all duration-300">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                  <i class="fas fa-user-graduate mr-2 text-blue-600"></i>
                  Student Information
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                  <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Student Name</label>
                    <div class="px-3 py-2 bg-white rounded-lg border border-gray-200 text-gray-900 font-medium">
                      {{ studentInfo.name }}
                    </div>
                  </div>
                  <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Student ID</label>
                    <div class="px-3 py-2 bg-white rounded-lg border border-gray-200 text-gray-900 font-medium">
                      {{ studentInfo.studentId }}
                    </div>
                  </div>
                  <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                    <div class="px-3 py-2 bg-white rounded-lg border border-gray-200 text-gray-900">
                      {{ studentInfo.email }}
                    </div>
                  </div>
                  <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Phone</label>
                    <div class="px-3 py-2 bg-white rounded-lg border border-gray-200 text-gray-900">
                      {{ studentInfo.phone }}
                    </div>
                  </div>
                  <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Course</label>
                    <div class="px-3 py-2 bg-white rounded-lg border border-gray-200 text-gray-900">
                      {{ studentInfo.course }}
                    </div>
                  </div>
                  <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Year & Section</label>
                    <div class="px-3 py-2 bg-white rounded-lg border border-gray-200 text-gray-900 font-medium">
                      {{ studentInfo.yearLevel }} - {{ studentInfo.section }}
                    </div>
                  </div>
                </div>

                <!-- Assessment Details -->
                <!-- Assessment Details - Only show for tuition payments -->
<div v-if="isTuitionPayment" class="mt-6">
  <h4 class="text-md font-bold text-gray-900 mb-3 flex items-center">
    <i class="fas fa-receipt mr-2 text-blue-600"></i>
    Assessment Details
  </h4>
  <div class="bg-white rounded-lg border border-gray-200 p-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-3">
      <div class="flex justify-between">
        <span class="text-gray-600">Price per Unit:</span>
        <span class="font-semibold text-gray-900">
          PHP {{ Number(assessmentDetails.pricePerUnit || 0).toFixed(2) }}
        </span>
      </div>
      <div class="flex justify-between">
        <span class="text-gray-600">Total Units:</span>
        <span class="font-semibold text-gray-900">
          {{ Number(assessmentDetails.totalUnits || 0) }}
        </span>
      </div>
      <div class="flex justify-between">
        <span class="text-gray-600">Tuition Fee:</span>
        <span class="font-semibold text-gray-900">
          PHP {{ Number(assessmentDetails.tuitionFee || 0).toFixed(2) }}
        </span>
      </div>
      <div class="flex justify-between">
        <span class="text-gray-600">Miscellaneous Fee:</span>
        <span class="font-semibold text-gray-900">
          PHP {{ Number(assessmentDetails.miscFee || 0).toFixed(2) }}
        </span>
      </div>
    </div>

    <div class="border-t border-gray-200 pt-3 mt-3">
      <div class="flex justify-between text-lg font-bold">
        <span class="text-gray-700">Total Assessment:</span>
        <span class="text-blue-600">
          PHP {{ Number(assessmentDetails.totalAmount || 0).toFixed(2) }}
        </span>
      </div>

      <div v-if="Number(assessmentDetails.totalInstallmentFees || 0) > 0" class="flex justify-between mt-2">
        <span class="text-orange-600">Installment Fees:</span>
        <span class="font-semibold text-orange-600">
          PHP {{ Number(assessmentDetails.totalInstallmentFees || 0).toFixed(2) }}
        </span>
      </div>

      <div class="flex justify-between mt-2 text-lg">
        <span class="text-red-600 font-bold">Current Balance:</span>
        <span class="font-bold text-red-600">
          PHP {{ Number(assessmentDetails.currentBalance || 0).toFixed(2) }}
        </span>
      </div>
    </div>

    <div v-if="assessmentDetails.hasInstallmentOption && Number(assessmentDetails.currentBalance || 0) > 0" class="mt-3 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
      <p class="text-sm text-yellow-700 flex items-center">
        <i class="fas fa-info-circle mr-2"></i>
        Partial payments will incur an additional installment fee of PHP {{ Number(assessmentDetails.installmentFee || 0).toFixed(2) }}.
      </p>
    </div>
  </div>
</div>

              </div>

              <!-- Enhanced Amount Input -->
              <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-3 flex items-center">
                  <i class="fas fa-money-bill-wave mr-2" :class="selectedCategory.accentColor"></i>
                  Amount (PHP)
                </label>
                <div class="relative">
                  <span class="absolute left-4 top-1/2 transform -translate-y-1/2 text-2xl font-bold" :class="selectedCategory.accentColor">₱</span>
                  <input 
                    v-model="formData.amount"
                    @input="handleAmountInput"
                    type="text" 
                    class="w-full pl-12 pr-4 py-4 text-lg font-semibold border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-opacity-20 transition-all duration-200"
                    :class="[selectedCategory.accentColor.replace('text', 'focus:ring'), 'focus:border-transparent']"
                    placeholder="0.00"
                    :disabled="isLoading"
                  >
                </div>
                <div v-if="showStudentDetails && requiresStudentSearch && isTuitionPayment" class="mt-2 text-sm text-gray-600">
  Available balance: <span class="font-semibold text-red-600">PHP {{ assessmentDetails.currentBalance.toFixed(2) }}</span>
</div>

                <div v-else-if="!requiresStudentSearch" class="mt-2 text-sm text-green-600">
                  <i class="fas fa-info-circle mr-1"></i>
                  No balance restrictions for {{ selectedCategory?.name.toLowerCase() }} payments
                </div>
              </div>

              <!-- Enhanced Payment Method -->
              <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-3 flex items-center">
                  <i class="fas fa-credit-card mr-2" :class="selectedCategory.accentColor"></i>
                  Payment Method
                </label>
                <div class="grid gap-3">
                  <label class="relative">
                    <input 
                      v-model="formData.paymentMethod"
                      type="radio" 
                      value="cash" 
                      class="sr-only peer"
                      :disabled="isLoading"
                    >
                    <div class="p-4 border-2 border-gray-200 rounded-xl text-center cursor-pointer transition-all duration-200 peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:ring-4 peer-checked:ring-blue-200 peer-checked:ring-opacity-50 hover:border-blue-300">
                      <i class="fas fa-money-bill-wave text-2xl mb-2 text-green-600"></i>
                      <div class="font-semibold text-gray-900">Cash</div>
                    </div>
                  </label>
                  <label class="relative">
                    <input 
                      v-model="formData.paymentMethod"
                      type="radio" 
                      value="gcash" 
                      class="sr-only peer"
                      :disabled="isLoading"
                    >
                  </label>
                </div>
              </div>

              <!-- Enhanced Reference Number -->
              <div v-if="formData.paymentMethod !== 'cash'" class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-3 flex items-center">
                  <i class="fas fa-receipt mr-2" :class="selectedCategory.accentColor"></i>
                  Reference Number
                </label>
                <input 
                  v-model="formData.referenceNumber"
                  type="text" 
                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-opacity-20 transition-all duration-200"
                  :class="[selectedCategory.accentColor.replace('text', 'focus:ring'), 'focus:border-transparent']"
                  placeholder="Enter reference number"
                  :disabled="isLoading"
                >
              </div>

              <!-- Enhanced Payment Date -->
              <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-3 flex items-center">
                  <i class="fas fa-calendar-alt mr-2" :class="selectedCategory.accentColor"></i>
                  Payment Date
                </label>
                <input 
                  v-model="formData.paymentDate"
                  type="date" 
                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-opacity-20 transition-all duration-200"
                  :class="[selectedCategory.accentColor.replace('text', 'focus:ring'), 'focus:border-transparent']"
                  :disabled="isLoading"
                >
              </div>

              <!-- Enhanced Notes -->
              <div class="mb-6">
                <label class="block text-sm font-semibold text-gray-700 mb-3 flex items-center">
                  <i class="fas fa-sticky-note mr-2" :class="selectedCategory.accentColor"></i>
                  Notes (Optional)
                </label>
                <textarea 
                  v-model="formData.notes"
                  rows="3"
                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-opacity-20 transition-all duration-200 resize-none"
                  :class="[selectedCategory.accentColor.replace('text', 'focus:ring'), 'focus:border-transparent']"
                  placeholder="Add any additional notes about this payment..."
                  :disabled="isLoading"
                ></textarea>
              </div>

              <!-- Enhanced Action Buttons -->
              <div class="flex gap-3 pt-4 border-t border-gray-200">
                <button 
                  type="button"
                  @click="resetForm()"
                  class="flex-1 px-6 py-4 border-2 border-gray-300 text-gray-700 rounded-xl font-semibold hover:bg-gray-50 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
                  :disabled="isLoading"
                >
                  Cancel
                </button>
                <button 
                  type="submit"
                  class="submit-btn flex-1 px-6 py-4 text-white rounded-xl font-semibold hover:shadow-xl transform hover:scale-105 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none shadow-lg"
                  :class="[selectedCategory.color, isLoading ? 'cursor-not-allowed' : '']"
                  :disabled="isLoading || (requiresStudentSearch && !formData.studentId) || !formData.amount"
                >
                  <i class="fas fa-check-circle mr-2"></i>
                  Record Payment
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Enhanced Recent Payments Section -->
      <div class="mt-12">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-2xl font-bold text-gray-900 flex items-center">
            <i class="fas fa-history mr-3 text-blue-600"></i>
            Recent Payments (Income)
          </h2>
          <button 
            @click="loadRecentPayments"
            class="px-4 py-2 bg-white border border-gray-300 rounded-xl text-gray-700 font-semibold hover:bg-gray-50 transition-all duration-200 flex items-center"
            :disabled="isLoading"
          >
            <i class="fas fa-redo-alt mr-2" :class="{ 'fa-spin': isLoading }"></i>
            Refresh
          </button>
        </div>

        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                  <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Student</th>
                  <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Amount</th>
                  <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Category</th>
                  <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Method</th>
                  <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Date</th>
                  <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Reference</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200">
                <tr 
                  v-for="payment in recentPayments" 
                  :key="payment.id"
                  class="hover:bg-gray-50 transition-colors duration-150"
                >
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                      <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-blue-600 rounded-full flex items-center justify-center text-white font-semibold text-sm">
                        {{ payment.student_name.charAt(0) }}
                      </div>
                      <div class="ml-3">
                        <div class="font-medium text-gray-900">{{ payment.student_name }}</div>
                        <div class="text-sm text-gray-500">{{ payment.student_id }}</div>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span class="font-bold text-green-600">{{ formatCurrency(payment.amount) }}</span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium" :class="getPaymentTypeBadge(payment.category_id)">
                      <i :class="[paymentCategories.find(cat => cat.id === payment.category_id)?.icon || 'fas fa-receipt', 'mr-1']"></i>
                      {{ getCategoryName(payment.category_id) }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                      :class="payment.payment_method === 'cash' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'">
                      <i :class="payment.payment_method === 'cash' ? 'fas fa-money-bill-wave mr-1' : 'fas fa-mobile-alt mr-1'"></i>
                      {{ payment.payment_method }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                    {{ formatDate(payment.date_paid) }}
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    {{ payment.reference_number || 'N/A' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          
          <!-- Empty State -->
          <div v-if="recentPayments.length === 0" class="text-center py-12">
            <i class="fas fa-receipt text-4xl text-gray-300 mb-4"></i>
            <h3 class="text-lg font-medium text-gray-900 mb-2">No recent payments</h3>
            <p class="text-gray-500">Payments you record will appear here.</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Enhanced Receipt Modal -->
<div v-if="showReceiptModal" class="fixed inset-0 backdrop-blur-lg bg-opacity-50 flex items-center justify-center p-4 z-[60] backdrop-blur-sm">
  <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl transform animate-scale-in">
    <div class="p-6" id="receiptContent" v-html="renderReceipt(receiptData)"></div>
    <div class="p-4 border-t border-gray-200 flex justify-end gap-2">
      <button 
        @click="printReceipt" 
        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-semibold transition-all duration-200 flex items-center"
      >
        <i class="fas fa-print mr-2"></i> Print Receipt
      </button>
      <button 
        @click="closeReceipt" 
        class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-xl font-semibold transition-all duration-200"
      >
        Close
      </button>
    </div>
  </div>
</div>
</template>

<style scoped>
@keyframes scale-in {
  from {
    opacity: 0;
    transform: scale(0.9);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}

.animate-scale-in {
  animation: scale-in 0.2s ease-out;
}

@keyframes pulse {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}

.animate-pulse {
  animation: pulse 1s ease-in-out;
}

/* Custom scrollbar for modal */
.modal-scroll::-webkit-scrollbar {
  width: 6px;
}

.modal-scroll::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 10px;
}

.modal-scroll::-webkit-scrollbar-thumb {
  background: #c1c1c1;
  border-radius: 10px;
}

.modal-scroll::-webkit-scrollbar-thumb:hover {
  background: #a8a8a8;
}

@media print {
  body * {
    visibility: hidden;
  }
  #receiptContent, #receiptContent * {
    visibility: visible;
  }
  #receiptContent {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    padding: 20px;
  }
}
</style>