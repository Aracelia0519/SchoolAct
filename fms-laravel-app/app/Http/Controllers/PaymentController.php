<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;

class PaymentController extends Controller
{
    // Get payment categories
    public function getPaymentCategories()
    {
        $categories = [
            [
                'id' => 1,
                'name' => 'Student Tuition',
                'description' => 'Record student tuition payments',
                'icon' => 'fas fa-graduation-cap',
                'color' => 'bg-gradient-to-br from-blue-500 to-blue-600',
                'accentColor' => 'text-blue-600',
                'type' => 'tuition'
            ],
            [
                'id' => 2,
                'name' => 'Uniforms, Books, and Supplies',
                'description' => 'Fees for school-provided textbooks, uniforms, or other materials',
                'icon' => 'fas fa-tshirt',
                'color' => 'bg-gradient-to-br from-green-500 to-green-600',
                'accentColor' => 'text-green-600',
                'type' => 'materials'
            ],
            [
                'id' => 3,
                'name' => 'Event or Activity Fees',
                'description' => 'Field trips, school dances, competitions, or special events',
                'icon' => 'fas fa-calendar-alt',
                'color' => 'bg-gradient-to-br from-purple-500 to-purple-600',
                'accentColor' => 'text-purple-600',
                'type' => 'events'
            ],
            [
                'id' => 4,
                'name' => 'Donations / Sponsorships',
                'description' => 'Contributions from alumni, parents, or sponsors',
                'icon' => 'fas fa-hand-holding-heart',
                'color' => 'bg-gradient-to-br from-red-500 to-red-600',
                'accentColor' => 'text-red-600',
                'type' => 'donations'
            ],
            [
                'id' => 5,
                'name' => 'School Merchandise',
                'description' => 'Sale of school merchandise or materials',
                'icon' => 'fas fa-shopping-cart',
                'color' => 'bg-gradient-to-br from-orange-500 to-orange-600',
                'accentColor' => 'text-orange-600',
                'type' => 'merchandise'
            ],
            [
                'id' => 6,
                'name' => 'Vendor Refunds',
                'description' => 'Refunds from vendors for returned items or overpayments',
                'icon' => 'fas fa-undo-alt',
                'color' => 'bg-gradient-to-br from-teal-500 to-teal-600',
                'accentColor' => 'text-teal-600',
                'type' => 'refunds'
            ]
        ];

        return response()->json($categories);
    }

    // Search student by ID - Updated to include all student information
    public function searchStudent(Request $request)
    {
        $request->validate([
            'student_id' => 'required|string'
        ]);

        $studentId = $request->student_id;

        // Standardize student ID format
        if (!preg_match('/^(NCST-)?\d{4}-\d{5}$/', $studentId)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid student ID format. Expected format: YYYY-XXXXX or NCST-YYYY-XXXXX'
            ], 400);
        }

        if (strpos($studentId, 'NCST-') === false) {
            $studentId = 'NCST-' . $studentId;
        }

        // Get basic student information
        $student = DB::table('students')
            ->where('student_id', $studentId)
            ->select('email', 'mobile_number', 'desired_course')
            ->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found.'
            ], 404);
        }

        // Get current enrollment info with section details
        $enrollment = DB::table('enrollments as e')
            ->join('students as st', 'e.student_id', '=', 'st.student_id')
            ->leftJoin('student_schedules as ss', function($join) {
                $join->on('e.student_id', '=', 'ss.student_id')
                     ->on('e.subject_id', '=', 'ss.subject_id')
                     ->where('ss.status', 'active');
            })
            ->leftJoin('sections as sec', 'ss.section_id', '=', 'sec.section_id')
            ->leftJoin('courses as c', 'sec.course_id', '=', 'c.course_id')
            ->where('e.student_id', $studentId)
            ->where('e.status', 'approved')
            ->orderBy('e.enrollment_id', 'desc')
            ->select(
                'e.school_year', 
                'e.semester', 
                'st.last_name', 
                'st.first_name', 
                'st.middle_name',
                'sec.section_name',
                'sec.year_level',
                'c.course_name'
            )
            ->first();

        if (!$enrollment) {
            return response()->json([
                'success' => false,
                'message' => 'No approved enrollments found for student.'
            ], 404);
        }

        $school_year = $enrollment->school_year;
        $semester = $enrollment->semester;
        $student_name = trim("{$enrollment->first_name} {$enrollment->middle_name} {$enrollment->last_name}");

        // Get enrolled subjects and units
        $unitsData = DB::table('enrollments as e')
            ->join('subjects as s', 'e.subject_id', '=', 's.subject_id')
            ->where('e.student_id', $studentId)
            ->where('e.school_year', $school_year)
            ->where('e.semester', $semester)
            ->where('e.status', 'approved')
            ->select(DB::raw('SUM(s.units) as total_units'))
            ->first();

        $total_units = (float)($unitsData->total_units ?? 0);

        // Get pricing - ensure we get both price_per_unit and misc_fee
        $unitPrice = DB::table('unit_prices')
            ->orderBy('id', 'desc')
            ->select('price_per_unit', 'misc_fee')
            ->first();

        if (!$unitPrice) {
            $unit_price = 500.00;
            $misc_fee = 1000.00;
        } else {
            $unit_price = (float)$unitPrice->price_per_unit;
            $misc_fee = (float)$unitPrice->misc_fee;
        }

        $tuition = $total_units * $unit_price;
        $total_amount = $tuition + $misc_fee;

        // Try to get existing assessment data
        $assessment = DB::table('assessments')
            ->where('student_id', $studentId)
            ->orderBy('assessment_id', 'desc')
            ->select('total_units', 'misc_fee', 'tuition_fee', 'total_amount', 'final_total_due')
            ->first();

        if ($assessment) {
            // Use existing assessment data
            $base_amount = $assessment->final_total_due ?? $assessment->total_amount;
        } else {
            // Create a new assessment record if none exists
            $assessmentData = [
                'student_id' => $studentId,
                'total_units' => $total_units,
                'misc_fee' => $misc_fee,
                'tuition_fee' => $tuition,
                'total_amount' => $total_amount,
                
            ];
            
            DB::table('assessments')->insert($assessmentData);
            $base_amount = $total_amount;
        }

        // Get payment history for tuition only
        $tuitionPayments = DB::table('payments')
            ->where('student_id', $studentId)
            ->where('school_year', $school_year)
            ->where('semester', $semester)
            ->where('type', 'tuition')
            ->orderBy('date_paid', 'desc')
            ->select('amount_paid', 'payment_method', 'reference_number', 'date_paid', 'installment_fee')
            ->get();

        $total_tuition_paid = $tuitionPayments->sum('amount_paid');
        $total_installment_fees = $tuitionPayments->sum('installment_fee');

        // Calculate balance for tuition only
        $tuition_balance = (float)$base_amount - $total_tuition_paid;

        // Check for installment options
        $installmentOption = DB::table('installment_options')
            ->where('school_year', $school_year)
            ->where('semester', $semester)
            ->orderBy('id', 'desc')
            ->first();

        $has_installment_option = $installmentOption ? true : false;
        $installment_fee = $has_installment_option ? (float)$installmentOption->total_amount : 0;

        return response()->json([
            'success' => true,
            'student' => [
                'studentId' => $studentId,
                'name' => $student_name,
                'email' => $student->email ?? '',
                'phone' => $student->mobile_number ?? '',
                'course' => $enrollment->course_name ?? $student->desired_course ?? 'Not assigned',
                'yearLevel' => $this->getYearLevelText($enrollment->year_level ?? null),
                'section' => $enrollment->section_name ?? 'Not assigned'
            ],
            'assessment' => [
                'pricePerUnit' => $unit_price,
                'totalUnits' => $total_units,
                'tuitionFee' => $tuition,
                'miscFee' => $misc_fee,
                'totalAmount' => $total_amount,
                'finalTotalDue' => $base_amount,
                'totalInstallmentFees' => $total_installment_fees,
                'currentBalance' => $tuition_balance,
                'hasInstallmentOption' => $has_installment_option,
                'installmentFee' => $installment_fee,
                'schoolYear' => $school_year,
                'semester' => $semester
            ],
            'payments' => $tuitionPayments
        ]);
    }

    // Process payment - Updated to handle different payment types
    // Process payment - Updated to handle different payment types
public function processPayment(Request $request)
{
    $request->validate([
        'student_id' => 'required|string',
        'amount' => 'required|numeric|min:0.01',
        'payment_date' => 'required|date',
        'payment_method' => 'required|string',
        'category_id' => 'required|integer',
        'reference_number' => 'nullable|string',
        'notes' => 'nullable|string'
    ]);

    DB::beginTransaction();

    try {
        $studentId = $request->student_id;
        $amount = (float)$request->amount;
        $categoryId = (int)$request->category_id;

        // Get user from token manually (similar to CustomAuth middleware)
        $token = $request->bearerToken();
        $userId = null;

        if ($token) {
            $parts = explode('|', $token);
            if (count($parts) === 2) {
                $userId = $parts[0];
                $user = DB::table('users')->where('user_id', $userId)->first();
                
                if (!$user) {
                    $userId = null;
                }
            }
        }

        // If no user from token, get a default treasury user
        if (!$userId) {
            $defaultUser = DB::table('users')
                ->where('role', 'treasury')
                ->orWhere('role', 'admin')
                ->orderBy('user_id')
                ->first();
            
            if ($defaultUser) {
                $userId = $defaultUser->user_id;
            } else {
                // Fallback: get any user
                $anyUser = DB::table('users')->orderBy('user_id')->first();
                $userId = $anyUser ? $anyUser->user_id : 1;
            }
        }

        // Standardize student ID format
        if (!preg_match('/^(NCST-)?\d{4}-\d{5}$/', $studentId)) {
            throw new Exception('Invalid student ID format. Expected format: YYYY-XXXXX or NCST-YYYY-XXXXX');
        }

        if (strpos($studentId, 'NCST-') === false) {
            $studentId = 'NCST-' . $studentId;
        }

        // Get current enrollment info
        $enrollment = DB::table('enrollments')
            ->where('student_id', $studentId)
            ->where('status', 'approved')
            ->orderBy('enrollment_id', 'desc')
            ->first();

        if (!$enrollment) {
            throw new Exception('Student has no approved enrollments.');
        }

        $school_year = $enrollment->school_year;
        $semester = $enrollment->semester;

        // Get category type
        $categoryType = $this->getCategoryType($categoryId);
        
        // For non-tuition payments, we don't need assessment data
        if ($categoryType === 'tuition') {
            // Get or create assessment data for tuition payments
            $assessment = DB::table('assessments')
                ->where('student_id', $studentId)
                ->orderBy('assessment_id', 'desc')
                ->first();

            if (!$assessment) {
                // Create assessment if it doesn't exist
                $total_units = DB::table('enrollments as e')
                    ->join('subjects as s', 'e.subject_id', '=', 's.subject_id')
                    ->where('e.student_id', $studentId)
                    ->where('e.school_year', $school_year)
                    ->where('e.semester', $semester)
                    ->where('e.status', 'approved')
                    ->sum('s.units');

                $unitPrice = DB::table('unit_prices')
                    ->orderBy('id', 'desc')
                    ->first();

                $unit_price = $unitPrice ? (float)$unitPrice->price_per_unit : 500.00;
                $misc_fee = $unitPrice ? (float)$unitPrice->misc_fee : 1000.00;
                $tuition_fee = $total_units * $unit_price;
                $total_amount = $tuition_fee + $misc_fee;

                $assessmentId = DB::table('assessments')->insertGetId([
                    'student_id' => $studentId,
                    'total_units' => $total_units,
                    'misc_fee' => $misc_fee,
                    'tuition_fee' => $tuition_fee,
                    'total_amount' => $total_amount,
                    
                ]);

                $assessment = DB::table('assessments')->where('assessment_id', $assessmentId)->first();
            }

            $base_amount = $assessment->final_total_due ?? $assessment->total_amount;

            // Get tuition payment history
            $paymentData = DB::table('payments')
                ->where('student_id', $studentId)
                ->where('school_year', $school_year)
                ->where('semester', $semester)
                ->where('type', 'tuition')
                ->select(
                    DB::raw('COALESCE(SUM(amount_paid), 0) as total_paid'),
                    DB::raw('COALESCE(SUM(installment_fee), 0) as total_installment_fees'),
                    DB::raw('COUNT(*) as payment_count')
                )
                ->first();

            $total_paid = (float)$paymentData->total_paid;
            $total_installment_fees = (float)$paymentData->total_installment_fees;
            $payment_count = (int)$paymentData->payment_count;

            // Calculate current balance for tuition
            $current_balance = $base_amount - $total_paid;

            // Calculate installment fee (only for tuition)
            $installment_fee_to_apply = 0;

            // Check if installment fee should be applied (only once per semester)
            if ($amount < $current_balance && $total_installment_fees == 0) {
                $installmentOption = DB::table('installment_options')
                    ->where('school_year', $school_year)
                    ->where('semester', $semester)
                    ->orderBy('id', 'desc')
                    ->first();

                if ($installmentOption) {
                    $installment_fee_to_apply = (float)$installmentOption->total_amount;

                    // Add installment fee to current balance
                    $current_balance += $installment_fee_to_apply;

                    // Update assessment with final_total_due
                    DB::table('assessments')
                        ->where('assessment_id', $assessment->assessment_id)
                        ->update([
                            'final_total_due' => $base_amount + $installment_fee_to_apply,
                            
                        ]);
                }
            }

            // Calculate amounts for tuition
            $amount_to_store = min($amount, $current_balance);
            $change = max(0, $amount - $current_balance);

            if ($change > 1000) {
                throw new Exception("Overpayment exceeds maximum allowed limit of ₱1000.");
            }
        } else {
            // For non-tuition payments, store the full amount with no change calculation
            $amount_to_store = $amount;
            $change = 0;
            $installment_fee_to_apply = 0;
            $current_balance = 0; // Not applicable for non-tuition payments
        }

        // Generate reference number
        $reference_number = $request->reference_number ?: 'PAY-' . date('YmdHis') . '-' . rand(1000, 9999);

        // Insert payment record with type
        $paymentId = DB::table('payments')->insertGetId([
            'student_id' => $studentId,
            'cash_tendered' => $amount,
            'amount_paid' => $amount_to_store,
            'change_given' => $change,
            'payment_method' => $request->payment_method,
            'reference_number' => $reference_number,
            'date_paid' => $request->payment_date,
            'installment_fee' => $installment_fee_to_apply,
            'school_year' => $school_year,
            'semester' => $semester,
            'type' => $categoryType,
            'category_id' => $categoryId,
            'notes' => $request->notes,
            
        ]);

        // Create accounting entry
        $categoryName = $this->getCategoryName($categoryId);
        

        // Create treasury transaction
        DB::table('treasury_transactions')->insert([
            'type' => 'income',
            'reference_id' => $paymentId,
            'description' => "Student Payment - {$categoryName}",
            'amount' => $amount_to_store,
            'date_recorded' => now(),
            'recorded_by' => $userId,
            'school_year' => $school_year,
            'semester' => $semester,
            'status' => 'Approved',
            'remarks' => $request->notes,
            
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Payment recorded successfully',
            'payment_id' => $paymentId,
            'reference_number' => $reference_number,
            'amount_paid' => number_format($amount_to_store, 2),
            'change_given' => number_format($change, 2),
            'installment_fee' => $installment_fee_to_apply,
            'current_balance' => $categoryType === 'tuition' ? number_format(max(0, $current_balance - $amount_to_store), 2) : 'N/A'
        ]);

    } catch (Exception $e) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Payment failed: ' . $e->getMessage()
        ], 500);
    }
}

    // Get receipt data - Updated to handle different payment types
    public function getReceiptData(Request $request)
    {
        $referenceNumber = $request->query('ref');

        if (!$referenceNumber) {
            return response()->json([
                'success' => false,
                'message' => 'Reference number is required.'
            ], 400);
        }

        $payment = DB::table('payments as p')
            ->join('students as s', 'p.student_id', '=', 's.student_id')
            ->leftJoin('assessments as a', function($join) {
                $join->on('a.student_id', '=', 's.student_id')
                     ->whereRaw('a.assessment_id = (SELECT MAX(assessment_id) FROM assessments WHERE student_id = s.student_id)');
            })
            ->where('p.reference_number', $referenceNumber)
            ->select(
                'p.reference_number',
                'p.cash_tendered',
                'p.amount_paid',
                'p.change_given',
                'p.installment_fee',
                'p.school_year',
                'p.semester',
                'p.type',
                'p.category_id',
                'p.notes',
                DB::raw('CONCAT(s.first_name, " ", s.last_name) as student_name'),
                's.student_id',
                'a.total_units',
                'a.misc_fee',
                'a.tuition_fee',
                'a.total_amount',
                'a.final_total_due',
                DB::raw('(SELECT COALESCE(SUM(amount_paid), 0) FROM payments WHERE student_id = s.student_id AND school_year = p.school_year AND semester = p.semester AND type = "tuition") as total_tuition_paid'),
                DB::raw('(SELECT COALESCE(SUM(installment_fee), 0) FROM payments WHERE student_id = s.student_id AND school_year = p.school_year AND semester = p.semester) as total_installment_fees')
            )
            ->first();

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Receipt not found.'
            ], 404);
        }

        // For tuition payments, calculate balance
        if ($payment->type === 'tuition') {
            $base_amount = $payment->final_total_due ?? $payment->total_amount;
            $balance_before_payment = $base_amount - ($payment->total_tuition_paid - $payment->amount_paid);
            $balance_after_payment = max(0, $base_amount - $payment->total_tuition_paid);
        } else {
            // For non-tuition payments, balance is not applicable
            $balance_before_payment = 'N/A';
            $balance_after_payment = 'N/A';
        }

        return response()->json([
    'success' => true,
    'reference_number' => $payment->reference_number,
    'cash_tendered' => $payment->cash_tendered,
    'amount_paid' => $payment->amount_paid,
    'change_given' => $payment->change_given,
    'installment_fee' => $payment->installment_fee,
    'student_name' => $payment->student_name,
    'student_id' => $payment->student_id,
    'school_year' => $payment->school_year,
    'semester' => $payment->semester,
    'payment_type' => $payment->type,
    'category_id' => $payment->category_id,
    'notes' => $payment->notes,
    'total_units' => $payment->total_units,
    'tuition_fee' => $payment->tuition_fee,
    'misc_fee' => $payment->misc_fee,
    'total_amount' => $payment->total_amount,
    'final_total_due' => $payment->final_total_due,
    // ✅ FIX: Rename for Vue compatibility
    'total_paid' => $payment->total_tuition_paid,
    'total_installment_fees' => $payment->total_installment_fees,
    'balance_before_payment' => $balance_before_payment,
    'current_balance' => $balance_after_payment
]);

    }

    // Get recent payments - Updated to show all payment types
    public function getRecentPayments()
    {
        $currentSemester = DB::table('semester_settings')
            ->orderBy('created_at', 'desc')
            ->first();

        $payments = DB::table('payments')
            ->join('students', 'payments.student_id', '=', 'students.student_id')
            ->select(
                'payments.*',
                'students.first_name',
                'students.last_name'
            )
            ->where('payments.school_year', $currentSemester->school_year ?? '2024-2025')
            ->where('payments.semester', $currentSemester->semester ?? '1st')
            ->orderBy('payments.date_paid', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($payment) {
                return [
                    'id' => $payment->payment_id,
                    'student_name' => $payment->first_name . ' ' . $payment->last_name,
                    'student_id' => $payment->student_id,
                    'amount' => $payment->amount_paid,
                    'payment_method' => $payment->payment_method,
                    'date_paid' => $payment->date_paid,
                    'reference_number' => $payment->reference_number,
                    'type' => $payment->type,
                    'category_id' => $payment->category_id
                ];
            });

        return response()->json($payments);
    }

    private function getYearLevelText($level)
    {
        $levels = [
            1 => '1st Year',
            2 => '2nd Year',
            3 => '3rd Year',
            4 => '4th Year'
        ];

        return $levels[$level] ?? 'Not assigned';
    }

    private function getCategoryName($categoryId)
    {
        $categories = [
            1 => 'Student Tuition',
            2 => 'Uniforms, Books, and Supplies',
            3 => 'Event or Activity Fees',
            4 => 'Donations / Sponsorships',
            5 => 'School Merchandise',
            6 => 'Vendor Refunds'
        ];

        return $categories[$categoryId] ?? 'Other';
    }

    private function getCategoryType($categoryId)
    {
        $categoryTypes = [
            1 => 'tuition',
            2 => 'materials',
            3 => 'events',
            4 => 'donations',
            5 => 'merchandise',
            6 => 'refunds'
        ];

        return $categoryTypes[$categoryId] ?? 'other';
    }
}