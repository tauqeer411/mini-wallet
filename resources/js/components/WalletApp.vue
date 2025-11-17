<template>
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-lg shadow-md p-6 mb-6 flex justify-between items-center">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">Digital Wallet</h1>
                    <p class="text-gray-600">Welcome, {{ user?.name }}</p>
                </div>
                <button
                    @click="handleLogout"
                    class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500"
                >
                    Logout
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Balance Display -->
                <BalanceDisplay :balance="balance" />

                <!-- Transfer Form -->
                <TransferForm 
                    @transfer-success="handleTransferSuccess"
                    @transfer-error="handleTransferError"
                />
            </div>

            <!-- Transaction History -->
            <TransactionHistory 
                :transactions="transactions"
                :loading="loading"
                @load-more="loadMoreTransactions"
            />
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue';
import axios from 'axios';
import Echo from '../echo';
import BalanceDisplay from './BalanceDisplay.vue';
import TransferForm from './TransferForm.vue';
import TransactionHistory from './TransactionHistory.vue';

const user = ref(null);
const balance = ref(0);
const transactions = ref([]);
const loading = ref(false);
const currentPage = ref(1);
const hasMorePages = ref(true);

// Set up axios defaults
const token = localStorage.getItem('auth_token');
if (token) {
    axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
}

const fetchTransactions = async (page = 1) => {
    loading.value = true;
    try {
        const response = await axios.get(`/api/transactions?page=${page}`);
        balance.value = response.data.balance;
        user.value = response.data.user || { name: 'User' };
        
        if (page === 1) {
            transactions.value = response.data.transactions.data || [];
        } else {
            transactions.value = [...transactions.value, ...(response.data.transactions.data || [])];
        }
        
        currentPage.value = page;
        hasMorePages.value = response.data.transactions.current_page < response.data.transactions.last_page;
    } catch (error) {
        console.error('Error fetching transactions:', error);
        if (error.response?.status === 401) {
            // Handle unauthorized - redirect to login
            localStorage.removeItem('auth_token');
            window.location.href = '/';
        }
    } finally {
        loading.value = false;
    }
};

const loadMoreTransactions = () => {
    if (hasMorePages.value && !loading.value) {
        fetchTransactions(currentPage.value + 1);
    }
};

const handleTransferSuccess = (newTransaction) => {
    // Transaction will be updated via Pusher, but we can also add it manually
    transactions.value.unshift(newTransaction);
    fetchTransactions(1); // Refresh to get updated balance
};

const handleTransferError = (error) => {
    console.error('Transfer error:', error);
};

const handleLogout = async () => {
    try {
        await axios.post('/api/logout');
    } catch (error) {
        console.error('Logout error:', error);
    } finally {
        localStorage.removeItem('auth_token');
        window.location.href = '/';
    }
};

// Set up Pusher listener
let echoChannel = null;

onMounted(async () => {
    await fetchTransactions();
});

// Watch for user changes and set up Pusher when user is available
watch(() => user.value?.id, (userId) => {
    if (userId && !echoChannel) {
        setupPusherListener();
    }
}, { immediate: true });

const setupPusherListener = () => {
    if (!user.value?.id) return;
    
    try {
        // Listen to private channel for this user
        echoChannel = Echo.private(`user.${user.value.id}`);
        
        echoChannel.listen('.transaction.created', (data) => {
            // Update balance based on whether user is sender or receiver
            if (data.transaction.sender_id === user.value.id) {
                balance.value = data.sender_balance || balance.value;
            } else if (data.transaction.receiver_id === user.value.id) {
                balance.value = data.receiver_balance || balance.value;
            }
            
            // Add transaction to list if not already present
            const transactionExists = transactions.value.some(t => t.id === data.transaction.id);
            if (!transactionExists) {
                transactions.value.unshift(data.transaction);
            } else {
                // Update existing transaction
                const index = transactions.value.findIndex(t => t.id === data.transaction.id);
                if (index !== -1) {
                    transactions.value[index] = data.transaction;
                }
            }
        });
    } catch (error) {
        console.error('Error setting up Pusher:', error);
    }
};

onUnmounted(() => {
    if (echoChannel && user.value?.id) {
        Echo.leave(`user.${user.value.id}`);
    }
});
</script>

