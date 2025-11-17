<template>
    <div class="bg-white rounded-lg shadow-md p-6 mt-6">
        <h2 class="text-xl font-semibold text-gray-700 mb-4">Transaction History</h2>
        
        <div v-if="loading && transactions.length === 0" class="text-center py-8">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
            <p class="mt-2 text-gray-600">Loading transactions...</p>
        </div>

        <div v-else-if="transactions.length === 0" class="text-center py-8 text-gray-500">
            No transactions yet. Start by sending money to someone!
        </div>

        <div v-else class="space-y-3">
            <div
                v-for="transaction in transactions"
                :key="transaction.id"
                class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50 transition-colors"
            >
                <div class="flex justify-between items-start">
                    <div class="flex-1">
                        <div class="flex items-center space-x-2 mb-2">
                            <span
                                :class="currentUserId && transaction.sender_id === currentUserId 
                                    ? 'bg-red-100 text-red-800' 
                                    : 'bg-green-100 text-green-800'"
                                class="px-2 py-1 rounded text-xs font-semibold"
                            >
                                {{ currentUserId && transaction.sender_id === currentUserId ? 'Sent' : 'Received' }}
                            </span>
                            <span class="text-sm text-gray-500">
                                {{ formatDate(transaction.created_at) }}
                            </span>
                        </div>
                        
                        <div class="text-sm text-gray-700">
                            <span v-if="currentUserId && transaction.sender_id === currentUserId">
                                To: <strong>{{ transaction.receiver?.name || 'Unknown' }}</strong>
                                ({{ transaction.receiver?.email }})
                            </span>
                            <span v-else>
                                From: <strong>{{ transaction.sender?.name || 'Unknown' }}</strong>
                                ({{ transaction.sender?.email }})
                            </span>
                        </div>
                    </div>
                    
                    <div class="text-right">
                        <div
                            :class="currentUserId && transaction.sender_id === currentUserId 
                                ? 'text-red-600' 
                                : 'text-green-600'"
                            class="text-lg font-bold"
                        >
                            {{ currentUserId && transaction.sender_id === currentUserId ? '-' : '+' }}
                            {{ formatCurrency(transaction.amount) }}
                        </div>
                        <div v-if="currentUserId && transaction.sender_id === currentUserId && transaction.commission_fee > 0" 
                             class="text-xs text-gray-500 mt-1">
                            Fee: {{ formatCurrency(transaction.commission_fee) }}
                        </div>
                    </div>
                </div>
            </div>

            <button
                v-if="hasMorePages && !loading"
                @click="$emit('load-more')"
                class="w-full mt-4 py-2 px-4 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500 transition-colors"
            >
                Load More
            </button>

            <div v-if="loading && transactions.length > 0" class="text-center py-4">
                <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600"></div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    transactions: {
        type: Array,
        default: () => [],
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['load-more']);

const currentUserId = ref(null);

onMounted(async () => {
    try {
        const response = await axios.get('/api/user');
        currentUserId.value = response.data.id;
    } catch (error) {
        console.error('Error fetching user:', error);
    }
});

const formatCurrency = (amount) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount);
};

const formatDate = (dateString) => {
    const date = new Date(dateString);
    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
};

// Computed property for hasMorePages - this should come from props in a real implementation
const hasMorePages = computed(() => {
    // This would ideally come from pagination data
    return props.transactions.length >= 50; // Assuming 50 per page
});
</script>

