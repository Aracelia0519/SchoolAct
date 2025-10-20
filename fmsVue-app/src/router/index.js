import { createRouter, createWebHistory } from 'vue-router'
import WebLayout from '@/layouts/webLayoutTreasury.vue'
import webLayoutAccounting from '@/layouts/webLayoutAccounting.vue'

const router = createRouter({
    history: createWebHistory(import.meta.env.BASE_URL),
    routes: [
        {
            path: '/', 
            name: 'login',
            component: () => import('@/views/login.vue'),
        },
        {
            path: '/accounting',
            component: webLayoutAccounting,
            children: [
                {
                    path: 'dashboard',
                    name: 'accounting-dashboard',
                    component: () => import('@/views/accounting/dashboard.vue'),
                },
                {
                    path: 'record-transaction',
                    name: 'record-transaction', 
                    component: () => import('@/views/accounting/recordTransaction.vue'),
                },
                {
                    path: 'invoices-receipts',
                    name: 'invoices-receipts',
                    component: () => import('@/views/accounting/invoices.vue'),
                },
                {
                    path: 'financial-planning',
                    name: 'financial-planning',
                    component: () => import('@/views/accounting/financialPlanning.vue'),
                },
                {
                    path: 'financial-reports',
                    name: 'financial-reports',
                    component: () => import('@/views/accounting/financialReport.vue'),
                },
                {
                    path: 'audit-history',
                    name: 'audit-history',
                    component: () => import('@/views/accounting/history.vue'),
                },
                {
                    path: 'bank-request',
                    name: 'bank-request',
                    component: () => import('@/views/accounting/bankRequest.vue'),
                },
            ],
        },
        
        {
            path: '/treasury',
            component: WebLayout,
            children: [
                {
                    path: 'dashboard',
                    name: 'treasury-dashboard',
                    component: () => import('@/views/treasury/dashboard.vue'),
                },
                {
                    path: 'receive-payment',
                    name: 'receive-payment',
                    component: () => import('@/views/treasury/recievePayment.vue'),
                },
                {
                    path: 'make-payment',
                    name: 'make-payment',
                    component: () => import('@/views/treasury/makePayment.vue'),
                },
                {
                    path: 'cash-management',
                    name: 'cash-management',
                    component: () => import('@/views/treasury/cashManagement.vue'),
                },
                {
                    path: 'payment-history',
                    name: 'payment-history',
                    component: () => import('@/views/treasury/paymentHistory.vue'),
                },
                {
                    path: 'treasury-reports',
                    name: 'treasury-reports',
                    component: () => import('@/views/treasury/treasuryReport.vue'),
                },
            ],
        },
        {
            path: '/accounting',
            redirect: '/accounting/dashboard'
        },
        {
            path: '/treasury', 
            redirect: '/treasury/dashboard'
        }
    ],
})

export default router